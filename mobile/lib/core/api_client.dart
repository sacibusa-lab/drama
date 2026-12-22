import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

const String kApiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'https://viralstoriesai.com/api/v1',
);

const String kAppKeyAndroid = String.fromEnvironment(
  'APP_KEY_ANDROID',
  defaultValue: 'ViralStories_android_d24d914ee0526a1114a533ab1bbaa156',
);
const String kAppKeyIos = String.fromEnvironment(
  'APP_KEY_IOS',
  defaultValue: 'ViralStories_ios_60b858162da9ebec38623cd8c37a4e21',
);

String get appPlatform {
  if (kIsWeb) return 'android';
  return defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android';
}

String get appKey => appPlatform == 'ios' ? kAppKeyIos : kAppKeyAndroid;

class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.errors});

  final String message;
  final int? statusCode;
  final Map<String, dynamic>? errors;

  bool get isUnauthorized => statusCode == 401;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({String? baseUrl, Dio? dio})
      : baseUrl = baseUrl ?? kApiBaseUrl,
        dio = dio ?? Dio() {
    this.dio.options = BaseOptions(
      baseUrl: this.baseUrl,
      connectTimeout: const Duration(seconds: 20),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        'Accept': 'application/json',
        'X-App-Key': appKey,
        'X-App-Platform': appPlatform,
      },
      validateStatus: (status) => status != null && status < 500,
    );
    this.dio.interceptors.add(InterceptorsWrapper(
          onRequest: (options, handler) {
            final token = this.token;
            if (token != null && token.isNotEmpty) {
              options.headers['Authorization'] = 'Bearer $token';
            }
            handler.next(options);
          },
        ));
  }

  final String baseUrl;
  final Dio dio;
  String? token;
  void Function()? onUnauthorized;

  Future<Map<String, dynamic>> get(String path, {Map<String, dynamic>? query}) =>
      _request(() => dio.get(path, queryParameters: query));

  Future<Map<String, dynamic>> post(String path, {Object? data}) => _request(() => dio.post(path, data: data));

  Future<Map<String, dynamic>> put(String path, {Object? data}) => _request(() => dio.put(path, data: data));

  Future<Map<String, dynamic>> delete(String path) => _request(() => dio.delete(path));

  Future<Map<String, dynamic>> _request(Future<Response<dynamic>> Function() run) async {
    Response<dynamic> response;
    try {
      response = await run();
    } on DioException catch (error) {
      final status = error.response?.statusCode;
      final message = _messageFrom(error.response?.data) ?? _defaultMessage(error);
      throw ApiException(message, statusCode: status);
    }
    final body = response.data;
    final map = body is Map ? Map<String, dynamic>.from(body) : <String, dynamic>{};
    if (response.statusCode == 401) {
      onUnauthorized?.call();
      throw ApiException(_messageFrom(body) ?? 'Your session has expired. Please sign in again.', statusCode: 401);
    }
    if (response.statusCode == null || response.statusCode! >= 400 || map['status'] == false) {
      throw ApiException(
        _messageFrom(body) ?? 'Something went wrong. Please try again.',
        statusCode: response.statusCode,
        errors: body is Map && body['errors'] is Map ? Map<String, dynamic>.from(body['errors'] as Map) : null,
      );
    }
    return map;
  }

  String? _messageFrom(dynamic body) {
    if (body is Map && body['message'] is String && (body['message'] as String).isNotEmpty) {
      return body['message'] as String;
    }
    if (body is Map && body['errors'] is Map) {
      final errors = body['errors'] as Map;
      if (errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) return first.first.toString();
      }
    }
    return null;
  }

  String _defaultMessage(DioException error) {
    if (kDebugMode) debugPrint('API error: ${error.type} ${error.message}');
    switch (error.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.receiveTimeout:
      case DioExceptionType.sendTimeout:
        return 'The connection timed out. Please check your internet connection.';
      case DioExceptionType.connectionError:
        return 'Could not reach the server. Please check your internet connection.';
      default:
        return 'Something went wrong. Please try again.';
    }
  }
}

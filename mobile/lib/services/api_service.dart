import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/api_client.dart';
import '../core/app_config.dart';
import '../models/catalog.dart';
import '../models/home_feed.dart';
import '../models/user.dart';

final apiClientProvider = Provider<ApiClient>((ref) => ApiClient());

final apiServiceProvider = Provider<ApiService>((ref) => ApiService(ref.watch(apiClientProvider)));

final appConfigProvider = FutureProvider<AppConfig>((ref) async {
  return ref.watch(apiServiceProvider).fetchConfig();
});

class AuthResult {
  const AuthResult({required this.token, required this.user});

  final String token;
  final AppUser user;
}

class ApiService {
  ApiService(this.client);

  final ApiClient client;

  static String get defaultPlatform {
    if (kIsWeb) return 'android';
    return defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android';
  }

  // ---- Bootstrap -----------------------------------------------------------
  Future<AppConfig> fetchConfig({String? platform}) async {
    final response = await client.get('/app/config', query: {'platform': platform ?? defaultPlatform});
    return AppConfig.fromJson(Map<String, dynamic>.from(response['data'] as Map));
  }

  // ---- Auth ----------------------------------------------------------------
  Future<AuthResult> login({required String email, required String password, String? deviceName}) async {
    final response = await client.post('/auth/login', data: {
      'email': email,
      'password': password,
      'device_name': ?deviceName,
    });
    return _authResult(response);
  }

  Future<AuthResult> register({
    required String name,
    required String email,
    required String password,
    String? referralCode,
    String? deviceName,
  }) async {
    final response = await client.post('/auth/register', data: {
      'name': name,
      'email': email,
      'password': password,
      if (referralCode != null && referralCode.isNotEmpty) 'referral_code': referralCode,
      'device_name': ?deviceName,
    });
    return _authResult(response);
  }

  Future<AppUser> me() async {
    final response = await client.get('/auth/me');
    return AppUser.fromJson(Map<String, dynamic>.from(response['user'] as Map));
  }

  Future<void> logout() => client.post('/auth/logout');

  Future<AppUser> updateProfile({String? name, String? email, String? phone, String? avatar}) async {
    final response = await client.put('/profile', data: {
      'name': ?name,
      'email': ?email,
      'phone': ?phone,
      'avatar': ?avatar,
    });
    return AppUser.fromJson(Map<String, dynamic>.from(response['user'] as Map));
  }

  AuthResult _authResult(Map<String, dynamic> response) =>
      AuthResult(token: response['token'] as String, user: AppUser.fromJson(Map<String, dynamic>.from(response['user'] as Map)));

  // ---- Catalog -------------------------------------------------------------
  Future<HomeFeed> fetchHome() async {
    final response = await client.get('/home');
    return HomeFeed.fromJson(Map<String, dynamic>.from(response['data'] as Map));
  }

  Future<List<CategoryItem>> fetchCategories() async {
    final response = await client.get('/categories');
    return (response['data'] as List? ?? const [])
        .map((e) => CategoryItem.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<List<Series>> fetchSeries({String? category, String? search, String sort = 'latest', int page = 1, int perPage = 20}) async {
    final response = await client.get('/series', query: {
      if (category != null && category.isNotEmpty) 'category': category,
      if (search != null && search.isNotEmpty) 'search': search,
      'sort': sort,
      'page': page,
      'per_page': perPage,
    });
    return (response['data'] as List? ?? const [])
        .map((e) => Series.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<SeriesDetail> fetchSeriesDetail(String slug) async {
    final response = await client.get('/series/$slug');
    return SeriesDetail.fromJson(Map<String, dynamic>.from(response['data'] as Map));
  }

  Future<Episode> fetchEpisode(int id) async {
    final response = await client.get('/episodes/$id');
    return Episode.fromJson(Map<String, dynamic>.from(response['data'] as Map));
  }

  // ---- Playback ------------------------------------------------------------
  Future<void> startEpisode(int episodeId) => client.post('/episodes/$episodeId/start');

  Future<void> reportProgress(int episodeId, {required int progressMs, int? durationMs}) =>
      client.post('/episodes/$episodeId/progress', data: {
        'progress_ms': progressMs,
        'duration_ms': ?durationMs,
      });

  Future<Episode> unlockEpisode(int episodeId, {String method = 'coins'}) async {
    final response = await client.post('/episodes/$episodeId/unlock', data: {'method': method});
    return Episode.fromJson(Map<String, dynamic>.from(response['data'] as Map));
  }

  Future<void> reportEpisode(int episodeId, {required String reason, String? details}) =>
      client.post('/episodes/$episodeId/report', data: {'reason': reason, 'details': ?details});

  // ---- Library -------------------------------------------------------------
  Future<List<Series>> fetchMyList() async {
    final response = await client.get('/my-list');
    return (response['data'] as List? ?? const [])
        .map((e) => Series.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<bool> toggleFavorite(int seriesId) async {
    final response = await client.post('/series/$seriesId/favorite');
    return response['is_favorite'] == true;
  }

  Future<Map<String, dynamic>> toggleLike(int seriesId) => client.post('/series/$seriesId/like');

  Future<List<ContinueWatchingItem>> fetchHistory() async {
    final response = await client.get('/history');
    return (response['data'] as List? ?? const [])
        .map((e) => ContinueWatchingItem.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<void> removeHistory(int seriesId) => client.delete('/history/$seriesId');

  // ---- Wallet --------------------------------------------------------------
  Future<Map<String, dynamic>> fetchWallet() async {
    final response = await client.get('/wallet');
    return Map<String, dynamic>.from(response['data'] as Map);
  }

  Future<List<Map<String, dynamic>>> fetchCoinPackages() async {
    final response = await client.get('/coin-packages');
    return (response['data'] as List? ?? const []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
  }

  Future<List<Map<String, dynamic>>> fetchMembershipPackages() async {
    final response = await client.get('/membership-packages');
    return (response['data'] as List? ?? const []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
  }

  // ---- Rewards -------------------------------------------------------------
  Future<Map<String, dynamic>> fetchRewards() async {
    final response = await client.get('/rewards', query: {'platform': defaultPlatform});
    return Map<String, dynamic>.from(response['data'] as Map);
  }

  Future<Map<String, dynamic>> dailyCheckin() async {
    final response = await client.post('/rewards/checkin');
    return Map<String, dynamic>.from(response['data'] as Map);
  }

  Future<Map<String, dynamic>> completeRewardTask(int taskId) async {
    final response = await client.post('/rewards/tasks/$taskId/complete');
    return Map<String, dynamic>.from(response['data'] as Map);
  }

  // ---- Notifications -------------------------------------------------------
  Future<Map<String, dynamic>> fetchNotifications() => client.get('/notifications');

  Future<void> markNotificationRead(String id) => client.post('/notifications/$id/read');

  Future<void> markAllNotificationsRead() => client.post('/notifications/read-all');

  Future<void> registerDevice({required String fcmToken, required String platform, String? device, String? name, String? appVersion}) =>
      client.post('/devices', data: {
        'fcm_token': fcmToken,
        'platform': platform,
        'device': ?device,
        'name': ?name,
        'app_version': ?appVersion,
      });
}

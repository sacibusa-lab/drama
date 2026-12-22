import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../services/api_service.dart';
import 'app_config.dart';

abstract class PushService {
  /// Initialises push (Firebase) when configured and returns the FCM token.
  Future<String?> initialize(AppConfig config);

  Stream<String> get onTokenRefresh;

  Stream<Map<String, dynamic>> get onMessage;
}

class FirebasePushService implements PushService {
  Stream<Map<String, dynamic>>? _messages;

  @override
  Future<String?> initialize(AppConfig config) async {
    if (!config.pushEnabled) return null;
    final options = _firebaseOptions(config);
    if (options == null) return null;
    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp(options: options);
      }
      final messaging = FirebaseMessaging.instance;
      final settings = await messaging.requestPermission(alert: true, badge: true, sound: true);
      if (settings.authorizationStatus == AuthorizationStatus.denied) return null;
      await messaging.setForegroundNotificationPresentationOptions(alert: true, badge: true, sound: true);
      return await messaging.getToken();
    } catch (error) {
      debugPrint('Push initialisation skipped: $error');
      return null;
    }
  }

  FirebaseOptions? _firebaseOptions(AppConfig config) {
    final firebase = config.pushFirebase;
    final apiKey = firebase['apiKey'] ?? '';
    final appId = firebase['appId'] ?? '';
    final senderId = firebase['messagingSenderId'] ?? '';
    final projectId = firebase['projectId'] ?? '';
    if (apiKey.isEmpty || appId.isEmpty || senderId.isEmpty || projectId.isEmpty) return null;
    return FirebaseOptions(
      apiKey: apiKey,
      appId: appId,
      messagingSenderId: senderId,
      projectId: projectId,
      authDomain: firebase['authDomain']?.isNotEmpty == true ? firebase['authDomain'] : null,
      storageBucket: firebase['storageBucket']?.isNotEmpty == true ? firebase['storageBucket'] : null,
    );
  }

  @override
  Stream<String> get onTokenRefresh {
    try {
      return FirebaseMessaging.instance.onTokenRefresh;
    } catch (error) {
      debugPrint('Push token refresh unavailable: $error');
      return const Stream.empty();
    }
  }

  @override
  Stream<Map<String, dynamic>> get onMessage {
    return _messages ??= FirebaseMessaging.onMessage.map(
      (message) => {
        ...message.data,
        if (message.notification?.title != null) 'title': message.notification!.title,
        if (message.notification?.body != null) 'body': message.notification!.body,
      },
    );
  }
}

final pushServiceProvider = Provider<PushService>((ref) => FirebasePushService());

class PushRegistrar {
  PushRegistrar({required this.api, required this.push});

  final ApiService api;
  final PushService push;
  StreamSubscription<String>? _refreshSub;
  bool _attempted = false;

  /// Returns true when a token was registered with the backend.
  Future<bool> register(AppConfig config, {String? appVersion}) async {
    if (_attempted) return false;
    _attempted = true;
    final token = await push.initialize(config);
    if (token == null || token.isEmpty) return false;
    await _send(token, appVersion);
    _refreshSub = push.onTokenRefresh.listen((fresh) => _send(fresh, appVersion));
    return true;
  }

  Future<void> _send(String token, String? appVersion) async {
    try {
      await api.registerDevice(
        fcmToken: token,
        platform: ApiService.defaultPlatform,
        appVersion: appVersion,
      );
    } catch (error) {
      debugPrint('Push token registration failed: $error');
    }
  }

  void dispose() {
    _refreshSub?.cancel();
    _refreshSub = null;
  }
}

final pushRegistrarProvider = Provider<PushRegistrar>((ref) {
  final registrar = PushRegistrar(api: ref.watch(apiServiceProvider), push: ref.watch(pushServiceProvider));
  ref.onDispose(registrar.dispose);
  return registrar;
});

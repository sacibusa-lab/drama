import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

abstract class PushService {
  /// Initialises Firebase (if the native config is present) and returns the FCM token.
  Future<String?> initialize();

  Stream<String> get onTokenRefresh;

  Stream<Map<String, dynamic>> get onMessage;
}

class FirebasePushService implements PushService {
  Stream<Map<String, dynamic>>? _messages;

  @override
  Future<String?> initialize() async {
    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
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

import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/core/app_config.dart';
import 'package:viralstories/core/push.dart';
import 'package:viralstories/services/api_service.dart';

class _FakePushService implements PushService {
  _FakePushService({this.token = 'fcm-token-1'});

  final String? token;
  final StreamController<String> refreshController = StreamController<String>.broadcast();
  int initializeCalls = 0;

  @override
  Future<String?> initialize(AppConfig config) async {
    initializeCalls++;
    return token;
  }

  @override
  Stream<String> get onTokenRefresh => refreshController.stream;

  @override
  Stream<Map<String, dynamic>> get onMessage => const Stream.empty();
}

class _FakeApiService extends ApiService {
  _FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  final List<Map<String, dynamic>> devices = [];

  @override
  Future<void> registerDevice({required String fcmToken, required String platform, String? device, String? name, String? appVersion}) async {
    devices.add({
      'fcm_token': fcmToken,
      'platform': platform,
      'device': device,
      'name': name,
      'app_version': appVersion,
    });
  }
}

AppConfig _config({bool pushEnabled = true}) {
  return AppConfig.fromJson({
    'app': {'name': 'ViralStories AI'},
    'push': {
      'enabled': pushEnabled,
      'firebase': {
        'apiKey': 'AIza-test',
        'projectId': 'viralstories-prod',
        'messagingSenderId': '123456',
        'appId': '1:123:web:abc',
        'storageBucket': 'viralstories-prod.appspot.com',
      },
    },
  });
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  test('AppConfig exposes the push section', () {
    final config = _config();
    expect(config.pushEnabled, isTrue);
    expect(config.pushFirebase['apiKey'], 'AIza-test');
    expect(config.pushFirebase['projectId'], 'viralstories-prod');
    expect(_config(pushEnabled: false).pushEnabled, isFalse);
  });

  test('PushRegistrar registers the FCM token once and follows refreshes', () async {
    final api = _FakeApiService();
    final push = _FakePushService();
    final registrar = PushRegistrar(api: api, push: push);

    final first = await registrar.register(_config(), appVersion: '1.0.0');

    expect(first, isTrue);
    expect(push.initializeCalls, 1);
    expect(api.devices.single['fcm_token'], 'fcm-token-1');
    expect(api.devices.single['platform'], ApiService.defaultPlatform);
    expect(api.devices.single['app_version'], '1.0.0');

    final second = await registrar.register(_config());
    expect(second, isFalse);
    expect(push.initializeCalls, 1);
    expect(api.devices, hasLength(1));

    push.refreshController.add('fcm-token-2');
    await Future<void>.delayed(Duration.zero);
    expect(api.devices, hasLength(2));
    expect(api.devices.last['fcm_token'], 'fcm-token-2');

    registrar.dispose();
  });

  test('PushRegistrar skips registration when push is not configured', () async {
    final api = _FakeApiService();
    final push = _FakePushService(token: null);
    final registrar = PushRegistrar(api: api, push: push);

    expect(await registrar.register(_config(pushEnabled: false)), isFalse);
    expect(api.devices, isEmpty);
    expect(push.initializeCalls, 1);
  });
}

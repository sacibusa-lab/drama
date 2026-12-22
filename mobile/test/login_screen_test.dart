import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/core/app_config.dart';
import 'package:viralstories/core/auth_controller.dart';
import 'package:viralstories/features/auth/login_screen.dart';
import 'package:viralstories/models/user.dart';
import 'package:viralstories/services/api_service.dart';

class _FakeApiService extends ApiService {
  _FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  int loginCalls = 0;

  @override
  Future<AppConfig> fetchConfig({String? platform}) async {
    return AppConfig.fromJson({
      'app': {'name': 'ViralStories AI'},
      'auth': {'google': false, 'apple': false, 'phone': false},
      'update': {'platform': 'android', 'version_code': '1', 'force_update': false},
    });
  }

  @override
  Future<AuthResult> login({required String email, required String password, String? deviceName}) async {
    loginCalls++;
    return const AuthResult(
      token: 'token-1',
      user: AppUser(
        id: 1,
        uid: 'DR-ABC123',
        name: 'Viewer',
        username: 'Drama_12345',
        email: 'viewer@example.com',
        coins: 10,
        bonusCoins: 0,
        vip: false,
        referralCode: 'DR-ABC123',
        emailVerified: true,
      ),
    );
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('login screen validates empty fields before calling the API', (tester) async {
    final fake = _FakeApiService();
    await tester.pumpWidget(ProviderScope(
      overrides: [apiServiceProvider.overrideWithValue(fake)],
      child: const MaterialApp(home: LoginScreen()),
    ));

    await tester.tap(find.byKey(const Key('login_submit')));
    await tester.pump();

    expect(find.text('Please enter your email address.'), findsOneWidget);
    expect(find.text('Please enter your password.'), findsOneWidget);
    expect(fake.loginCalls, 0);
  });

  testWidgets('login screen signs in with valid credentials', (tester) async {
    final fake = _FakeApiService();
    final container = ProviderContainer(overrides: [apiServiceProvider.overrideWithValue(fake)]);
    addTearDown(container.dispose);

    await tester.pumpWidget(UncontrolledProviderScope(
      container: container,
      child: const MaterialApp(home: LoginScreen()),
    ));

    await tester.enterText(find.byKey(const Key('login_email')), 'viewer@example.com');
    await tester.enterText(find.byKey(const Key('login_password')), 'secret-password');
    await tester.tap(find.byKey(const Key('login_submit')));
    await tester.pumpAndSettle();

    expect(fake.loginCalls, 1);
    expect(container.read(authControllerProvider).isAuthenticated, isTrue);
    expect(container.read(authControllerProvider).user?.email, 'viewer@example.com');
  });
}

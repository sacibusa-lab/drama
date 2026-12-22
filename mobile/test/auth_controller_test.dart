import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/core/auth_controller.dart';
import 'package:viralstories/models/user.dart';
import 'package:viralstories/services/api_service.dart';

class FakeApiService extends ApiService {
  FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  AppUser user = const AppUser(
    id: 54,
    uid: 'DR-KHNTWD',
    name: 'App Viewer',
    username: 'Drama_33944',
    email: 'viewer@example.com',
    coins: 120,
    bonusCoins: 0,
    vip: false,
    referralCode: 'DR-KHNTWD',
    emailVerified: true,
  );
  bool loginFails = false;
  int loginCalls = 0;
  int logoutCalls = 0;

  @override
  Future<AuthResult> login({required String email, required String password, String? deviceName}) async {
    loginCalls++;
    if (loginFails) throw ApiException('These credentials do not match our records.', statusCode: 422);
    return AuthResult(token: 'token-123', user: user);
  }

  @override
  Future<AuthResult> register({required String name, required String email, required String password, String? referralCode, String? deviceName}) async {
    return AuthResult(token: 'token-456', user: user);
  }

  @override
  Future<AppUser> me() async => user;

  @override
  Future<void> logout() async {
    logoutCalls++;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  ProviderContainer makeContainer(FakeApiService fake) {
    final container = ProviderContainer(overrides: [apiServiceProvider.overrideWithValue(fake)]);
    addTearDown(container.dispose);
    return container;
  }

  test('login stores the token and user, logout clears them', () async {
    final fake = FakeApiService();
    final container = makeContainer(fake);
    final notifier = container.read(authControllerProvider.notifier);

    final ok = await notifier.login('viewer@example.com', 'secret');

    expect(ok, isTrue);
    expect(container.read(authControllerProvider).isAuthenticated, isTrue);
    expect(container.read(authControllerProvider).user?.email, 'viewer@example.com');
    expect(container.read(apiClientProvider).token, 'token-123');

    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString('auth_token'), 'token-123');

    await notifier.logout();

    expect(container.read(authControllerProvider).isAuthenticated, isFalse);
    expect(fake.logoutCalls, 1);
    expect(prefs.getString('auth_token'), isNull);
  });

  test('failed login exposes the API error message', () async {
    final fake = FakeApiService()..loginFails = true;
    final container = makeContainer(fake);

    final ok = await container.read(authControllerProvider.notifier).login('viewer@example.com', 'wrong');

    expect(ok, isFalse);
    expect(container.read(authControllerProvider).error, 'These credentials do not match our records.');
    expect(container.read(authControllerProvider).isAuthenticated, isFalse);
  });

  test('restore loads a cached session and refreshes the user', () async {
    SharedPreferences.setMockInitialValues({
      'auth_token': 'token-123',
      'auth_user': '{"id":54,"uid":"DR-KHNTWD","name":"App Viewer","username":"Drama_33944","email":"viewer@example.com","coins":120,"bonus_coins":0,"vip":false,"referral_code":"DR-KHNTWD","email_verified":true}',
    });
    final fake = FakeApiService();
    final container = makeContainer(fake);

    await container.read(authControllerProvider.notifier).restore();

    final state = container.read(authControllerProvider);
    expect(state.restored, isTrue);
    expect(state.isAuthenticated, isTrue);
    expect(state.user?.name, 'App Viewer');
    expect(container.read(apiClientProvider).token, 'token-123');
  });

  test('restore without a token just marks the session as restored', () async {
    final container = makeContainer(FakeApiService());
    await container.read(authControllerProvider.notifier).restore();
    final state = container.read(authControllerProvider);
    expect(state.restored, isTrue);
    expect(state.isAuthenticated, isFalse);
  });
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/core/app_config.dart';
import 'package:viralstories/core/auth_controller.dart';
import 'package:viralstories/core/social_auth.dart';
import 'package:viralstories/features/auth/login_screen.dart';
import 'package:viralstories/models/user.dart';
import 'package:viralstories/services/api_service.dart';

class _FakeApiService extends ApiService {
  _FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  final List<Map<String, dynamic>> socialCalls = [];

  @override
  Future<AppConfig> fetchConfig({String? platform}) async {
    return AppConfig.fromJson({
      'app': {'name': 'ViralStories AI'},
      'auth': {'google': true, 'apple': true, 'phone': false, 'google_client_id': 'server-client-id'},
      'update': {'platform': 'android', 'version_code': '1', 'force_update': false},
    });
  }

  @override
  Future<AuthResult> socialLogin({required String provider, String? email, String? idToken, String? name, String? phone}) async {
    socialCalls.add({'provider': provider, 'email': email, 'id_token': idToken, 'name': name});
    return const AuthResult(
      token: 'social-token',
      user: AppUser(
        id: 77,
        uid: 'DR-SOCIAL',
        name: 'Social User',
        username: 'Drama_77777',
        email: 'social@example.com',
        coins: 10,
        bonusCoins: 0,
        vip: false,
        referralCode: 'DR-SOCIAL',
        emailVerified: true,
      ),
    );
  }
}

class _FakeSocialAuthService implements SocialAuthService {
  final List<String?> googleClientIds = [];
  bool appleUsed = false;

  @override
  Future<SocialCredential?> signInWithGoogle({String? serverClientId}) async {
    googleClientIds.add(serverClientId);
    return const SocialCredential(email: 'social@example.com', name: 'Social User', idToken: 'google-id-token');
  }

  @override
  Future<SocialCredential?> signInWithApple() async {
    appleUsed = true;
    return const SocialCredential(email: 'apple@example.com', name: 'Apple User', idToken: 'apple-id-token');
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('login screen offers social sign in when enabled and signs in', (tester) async {
    final api = _FakeApiService();
    final social = _FakeSocialAuthService();
    final container = ProviderContainer(overrides: [
      apiServiceProvider.overrideWithValue(api),
      socialAuthServiceProvider.overrideWithValue(social),
    ]);
    addTearDown(container.dispose);

    await tester.pumpWidget(UncontrolledProviderScope(
      container: container,
      child: const MaterialApp(home: LoginScreen()),
    ));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('google_signin')), findsOneWidget);
    expect(find.byKey(const Key('apple_signin')), findsOneWidget);

    await tester.tap(find.byKey(const Key('google_signin')));
    await tester.pumpAndSettle();

    expect(social.googleClientIds.single, 'server-client-id');
    expect(api.socialCalls.single['provider'], 'google');
    expect(api.socialCalls.single['email'], 'social@example.com');
    expect(api.socialCalls.single['id_token'], 'google-id-token');
    expect(container.read(authControllerProvider).isAuthenticated, isTrue);
    expect(container.read(authControllerProvider).user?.email, 'social@example.com');
  });
}

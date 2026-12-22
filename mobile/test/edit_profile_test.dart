import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/core/auth_controller.dart';
import 'package:viralstories/features/profile/edit_profile_screen.dart';
import 'package:viralstories/models/user.dart';
import 'package:viralstories/services/api_service.dart';

class _FakeApiService extends ApiService {
  _FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  final List<Map<String, String?>> updates = [];

  AppUser _user(String name) => AppUser(
        id: 54,
        uid: 'DR-KHNTWD',
        name: name,
        username: 'Drama_33944',
        email: 'viewer@example.com',
        phone: '+15550001111',
        coins: 10,
        bonusCoins: 0,
        vip: false,
        referralCode: 'DR-KHNTWD',
        emailVerified: true,
      );

  @override
  Future<AppUser> me() async => _user('App Viewer');

  @override
  Future<AppUser> updateProfile({String? name, String? email, String? phone, String? avatar}) async {
    updates.add({'name': name, 'email': email, 'phone': phone});
    return _user(name ?? 'App Viewer');
  }

  @override
  Future<void> logout() async {}
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('edit profile prefills the account and saves changes', (tester) async {
    final user = const AppUser(
      id: 54,
      uid: 'DR-KHNTWD',
      name: 'App Viewer',
      username: 'Drama_33944',
      email: 'viewer@example.com',
      phone: '+15550001111',
      coins: 10,
      bonusCoins: 0,
      vip: false,
      referralCode: 'DR-KHNTWD',
      emailVerified: true,
    );
    SharedPreferences.setMockInitialValues({
      'auth_token': 'token-1',
      'auth_user': '{"id":54,"uid":"DR-KHNTWD","name":"App Viewer","username":"Drama_33944","email":"viewer@example.com","coins":10,"bonus_coins":0,"vip":false,"referral_code":"DR-KHNTWD","email_verified":true}',
    });
    final api = _FakeApiService();
    final container = ProviderContainer(overrides: [apiServiceProvider.overrideWithValue(api)]);
    addTearDown(container.dispose);
    await container.read(authControllerProvider.notifier).restore();
    expect(container.read(authControllerProvider).user?.name, user.name);

    await tester.pumpWidget(UncontrolledProviderScope(
      container: container,
      child: const MaterialApp(home: EditProfileScreen()),
    ));
    await tester.pumpAndSettle();

    expect(tester.widget<TextFormField>(find.byKey(const Key('profile_name'))).controller?.text, 'App Viewer');
    expect(tester.widget<TextFormField>(find.byKey(const Key('profile_email'))).controller?.text, 'viewer@example.com');
    expect(tester.widget<TextFormField>(find.byKey(const Key('profile_phone'))).controller?.text, '+15550001111');

    await tester.enterText(find.byKey(const Key('profile_name')), 'Rosie Tyler');
    await tester.tap(find.byKey(const Key('profile_save')));
    await tester.pumpAndSettle();

    expect(api.updates.single, {'name': 'Rosie Tyler', 'email': 'viewer@example.com', 'phone': '+15550001111'});
    expect(container.read(authControllerProvider).user?.name, 'Rosie Tyler');
  });
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/models.dart';
import 'package:viralstories/core/state.dart';
import 'package:viralstories/features/auth/login_screen.dart';

class _FakeSession extends SessionController {
  int loginCalls = 0;
  String? lastEmail;

  @override
  SessionState build() => const SessionState(restored: true);

  @override
  Future<Object?> login(String email, String password) async {
    loginCalls++;
    lastEmail = email;
    state = state.copyWith(error: 'Invalid email or password credentials');
    return null;
  }
}

final _settings = AppSettings.fromJson({
  'app_name': 'ViralStories AI',
  'primary_color': '#e11d48',
  'primary_color_to': '#f97316',
  'auth': {'google_login_enabled': false, 'phone_login_enabled': false},
});

Widget _app(_FakeSession session) => ProviderScope(
      overrides: [
        sessionProvider.overrideWith(() => session),
        settingsProvider.overrideWith((ref) async => _settings),
        translationsProvider.overrideWith((ref) async => const <String, String?>{}),
      ],
      child: const MaterialApp(home: LoginScreen()),
    );

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('login screen validates empty fields before calling the API', (tester) async {
    final session = _FakeSession();

    await tester.pumpWidget(_app(session));
    await tester.pump(const Duration(milliseconds: 100));

    await tester.tap(find.byType(FilledButton).first);
    await tester.pump();

    expect(session.loginCalls, 0);
  });

  testWidgets('login screen submits the credentials to the session controller', (tester) async {
    final session = _FakeSession();

    await tester.pumpWidget(_app(session));
    await tester.pump(const Duration(milliseconds: 100));

    await tester.enterText(find.byType(TextField).at(0), 'viewer@example.com');
    await tester.enterText(find.byType(TextField).at(1), 'secret-password');
    await tester.tap(find.byType(FilledButton).first);
    await tester.pump();

    expect(session.loginCalls, 1);
    expect(session.lastEmail, 'viewer@example.com');
    expect(find.text('Invalid email or password credentials'), findsOneWidget);
  });

  testWidgets('login screen offers registration and skips', (tester) async {
    final session = _FakeSession();

    await tester.pumpWidget(_app(session));
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.text('auth_create_title'), findsWidgets);
    expect(find.text('skip_for_now'), findsOneWidget);
  });
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/features/auth/forgot_password_screen.dart';
import 'package:viralstories/services/api_service.dart';

class _FakeApiService extends ApiService {
  _FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  final List<String> forgotEmails = [];
  final List<Map<String, String>> resets = [];

  @override
  Future<void> forgotPassword(String email) async {
    forgotEmails.add(email);
  }

  @override
  Future<void> resetPassword({required String email, required String code, required String password}) async {
    resets.add({'email': email, 'code': code, 'password': password});
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('forgot password sends a code and resets the password', (tester) async {
    final api = _FakeApiService();
    await tester.pumpWidget(ProviderScope(
      overrides: [apiServiceProvider.overrideWithValue(api)],
      child: MaterialApp(
        home: Scaffold(
          body: Builder(
            builder: (context) => Center(
              child: TextButton(
                onPressed: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const ForgotPasswordScreen())),
                child: const Text('open reset'),
              ),
            ),
          ),
        ),
      ),
    ));

    await tester.tap(find.text('open reset'));
    await tester.pumpAndSettle();

    expect(find.text('Send reset code'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('forgot_email')), 'viewer@example.com');
    await tester.tap(find.byKey(const Key('forgot_send')));
    await tester.pumpAndSettle();

    expect(api.forgotEmails, ['viewer@example.com']);
    expect(find.byKey(const Key('reset_submit')), findsOneWidget);
    expect(find.byKey(const Key('reset_code')), findsOneWidget);

    await tester.enterText(find.byKey(const Key('reset_code')), '123456');
    await tester.enterText(find.byKey(const Key('reset_password')), 'new-secret');
    await tester.tap(find.byKey(const Key('reset_submit')));
    await tester.pumpAndSettle();

    expect(api.resets.single, {'email': 'viewer@example.com', 'code': '123456', 'password': 'new-secret'});
    expect(find.text('open reset'), findsOneWidget);
  });
}

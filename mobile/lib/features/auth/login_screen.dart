import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/api_service.dart';
import '../../core/social_auth.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';
import 'auth_widgets.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _obscure = true;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit(String Function(String, {Map<String, String>? args}) t) async {
    if (_email.text.trim().isEmpty || _password.text.isEmpty) {
      setState(() => _error = t('field_required'));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    final result = await ref.read(sessionProvider.notifier).login(_email.text, _password.text);
    if (!mounted) return;
    setState(() => _busy = false);
    if (result is AuthResult) {
      context.go('/home');
    } else if (result is TwoFactorChallenge) {
      context.push('/two-factor?token=${Uri.encodeComponent(result.challengeToken)}');
    } else {
      setState(() => _error = ref.read(sessionProvider).error);
    }
  }

  Future<void> _google(String Function(String, {Map<String, String>? args}) t) async {
    final settings = ref.read(settingsProvider).value;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final credential = await ref.read(socialAuthServiceProvider).signInWithGoogle(serverClientId: settings?.googleClientId);
      if (credential == null || credential.idToken == null || credential.idToken!.isEmpty) {
        throw ApiException(t('google_sign_in_failed'));
      }
      final ok = await ref.read(sessionProvider.notifier).googleLogin(credential.idToken!);
      if (!mounted) return;
      if (ok) {
        context.go('/home');
      } else {
        setState(() => _error = ref.read(sessionProvider).error);
      }
    } catch (error) {
      if (mounted) setState(() => _error = error is ApiException ? error.message : t('google_sign_in_failed'));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final settings = ref.watch(settingsProvider).value;
    final session = ref.watch(sessionProvider);
    final busy = _busy || session.loading;

    return AuthScaffold(
      title: t('auth_welcome_back'),
      subtitle: t('auth_login_sub'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          AuthTextField(controller: _email, label: t('email'), keyboardType: TextInputType.emailAddress, prefixIcon: Icons.mail_outline_rounded),
          const SizedBox(height: 12),
          AuthTextField(
            controller: _password,
            label: t('app_password'),
            obscure: _obscure,
            prefixIcon: Icons.lock_outline_rounded,
            suffix: IconButton(
              icon: Icon(_obscure ? Icons.visibility_off_rounded : Icons.visibility_rounded, size: 20),
              onPressed: () => setState(() => _obscure = !_obscure),
            ),
          ),
          Align(
            alignment: Alignment.centerRight,
            child: TextButton(onPressed: () => showForgotPasswordSheet(context, ref), child: Text(t('auth_forgot_password'), style: const TextStyle(fontSize: 13))),
          ),
          if (_error != null) ...[
            Text(_error!, style: const TextStyle(color: Color(0xFFF87171), fontSize: 12.5)),
            const SizedBox(height: 8),
          ],
          FilledButton(
            onPressed: busy ? null : () => _submit(t),
            child: busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white)) : Text(t('sign_in')),
          ),
          if (settings != null && settings.googleLoginEnabled) ...[
            const SizedBox(height: 16),
            Row(
              children: [
                const Expanded(child: Divider()),
                Padding(padding: const EdgeInsets.symmetric(horizontal: 10), child: Text(t('auth_or'), style: const TextStyle(color: Color(0xFF7A7A8C), fontSize: 12))),
                const Expanded(child: Divider()),
              ],
            ),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: busy ? null : () => _google(t),
              icon: Image.asset('assets/images/google_play.webp', width: 18, height: 18, errorBuilder: (_, _, _) => const Icon(Icons.g_mobiledata_rounded)),
              label: Text(t('sign_in_google')),
            ),
          ],
          if (settings != null && settings.phoneLoginEnabled) ...[
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: () => context.push('/phone-login'),
              icon: const Icon(Icons.phone_iphone_rounded, size: 18),
              label: Text(t('sign_in_phone')),
            ),
          ],
          const SizedBox(height: 18),
          Wrap(
            alignment: WrapAlignment.center,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text(t('auth_no_account_q'), style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 13)),
              TextButton(onPressed: () => context.push('/register'), child: Text(t('auth_create_title'))),
            ],
          ),
          const SizedBox(height: 4),
          Center(
            child: TextButton(
              onPressed: () => context.go('/home'),
              child: Text(t('skip_for_now'), style: const TextStyle(color: Color(0xFF9A9AAB))),
            ),
          ),
        ],
      ),
    );
  }
}

Future<void> showForgotPasswordSheet(BuildContext context, WidgetRef ref) async {
  final t = ref.read(l10nProvider).t;
  final email = TextEditingController();
  final code = TextEditingController();
  final password = TextEditingController();
  var stage = 0;
  var busy = false;
  String? message;
  String? error;

  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (context) => StatefulBuilder(
      builder: (context, setLocal) {
        Future<void> sendCode() async {
          if (email.text.trim().isEmpty) return;
          setLocal(() {
            busy = true;
            error = null;
          });
          try {
            await ref.read(apiServiceProvider).forgotPassword(email.text.trim());
            setLocal(() {
              stage = 1;
              busy = false;
              message = t('auth_forgot_sent');
            });
          } on ApiException catch (e) {
            setLocal(() {
              busy = false;
              error = e.message;
            });
          }
        }

        Future<void> reset() async {
          if (code.text.trim().isEmpty || password.text.length < 8) return;
          setLocal(() {
            busy = true;
            error = null;
          });
          try {
            await ref.read(apiServiceProvider).resetPassword(email: email.text.trim(), code: code.text.trim(), password: password.text);
            if (context.mounted) Navigator.pop(context);
            if (context.mounted) AppSnack.show(context, t('auth_reset_done'));
          } on ApiException catch (e) {
            setLocal(() {
              busy = false;
              error = e.message;
            });
          }
        }

        return Padding(
          padding: EdgeInsets.fromLTRB(20, 0, 20, MediaQuery.of(context).viewInsets.bottom + 26),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(t('auth_forgot_title'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
              const SizedBox(height: 6),
              Text(stage == 0 ? t('auth_forgot_sub') : t('auth_reset_sub', args: {'email': email.text.trim()}), style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 13)),
              const SizedBox(height: 16),
              if (stage == 0) ...[
                AuthTextField(controller: email, label: t('email'), keyboardType: TextInputType.emailAddress),
                const SizedBox(height: 16),
                FilledButton(
                  onPressed: busy ? null : sendCode,
                  child: busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t('send')),
                ),
              ] else ...[
                AuthTextField(controller: code, label: t('verification_code'), keyboardType: TextInputType.number, maxLength: 6),
                const SizedBox(height: 12),
                AuthTextField(controller: password, label: t('auth_new_password'), obscure: true),
                const SizedBox(height: 16),
                FilledButton(
                  onPressed: busy ? null : reset,
                  child: busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t('auth_reset_button')),
                ),
              ],
              if (error != null) ...[
                const SizedBox(height: 10),
                Text(error!, style: const TextStyle(color: Color(0xFFF87171), fontSize: 12.5)),
              ],
              if (message != null) ...[
                const SizedBox(height: 10),
                Text(message!, style: const TextStyle(color: Color(0xFF4ADE80), fontSize: 12.5)),
              ],
            ],
          ),
        );
      },
    ),
  );
}


import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';
import 'auth_widgets.dart';

class EmailVerificationScreen extends ConsumerStatefulWidget {
  const EmailVerificationScreen({super.key});

  @override
  ConsumerState<EmailVerificationScreen> createState() => _EmailVerificationScreenState();
}

class _EmailVerificationScreenState extends ConsumerState<EmailVerificationScreen> {
  final _code = TextEditingController();
  bool _busy = false;
  String? _error;
  String? _resent;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _verify(String Function(String, {Map<String, String>? args}) t) async {
    if (_code.text.trim().length != 6) {
      setState(() => _error = t('auth_code_required'));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(apiServiceProvider).verifyEmailOtp(_code.text.trim());
      await ref.read(sessionProvider.notifier).refreshUser();
      if (!mounted) return;
      AppSnack.show(context, t('otp_verified'));
      context.go('/profile');
    } on ApiException catch (error) {
      setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _resend() async {
    setState(() {
      _resent = null;
      _error = null;
    });
    try {
      await ref.read(apiServiceProvider).resendEmailOtp();
      if (mounted) setState(() => _resent = 'Verification code sent');
    } on ApiException catch (error) {
      if (mounted) setState(() => _error = error.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final settings = ref.watch(settingsProvider).value;
    final user = ref.watch(sessionProvider).user;
    return AuthScaffold(
      title: t('verify_email_title'),
      subtitle: user == null ? '' : '${t('verification_code')}: ${user.email}',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          AuthTextField(controller: _code, label: t('verification_code'), keyboardType: TextInputType.number, maxLength: 6),
          if (_error != null) ...[
            const SizedBox(height: 10),
            Text(_error!, style: const TextStyle(color: Color(0xFFF87171), fontSize: 12.5)),
          ],
          if (_resent != null) ...[
            const SizedBox(height: 10),
            Text(_resent!, style: const TextStyle(color: Color(0xFF4ADE80), fontSize: 12.5)),
          ],
          const SizedBox(height: 16),
          FilledButton(
            onPressed: _busy ? null : () => _verify(t),
            child: _busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t('verify')),
          ),
          const SizedBox(height: 10),
          TextButton(onPressed: _resend, child: Text(t('auth_resend_code'))),
          if (settings?.allowEmailVerificationSkip ?? true)
            TextButton(onPressed: () => context.go('/home'), child: Text(t('skip_for_now'), style: const TextStyle(color: Color(0xFF9A9AAB)))),
        ],
      ),
    );
  }
}

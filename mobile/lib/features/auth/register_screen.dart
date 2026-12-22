import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/state.dart';
import 'auth_widgets.dart';

class RegisterScreen extends ConsumerStatefulWidget {
  const RegisterScreen({super.key});

  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  final _referral = TextEditingController();
  bool _obscure = true;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _password.dispose();
    _confirm.dispose();
    _referral.dispose();
    super.dispose();
  }

  Future<void> _submit(String Function(String, {Map<String, String>? args}) t) async {
    if (_name.text.trim().isEmpty || !_email.text.contains('@')) {
      setState(() => _error = t('field_required'));
      return;
    }
    if (_password.text.length < 8) {
      setState(() => _error = t('password_min', args: {'min': '8'}));
      return;
    }
    if (_password.text != _confirm.text) {
      setState(() => _error = t('password_mismatch'));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    final ok = await ref.read(sessionProvider.notifier).register(
          name: _name.text.trim(),
          email: _email.text.trim(),
          password: _password.text,
          referralCode: _referral.text.trim().isEmpty ? null : _referral.text.trim(),
        );
    if (!mounted) return;
    setState(() => _busy = false);
    if (ok) {
      context.go('/home');
    } else {
      setState(() => _error = ref.read(sessionProvider).error);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final busy = _busy || ref.watch(sessionProvider).loading;
    return AuthScaffold(
      title: t('auth_create_title'),
      subtitle: t('auth_register_sub'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          AuthTextField(controller: _name, label: t('name'), prefixIcon: Icons.person_outline_rounded),
          const SizedBox(height: 12),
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
          const SizedBox(height: 12),
          AuthTextField(controller: _confirm, label: t('confirm_password'), obscure: _obscure, prefixIcon: Icons.lock_outline_rounded),
          const SizedBox(height: 12),
          AuthTextField(controller: _referral, label: '${t('referral_code')} (${t('optional')})', prefixIcon: Icons.card_giftcard_rounded),
          if (_error != null) ...[
            const SizedBox(height: 10),
            Text(_error!, style: const TextStyle(color: Color(0xFFF87171), fontSize: 12.5)),
          ],
          const SizedBox(height: 16),
          FilledButton(
            onPressed: busy ? null : () => _submit(t),
            child: busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white)) : Text(t('auth_register_button')),
          ),
          const SizedBox(height: 16),
          Wrap(
            alignment: WrapAlignment.center,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text(t('auth_have_account_q'), style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 13)),
              TextButton(onPressed: () => context.pushReplacement('/login'), child: Text(t('sign_in'))),
            ],
          ),
        ],
      ),
    );
  }
}

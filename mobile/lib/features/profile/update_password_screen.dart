import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class UpdatePasswordScreen extends ConsumerStatefulWidget {
  const UpdatePasswordScreen({super.key});

  @override
  ConsumerState<UpdatePasswordScreen> createState() => _UpdatePasswordScreenState();
}

class _UpdatePasswordScreenState extends ConsumerState<UpdatePasswordScreen> {
  final _current = TextEditingController();
  final _next = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;
  bool _obscure = true;

  @override
  void dispose() {
    _current.dispose();
    _next.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit(String Function(String, {Map<String, String>? args}) t) async {
    if (_next.text.length < 8) {
      AppSnack.show(context, t('password_min', args: {'min': '8'}));
      return;
    }
    if (_next.text != _confirm.text) {
      AppSnack.show(context, t('password_mismatch'));
      return;
    }
    setState(() => _busy = true);
    try {
      await ref.read(apiServiceProvider).updatePassword(currentPassword: _current.text, newPassword: _next.text);
      if (!mounted) return;
      AppSnack.show(context, t('password_updated'));
      context.pop();
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    return Scaffold(
      appBar: AppBar(title: Text(t('update_password'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          TextField(
            controller: _current,
            obscureText: _obscure,
            decoration: InputDecoration(
              labelText: t('current_password'),
              suffixIcon: IconButton(icon: Icon(_obscure ? Icons.visibility_off_rounded : Icons.visibility_rounded), onPressed: () => setState(() => _obscure = !_obscure)),
            ),
          ),
          const SizedBox(height: 12),
          TextField(controller: _next, obscureText: _obscure, decoration: InputDecoration(labelText: t('auth_new_password'))),
          const SizedBox(height: 12),
          TextField(controller: _confirm, obscureText: _obscure, decoration: InputDecoration(labelText: t('confirm_password'))),
          const SizedBox(height: 20),
          FilledButton(
            onPressed: _busy ? null : () => _submit(t),
            child: _busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t('Update Password')),
          ),
        ],
      ),
    );
  }
}

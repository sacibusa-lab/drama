import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../services/api_service.dart';

class ForgotPasswordScreen extends ConsumerStatefulWidget {
  const ForgotPasswordScreen({super.key});

  @override
  ConsumerState<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends ConsumerState<ForgotPasswordScreen> {
  final _emailController = TextEditingController();
  final _codeController = TextEditingController();
  final _passwordController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  int _step = 0;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _emailController.dispose();
    _codeController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _sendCode() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(apiServiceProvider).forgotPassword(_emailController.text);
      if (!mounted) return;
      setState(() => _step = 1);
    } catch (error) {
      if (mounted) setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _resetPassword() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(apiServiceProvider).resetPassword(
            email: _emailController.text,
            code: _codeController.text,
            password: _passwordController.text,
          );
      if (!mounted) return;
      Navigator.of(context).pop(true);
    } catch (error) {
      if (mounted) setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Reset password')),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_error != null)
                  Container(
                    margin: const EdgeInsets.only(bottom: 14),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(color: Colors.red.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(12)),
                    child: Text(_error!, style: const TextStyle(color: Colors.redAccent, fontSize: 12.5)),
                  ),
                Text(
                  _step == 0
                      ? 'Enter the email address of your account and we will send you a 6-digit reset code.'
                      : 'Enter the 6-digit code we sent to ${_emailController.text.trim()} and choose a new password.',
                  style: const TextStyle(fontSize: 13, color: Colors.white60, height: 1.5),
                ),
                const SizedBox(height: 18),
                TextFormField(
                  key: const Key('forgot_email'),
                  controller: _emailController,
                  enabled: _step == 0,
                  keyboardType: TextInputType.emailAddress,
                  decoration: const InputDecoration(labelText: 'Email', prefixIcon: Icon(Icons.mail_outline)),
                  validator: (value) {
                    final email = (value ?? '').trim();
                    if (email.isEmpty) return 'Please enter your email address.';
                    if (!email.contains('@')) return 'Please enter a valid email address.';
                    return null;
                  },
                ),
                if (_step == 1) ...[
                  const SizedBox(height: 14),
                  TextFormField(
                    key: const Key('reset_code'),
                    controller: _codeController,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'Reset code', prefixIcon: Icon(Icons.pin_outlined)),
                    validator: (value) => (value ?? '').trim().isEmpty ? 'Please enter the code from your email.' : null,
                  ),
                  const SizedBox(height: 14),
                  TextFormField(
                    key: const Key('reset_password'),
                    controller: _passwordController,
                    obscureText: true,
                    decoration: const InputDecoration(labelText: 'New password (min. 6 characters)', prefixIcon: Icon(Icons.lock_outline)),
                    validator: (value) => (value ?? '').length < 6 ? 'Password must be at least 6 characters.' : null,
                  ),
                ],
                const SizedBox(height: 22),
                FilledButton(
                  key: Key(_step == 0 ? 'forgot_send' : 'reset_submit'),
                  onPressed: _busy ? null : (_step == 0 ? _sendCode : _resetPassword),
                  child: _busy
                      ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2))
                      : Text(_step == 0 ? 'Send reset code' : 'Reset password'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

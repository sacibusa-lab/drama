import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/state.dart';
import 'auth_widgets.dart';

class PhoneLoginScreen extends ConsumerStatefulWidget {
  const PhoneLoginScreen({super.key});

  @override
  ConsumerState<PhoneLoginScreen> createState() => _PhoneLoginScreenState();
}

class _PhoneLoginScreenState extends ConsumerState<PhoneLoginScreen> {
  final _phone = TextEditingController();
  final _code = TextEditingController();
  String? _verificationId;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _phone.dispose();
    _code.dispose();
    super.dispose();
  }

  Future<void> _sendCode(String Function(String, {Map<String, String>? args}) t) async {
    if (_phone.text.trim().length < 6) {
      setState(() => _error = t('phone_invalid'));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final auth = FirebaseAuth.instance;
      await auth.verifyPhoneNumber(
        phoneNumber: _phone.text.trim(),
        verificationCompleted: (credential) async {
          _verificationId = credential.verificationId;
          await _finish(credential, t);
        },
        verificationFailed: (exception) {
          if (mounted) setState(() => _error = exception.message ?? t('phone_invalid'));
        },
        codeSent: (verificationId, _) {
          if (mounted) setState(() => _verificationId = verificationId);
        },
        codeAutoRetrievalTimeout: (verificationId) => _verificationId = verificationId,
      );
    } catch (error) {
      if (mounted) setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _finish(PhoneAuthCredential credential, String Function(String, {Map<String, String>? args}) t) async {
    try {
      await FirebaseAuth.instance.signInWithCredential(credential);
      final idToken = await FirebaseAuth.instance.currentUser?.getIdToken();
      if (idToken == null) throw Exception('Missing token');
      final ok = await ref.read(sessionProvider.notifier).phoneLogin(idToken);
      if (!mounted) return;
      if (ok) {
        context.go('/home');
      } else {
        setState(() => _error = ref.read(sessionProvider).error);
      }
    } catch (error) {
      if (mounted) setState(() => _error = '$error');
    }
  }

  Future<void> _verify(String Function(String, {Map<String, String>? args}) t) async {
    final id = _verificationId;
    if (id == null) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    final credential = PhoneAuthProvider.credential(verificationId: id, smsCode: _code.text.trim());
    await _finish(credential, t);
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final codeSent = _verificationId != null;
    return AuthScaffold(
      title: t('sign_in_phone'),
      subtitle: codeSent ? t('phone_code_sent') : t('phone_login_sub'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          AuthTextField(controller: _phone, label: t('phone'), keyboardType: TextInputType.phone, prefixIcon: Icons.phone_outlined),
          if (codeSent) ...[
            const SizedBox(height: 12),
            AuthTextField(controller: _code, label: t('verification_code'), keyboardType: TextInputType.number, maxLength: 6),
          ],
          if (_error != null) ...[
            const SizedBox(height: 10),
            Text(_error!, style: const TextStyle(color: Color(0xFFF87171), fontSize: 12.5)),
          ],
          const SizedBox(height: 16),
          FilledButton(
            onPressed: _busy ? null : () => codeSent ? _verify(t) : _sendCode(t),
            child: _busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(codeSent ? t('verify') : t('send')),
          ),
          const SizedBox(height: 10),
          TextButton(onPressed: () => context.pop(), child: Text(t('sign_in'))),
        ],
      ),
    );
  }
}

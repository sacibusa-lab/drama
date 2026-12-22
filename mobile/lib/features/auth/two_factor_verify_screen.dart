import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/state.dart';
import 'auth_widgets.dart';

class TwoFactorVerifyScreen extends ConsumerStatefulWidget {
  const TwoFactorVerifyScreen({super.key, required this.challengeToken});

  final String challengeToken;

  @override
  ConsumerState<TwoFactorVerifyScreen> createState() => _TwoFactorVerifyScreenState();
}

class _TwoFactorVerifyScreenState extends ConsumerState<TwoFactorVerifyScreen> {
  final _code = TextEditingController();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _verify(String Function(String, {Map<String, String>? args}) t) async {
    setState(() {
      _busy = true;
      _error = null;
    });
    final ok = await ref.read(sessionProvider.notifier).verifyTwoFactor(widget.challengeToken, _code.text.trim());
    if (!mounted) return;
    setState(() => _busy = false);
    if (ok) {
      context.go('/home');
    } else {
      setState(() => _error = ref.read(sessionProvider).error ?? t('invalid_code'));
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    return AuthScaffold(
      title: t('two_factor_authentication'),
      subtitle: t('two_factor_required'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          AuthTextField(controller: _code, label: t('verification_code'), keyboardType: TextInputType.number, maxLength: 6),
          if (_error != null) ...[
            const SizedBox(height: 10),
            Text(_error!, style: const TextStyle(color: Color(0xFFF87171), fontSize: 12.5)),
          ],
          const SizedBox(height: 16),
          FilledButton(
            onPressed: _busy ? null : () => _verify(t),
            child: _busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t('verify')),
          ),
        ],
      ),
    );
  }
}

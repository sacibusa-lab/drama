import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class TwoFactorSetupScreen extends ConsumerStatefulWidget {
  const TwoFactorSetupScreen({super.key});

  @override
  ConsumerState<TwoFactorSetupScreen> createState() => _TwoFactorSetupScreenState();
}

class _TwoFactorSetupScreenState extends ConsumerState<TwoFactorSetupScreen> {
  String? _secret;
  String? _error;
  bool _loading = true;
  bool _busy = false;
  final _code = TextEditingController();

  @override
  void initState() {
    super.initState();
    _prepare();
  }

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _prepare() async {
    final user = ref.read(sessionProvider).user;
    if (user == null) return;
    setState(() {
      _loading = false;
      _error = user.emailVerified ? null : null;
    });
    if (user.twoFactorEnabled) return;
    try {
      final result = await ref.read(apiServiceProvider).twoFactorSetup();
      if (!mounted) return;
      setState(() {
        _secret = result.secret;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = error.message);
    }
  }

  Future<void> _confirm(String Function(String, {Map<String, String>? args}) t) async {
    setState(() => _busy = true);
    try {
      await ref.read(apiServiceProvider).twoFactorConfirm(_code.text.trim());
      await ref.read(sessionProvider.notifier).refreshUser();
      if (!mounted) return;
      AppSnack.show(context, t('two_factor_enabled_ok'));
      setState(() {});
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _disable(String Function(String, {Map<String, String>? args}) t) async {
    setState(() => _busy = true);
    try {
      await ref.read(apiServiceProvider).twoFactorDisable(_code.text.trim());
      await ref.read(sessionProvider.notifier).refreshUser();
      if (!mounted) return;
      AppSnack.show(context, t('two_factor_disabled_ok'));
      setState(() {});
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final user = ref.watch(sessionProvider).user;
    final enabled = user?.twoFactorEnabled ?? false;

    return Scaffold(
      appBar: AppBar(title: Text(t('two_factor_authentication'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: _loading
          ? const LoadingView()
          : ListView(
              padding: const EdgeInsets.all(20),
              children: [
                Text(t('add_an_extra_layer_of_security_to_your_account_using_an_authenticator_app'), style: const TextStyle(color: Color(0xFF9A9AAB), height: 1.45)),
                const SizedBox(height: 20),
                if (enabled) ...[
                  Row(
                    children: [
                      const Icon(Icons.verified_rounded, color: Color(0xFF22C55E)),
                      const SizedBox(width: 8),
                      Text(t('two_factor_enabled'), style: const TextStyle(fontWeight: FontWeight.w700)),
                    ],
                  ),
                  const SizedBox(height: 18),
                  TextField(
                    controller: _code,
                    keyboardType: TextInputType.number,
                    maxLength: 6,
                    decoration: InputDecoration(labelText: t('verification_code'), counterText: ''),
                  ),
                  const SizedBox(height: 12),
                  OutlinedButton(
                    onPressed: _busy ? null : () => _disable(t),
                    style: OutlinedButton.styleFrom(foregroundColor: const Color(0xFFEF4444)),
                    child: Text(t('disable_two_factor')),
                  ),
                ] else ...[
                  if (_error != null)
                    AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: _prepare)
                  else ..._setup(t),
                ],
              ],
            ),
    );
  }

  List<Widget> _setup(String Function(String, {Map<String, String>? args}) t) {
    return [
      Text(t('two_factor_secret'), style: const TextStyle(fontSize: 13, color: Color(0xFF9A9AAB))),
      const SizedBox(height: 6),
      Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(12)),
        child: Row(
          children: [
            Expanded(child: SelectableText(_secret ?? '', style: const TextStyle(fontFamily: 'monospace', fontSize: 16, letterSpacing: 2))),
            IconButton(
              icon: const Icon(Icons.copy_rounded, size: 18),
              onPressed: () {
                if (_secret != null) {
                  Clipboard.setData(ClipboardData(text: _secret!));
                  AppSnack.show(context, t('copied'));
                }
              },
            ),
          ],
        ),
      ),
      const SizedBox(height: 16),
      Text(t('auth_code_required'), style: const TextStyle(fontSize: 13, color: Color(0xFF9A9AAB))),
      const SizedBox(height: 6),
      TextField(
        controller: _code,
        keyboardType: TextInputType.number,
        maxLength: 6,
        decoration: const InputDecoration(counterText: ''),
      ),
      const SizedBox(height: 16),
      FilledButton(
        onPressed: _busy ? null : () => _confirm(t),
        child: _busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t('enable_two_factor')),
      ),
    ];
  }
}

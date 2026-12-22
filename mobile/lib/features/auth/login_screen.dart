import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/auth_controller.dart';
import '../../core/social_auth.dart';
import '../../services/api_service.dart';
import 'forgot_password_screen.dart';
import 'register_screen.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _obscure = true;
  bool _socialBusy = false;

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    FocusScope.of(context).unfocus();
    await ref.read(authControllerProvider.notifier).login(_emailController.text, _passwordController.text);
  }

  Future<void> _openForgotPassword() async {
    final reset = await Navigator.of(context).push<bool>(MaterialPageRoute(builder: (_) => const ForgotPasswordScreen()));
    if (reset == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Your password has been reset. Please sign in again.')),
      );
    }
  }

  Future<void> _social(String provider) async {
    if (_socialBusy) return;
    setState(() => _socialBusy = true);
    try {
      final config = ref.read(appConfigProvider).maybeWhen(data: (value) => value, orElse: () => null);
      final service = ref.read(socialAuthServiceProvider);
      final credential = provider == 'apple'
          ? await service.signInWithApple()
          : await service.signInWithGoogle(serverClientId: config?.googleClientId);
      if (credential == null || credential.isEmpty) {
        _snack('Sign in was cancelled.');
        return;
      }
      final ok = await ref.read(authControllerProvider.notifier).loginWithSocial(
            provider: provider,
            email: credential.email,
            idToken: credential.idToken,
            name: credential.name,
          );
      if (!ok) _snack(ref.read(authControllerProvider).error ?? 'Sign in failed. Please try again.');
    } catch (error) {
      _snack('Sign in was cancelled.');
    } finally {
      if (mounted) setState(() => _socialBusy = false);
    }
  }

  void _snack(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authControllerProvider);
    final config = ref.watch(appConfigProvider).maybeWhen(data: (value) => value, orElse: () => null);
    final theme = Theme.of(context);
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Form(
              key: _formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Icon(Icons.play_circle_fill_rounded, size: 64, color: theme.colorScheme.primary),
                  const SizedBox(height: 12),
                  const Text('Welcome Back', textAlign: TextAlign.center, style: TextStyle(fontSize: 24, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 6),
                  const Text(
                    'Sign in to keep watching your short dramas.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 13, color: Colors.white60),
                  ),
                  const SizedBox(height: 28),
                  if (auth.error != null)
                    Container(
                      margin: const EdgeInsets.only(bottom: 14),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.red.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Text(auth.error!, style: const TextStyle(color: Colors.redAccent, fontSize: 12.5)),
                    ),
                  TextFormField(
                    key: const Key('login_email'),
                    controller: _emailController,
                    keyboardType: TextInputType.emailAddress,
                    textInputAction: TextInputAction.next,
                    decoration: const InputDecoration(labelText: 'Email', prefixIcon: Icon(Icons.mail_outline)),
                    validator: (value) {
                      final email = (value ?? '').trim();
                      if (email.isEmpty) return 'Please enter your email address.';
                      if (!email.contains('@')) return 'Please enter a valid email address.';
                      return null;
                    },
                  ),
                  const SizedBox(height: 14),
                  TextFormField(
                    key: const Key('login_password'),
                    controller: _passwordController,
                    obscureText: _obscure,
                    textInputAction: TextInputAction.done,
                    onFieldSubmitted: (_) => _submit(),
                    decoration: InputDecoration(
                      labelText: 'Password',
                      prefixIcon: const Icon(Icons.lock_outline),
                      suffixIcon: IconButton(
                        onPressed: () => setState(() => _obscure = !_obscure),
                        icon: Icon(_obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                      ),
                    ),
                    validator: (value) => (value ?? '').isEmpty ? 'Please enter your password.' : null,
                  ),
                  Align(
                    alignment: Alignment.centerRight,
                    child: TextButton(
                      key: const Key('forgot_password_link'),
                      onPressed: auth.loading ? null : _openForgotPassword,
                      child: const Text('Forgot password?'),
                    ),
                  ),
                  FilledButton(
                    key: const Key('login_submit'),
                    onPressed: auth.loading ? null : _submit,
                    child: auth.loading
                        ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2))
                        : const Text('Sign In'),
                  ),
                  if (config != null && (config.googleEnabled || config.appleEnabled)) ...[
                    const SizedBox(height: 18),
                    Row(
                      children: const [
                        Expanded(child: Divider(color: Colors.white12)),
                        Padding(padding: EdgeInsets.symmetric(horizontal: 10), child: Text('or', style: TextStyle(fontSize: 12, color: Colors.white38))),
                        Expanded(child: Divider(color: Colors.white12)),
                      ],
                    ),
                    const SizedBox(height: 14),
                    if (config.googleEnabled) ...[
                      OutlinedButton.icon(
                        key: const Key('google_signin'),
                        onPressed: auth.loading || _socialBusy ? null : () => _social('google'),
                        icon: const Icon(Icons.g_mobiledata, size: 22),
                        label: const Text('Continue with Google'),
                      ),
                      const SizedBox(height: 10),
                    ],
                    if (config.appleEnabled)
                      OutlinedButton.icon(
                        key: const Key('apple_signin'),
                        onPressed: auth.loading || _socialBusy ? null : () => _social('apple'),
                        icon: const Icon(Icons.apple),
                        label: const Text('Continue with Apple'),
                      ),
                  ],
                  const SizedBox(height: 12),
                  TextButton(
                    onPressed: auth.loading ? null : () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const RegisterScreen())),
                    child: const Text("Don't have an account? Create one"),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/state.dart';

class AuthScaffold extends ConsumerWidget {
  const AuthScaffold({super.key, required this.title, this.subtitle, required this.child, this.showBack = true});

  final String title;
  final String? subtitle;
  final Widget child;
  final bool showBack;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = ref.watch(l10nProvider).t;
    final settings = ref.watch(settingsProvider).value;
    return Scaffold(
      body: Stack(
        fit: StackFit.expand,
        children: [
          Image.asset('assets/images/app_login_background.webp', fit: BoxFit.cover, errorBuilder: (_, _, _) => const ColoredBox(color: Color(0xFF0B0B10))),
          Container(
            decoration: const BoxDecoration(
              gradient: LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [Color(0x66000000), Color(0xFF0B0B10)]),
            ),
          ),
          SafeArea(
            child: Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(24, 12, 24, 28),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 420),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (showBack)
                        Align(
                          alignment: Alignment.centerLeft,
                          child: IconButton(
                            padding: EdgeInsets.zero,
                            icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 20),
                            onPressed: () => context.canPop() ? context.pop() : context.go('/home'),
                          ),
                        ),
                      const SizedBox(height: 4),
                      Center(child: Image.asset('assets/images/auth_hero.png', height: 96, errorBuilder: (_, _, _) => const SizedBox(height: 60))),
                      const SizedBox(height: 14),
                      Text(title, textAlign: TextAlign.center, style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w700)),
                      if (subtitle != null) ...[
                        const SizedBox(height: 6),
                        Text(subtitle!, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 13)),
                      ],
                      const SizedBox(height: 26),
                      child,
                      if (settings != null) ...[
                        const SizedBox(height: 26),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            InkWell(onTap: () => context.push('/legal/privacy'), child: Text(t('privacy_policy'), style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB), decoration: TextDecoration.underline))),
                            const Padding(padding: EdgeInsets.symmetric(horizontal: 8), child: Text('·', style: TextStyle(color: Color(0xFF9A9AAB)))),
                            InkWell(onTap: () => context.push('/legal/terms'), child: Text(t('terms_of_service'), style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB), decoration: TextDecoration.underline))),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class AuthTextField extends StatelessWidget {
  const AuthTextField({
    super.key,
    required this.controller,
    required this.label,
    this.obscure = false,
    this.keyboardType,
    this.suffix,
    this.maxLength,
    this.prefixIcon,
  });

  final TextEditingController controller;
  final String label;
  final bool obscure;
  final TextInputType? keyboardType;
  final Widget? suffix;
  final int? maxLength;
  final IconData? prefixIcon;

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: controller,
      obscureText: obscure,
      keyboardType: keyboardType,
      maxLength: maxLength,
      decoration: InputDecoration(
        labelText: label,
        counterText: '',
        prefixIcon: prefixIcon == null ? null : Icon(prefixIcon, size: 20),
        suffixIcon: suffix,
      ),
    );
  }
}

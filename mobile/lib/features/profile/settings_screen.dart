import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/state.dart';

class SettingsScreen extends ConsumerWidget {
  const SettingsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = ref.watch(l10nProvider).t;
    final authed = ref.watch(sessionProvider).isAuthenticated;
    final settings = ref.watch(settingsProvider).value;
    final locale = ref.watch(localeProvider);
    final languages = ref.watch(languagesProvider).value?.languages ?? const [];
    final languageName = languages.where((l) => l.code == locale).map((l) => l.name).firstOrNull ?? locale;

    Widget item(IconData icon, String label, {String? trailing, VoidCallback? onTap, bool requiresAuth = false}) => ListTile(
          leading: Icon(icon, size: 22),
          title: Text(label, style: const TextStyle(fontSize: 14.5)),
          subtitle: trailing == null ? null : Text(trailing, style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
          trailing: const Icon(Icons.chevron_right_rounded, color: Color(0xFF5A5A6E)),
          onTap: () {
            if (requiresAuth && !authed) {
              context.push('/login');
              return;
            }
            onTap?.call();
          },
        );

    return Scaffold(
      appBar: AppBar(title: Text(t('settings'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: ListView(
        children: [
          const SizedBox(height: 6),
          item(Icons.person_outline_rounded, t('account'), onTap: () => context.push('/profile/account'), requiresAuth: true),
          item(Icons.lock_outline_rounded, t('update_password'), onTap: () => context.push('/profile/password'), requiresAuth: true),
          item(Icons.verified_user_outlined, t('two_factor_authentication'), trailing: ref.watch(sessionProvider).user?.twoFactorEnabled == true ? t('enabled') : t('app_off'), onTap: () => context.push('/profile/two-factor'), requiresAuth: true),
          item(Icons.devices_rounded, t('devices'), onTap: () => context.push('/profile/devices'), requiresAuth: true),
          item(Icons.notifications_none_rounded, t('settings_notifications'), onTap: () => context.push('/profile/notifications'), requiresAuth: true),
          item(Icons.language_rounded, t('language'), trailing: languageName, onTap: () => context.push('/settings/language')),
          item(Icons.privacy_tip_outlined, t('privacy_policy'), onTap: () => context.push('/legal/privacy')),
          item(Icons.description_outlined, t('terms_of_service'), onTap: () => context.push('/legal/terms')),
          item(Icons.support_agent_rounded, t('support_tickets'), onTap: () => context.push('/support'), requiresAuth: true),
          if (settings != null && settings.supportEmail.isNotEmpty)
            item(Icons.mail_outline_rounded, t('contact_us'), trailing: settings.supportEmail, onTap: () => launchUrl(Uri.parse('mailto:${settings.supportEmail}'))),
          item(
            Icons.star_outline_rounded,
            t('rate_us'),
            onTap: () {
              final url = settings?.googlePlayUrl ?? '';
              if (url.isNotEmpty) launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
            },
          ),
          const SizedBox(height: 18),
          FutureBuilder<PackageInfo>(
            future: PackageInfo.fromPlatform(),
            builder: (context, snapshot) => Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: Text(
                '${t('app_version')}: ${snapshot.data?.version ?? ''} (${snapshot.data?.buildNumber ?? ''})',
                style: const TextStyle(fontSize: 12, color: Color(0xFF6E6E80)),
              ),
            ),
          ),
          const SizedBox(height: 18),
        ],
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:package_info_plus/package_info_plus.dart';

import '../../core/format.dart';
import '../../core/state.dart';
import '../home/home_screen.dart' show unreadInboxProvider;

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = ref.watch(l10nProvider).t;
    final session = ref.watch(sessionProvider);
    final settings = ref.watch(settingsProvider).value;
    final unread = ref.watch(unreadInboxProvider).value ?? 0;
    final user = session.user;
    final primary = Theme.of(context).colorScheme.primary;

    return Scaffold(
      appBar: AppBar(
        title: Text(t('nav_profile'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
        actions: [
          IconButton(icon: const Icon(Icons.settings_outlined), onPressed: () => context.push('/settings')),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.only(bottom: 36),
        children: [
          _header(context, ref, t, session, primary),
          if (!session.isAuthenticated)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
              child: Column(
                children: [
                  FilledButton(onPressed: () => context.push('/login'), child: Text(t('sign_in'))),
                  const SizedBox(height: 10),
                  OutlinedButton(onPressed: () => context.push('/register'), child: Text(t('auth_create_title'))),
                ],
              ),
            ),
          if (session.isAuthenticated) ...[
            _vipBanner(context, ref, t, user!.isVip, user.membershipExpiresAt, primary),
            _menu(context, ref, t, unread),
          ] else
            _menu(context, ref, t, 0),
          const SizedBox(height: 18),
          if (session.isAuthenticated)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: OutlinedButton.icon(
                onPressed: () async {
                  final confirmed = await showDialog<bool>(
                    context: context,
                    builder: (context) => AlertDialog(
                      title: Text(t('Sign Out')),
                      content: Text(t('sign_out_confirm')),
                      actions: [
                        TextButton(onPressed: () => Navigator.pop(context, false), child: Text(t('app_cancel'))),
                        FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(t('Sign Out'))),
                      ],
                    ),
                  );
                  if (confirmed == true) {
                    await ref.read(sessionProvider.notifier).logout();
                    if (context.mounted) context.go('/home');
                  }
                },
                icon: const Icon(Icons.logout_rounded),
                label: Text(t('Sign Out')),
              ),
            ),
          const SizedBox(height: 16),
          FutureBuilder<PackageInfo>(
            future: PackageInfo.fromPlatform(),
            builder: (context, snapshot) {
              final version = snapshot.data == null ? '' : '${snapshot.data!.version} (${snapshot.data!.buildNumber})';
              return Center(
                child: Text(
                  '${settings?.appName ?? 'ViralStories AI'} · ${t('app_version')} $version',
                  style: const TextStyle(fontSize: 11.5, color: Color(0xFF6E6E80)),
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _header(BuildContext context, WidgetRef ref, String Function(String, {Map<String, String>? args}) t, SessionState session, Color primary) {
    final user = session.user;
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 6, 16, 4),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(18),
        gradient: const LinearGradient(colors: [Color(0xFF1B1B27), Color(0xFF14141C)]),
      ),
      child: Row(
        children: [
          GestureDetector(
            onTap: session.isAuthenticated ? () => context.push('/profile/account') : () => context.push('/login'),
            child: CircleAvatar(
              radius: 30,
              backgroundColor: const Color(0xFF232332),
              backgroundImage: user != null && user.avatarUrl.isNotEmpty ? NetworkImage(user.avatarUrl) : null,
              child: user == null ? const Icon(Icons.person_rounded, size: 30) : null,
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(user?.name ?? t('guest'), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w700)),
                const SizedBox(height: 3),
                Text(
                  user == null ? t('sign_in_to_continue') : '@${user.username} · ${user.userCode}',
                  style: const TextStyle(fontSize: 12.5, color: Color(0xFF9A9AAB)),
                ),
                if (user != null && !user.emailVerified) ...[
                  const SizedBox(height: 6),
                  GestureDetector(
                    onTap: () => context.push('/verify-email'),
                    child: Row(
                      children: [
                        const Icon(Icons.error_outline_rounded, size: 13, color: Color(0xFFF59E0B)),
                        const SizedBox(width: 4),
                        Text(t('verify_email_title'), style: const TextStyle(fontSize: 12, color: Color(0xFFF59E0B))),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
          if (user != null)
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Row(
                  children: [
                    Image.asset('assets/images/ic_stone.png', width: 18, height: 18),
                    const SizedBox(width: 5),
                    Text(formatCoins(user.coinsBalance), style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: primary)),
                  ],
                ),
                const SizedBox(height: 2),
                Text(t('coins'), style: const TextStyle(fontSize: 11, color: Color(0xFF9A9AAB))),
              ],
            ),
        ],
      ),
    );
  }

  Widget _vipBanner(BuildContext context, WidgetRef ref, String Function(String, {Map<String, String>? args}) t, bool isVip, String? expiry, Color primary) {
    return GestureDetector(
      onTap: () => context.push('/wallet?tab=vip'),
      child: Container(
        margin: const EdgeInsets.fromLTRB(16, 12, 16, 4),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(16),
          gradient: const LinearGradient(colors: [Color(0xFF3B1B10), Color(0xFF241118)]),
          border: Border.all(color: const Color(0xFF4A2A16)),
        ),
        child: Row(
          children: [
            const Icon(Icons.workspace_premium_rounded, color: Color(0xFFF7B955), size: 30),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    isVip ? t('vip_active') : t('unlock_all_premium_content_with_a_vip_membership'),
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    isVip ? t('vip_expires_on', args: {'date': formatDate(expiry)}) : t('vip_upsell_sub'),
                    style: const TextStyle(fontSize: 12, color: Color(0xFFC9B6A6)),
                  ),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded),
          ],
        ),
      ),
    );
  }

  Widget _menu(BuildContext context, WidgetRef ref, String Function(String, {Map<String, String>? args}) t, int unread) {
    final session = ref.watch(sessionProvider);
    final authed = session.isAuthenticated;

    Widget tile({
      required IconData icon,
      required String label,
      String? badge,
      required VoidCallback onTap,
      String? asset,
      bool guestAllowed = false,
    }) {
      return ListTile(
        leading: asset != null
            ? Image.asset(asset, width: 24, height: 24, errorBuilder: (_, _, _) => Icon(icon, size: 22))
            : Icon(icon, size: 22),
        title: Text(label, style: const TextStyle(fontSize: 14.5)),
        trailing: badge != null
            ? Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                decoration: BoxDecoration(color: Theme.of(context).colorScheme.primary, borderRadius: BorderRadius.circular(10)),
                child: Text(badge, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
              )
            : const Icon(Icons.chevron_right_rounded, color: Color(0xFF5A5A6E)),
        onTap: () {
          if (!authed && !guestAllowed) {
            context.push('/login');
            return;
          }
          onTap();
        },
      );
    }

    return Column(
      children: [
        const SizedBox(height: 8),
        tile(icon: Icons.account_balance_wallet_rounded, label: t('wallet'), asset: 'assets/images/mine_bg_wallet.webp', onTap: () => context.push('/wallet')),
        tile(icon: Icons.card_giftcard_rounded, label: t('earn_rewards'), asset: 'assets/images/mine_earn_rewards.png', onTap: () => context.push('/rewards')),
        tile(icon: Icons.group_add_rounded, label: t('invite_friends'), onTap: () => context.push('/invite')),
        tile(icon: Icons.mail_outline_rounded, label: t('inbox'), badge: unread > 0 ? '$unread' : null, onTap: () => context.push('/inbox')),
        tile(icon: Icons.bookmark_rounded, label: t('my_list'), asset: 'assets/images/mine_favorites_icon.webp', onTap: () => context.go('/my-list')),
        tile(icon: Icons.lock_open_rounded, label: t('unlocked_episodes'), onTap: () => context.push('/wallet/unlocked')),
        tile(icon: Icons.receipt_long_rounded, label: t('purchase_history'), onTap: () => context.push('/wallet/history')),
        tile(icon: Icons.support_agent_rounded, label: t('support_tickets'), asset: 'assets/images/mine_feedback_icon.webp', onTap: () => context.push('/support'), guestAllowed: true),
        tile(icon: Icons.notifications_none_rounded, label: t('settings_notifications'), onTap: () => context.push('/profile/notifications')),
        tile(icon: Icons.language_rounded, label: t('language'), asset: 'assets/images/mine_icon_language.webp', onTap: () => context.push('/settings/language'), guestAllowed: true),
        tile(icon: Icons.settings_outlined, label: t('settings'), asset: 'assets/images/mine_icon_setting.webp', onTap: () => context.push('/settings'), guestAllowed: true),
      ],
    );
  }
}

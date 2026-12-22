import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/auth_controller.dart';
import '../../core/theme.dart';
import '../../services/api_service.dart';
import '../notifications/notifications_screen.dart';
import 'edit_profile_screen.dart';
import '../rewards/rewards_screen.dart';
import '../wallet/wallet_screen.dart';

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  Future<void> _openLink(BuildContext context, String? url) async {
    if (url == null || url.isEmpty) return;
    final ok = await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
    if (!ok && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Could not open the link.')));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authControllerProvider);
    final user = auth.user;
    if (user == null) {
      return const Center(child: Text('Not signed in.', style: TextStyle(color: Colors.white60)));
    }
    final config = ref.watch(appConfigProvider).maybeWhen(data: (value) => value, orElse: () => null);
    return RefreshIndicator(
      onRefresh: () => ref.read(authControllerProvider.notifier).refreshUser(),
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Row(
            children: [
              ClipOval(
                child: CachedNetworkImage(
                  imageUrl: user.avatar ?? '',
                  width: 64,
                  height: 64,
                  fit: BoxFit.cover,
                  errorWidget: (context, url, error) => CircleAvatar(
                    radius: 32,
                    backgroundColor: const Color(0xFF14141C),
                    child: Text(user.name.isEmpty ? '?' : user.name[0].toUpperCase(), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                  ),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(user.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 2),
                    Text(user.email, style: const TextStyle(fontSize: 12.5, color: Colors.white60)),
                    const SizedBox(height: 4),
                    Text('UID: ${user.uid}', style: const TextStyle(fontSize: 11.5, color: Colors.white38)),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            key: const Key('edit_profile_button'),
            onPressed: () async {
              final saved = await Navigator.of(context).push<bool>(MaterialPageRoute(builder: (_) => const EditProfileScreen()));
              if (saved == true && context.mounted) {
                ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Profile updated successfully.')));
              }
            },
            icon: const Icon(Icons.edit_outlined, size: 18),
            label: const Text('Edit profile'),
          ),
          const SizedBox(height: 14),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Coins balance', style: TextStyle(fontSize: 12, color: Colors.white60)),
                        const SizedBox(height: 4),
                        Text(compactNumber(user.coins), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: user.vip ? const Color(0xFFF59E0B).withValues(alpha: 0.18) : Colors.white10,
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      user.vip ? 'VIP' : 'Standard',
                      style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: user.vip ? const Color(0xFFFBBF24) : Colors.white60),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          ListTile(
            leading: const Icon(Icons.card_giftcard_outlined),
            title: const Text('Referral code'),
            subtitle: Text(user.referralCode, style: const TextStyle(fontSize: 12, color: Colors.white60)),
          ),
          ListTile(
            leading: const Icon(Icons.verified_user_outlined),
            title: const Text('Email verification'),
            subtitle: Text(user.emailVerified ? 'Verified' : 'Not verified', style: const TextStyle(fontSize: 12, color: Colors.white60)),
          ),
          const Divider(height: 24),
          ListTile(
            leading: const Icon(Icons.account_balance_wallet_outlined),
            title: const Text('Wallet'),
            subtitle: const Text('Coins, VIP plans and transactions', style: TextStyle(fontSize: 12, color: Colors.white60)),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const WalletScreen())),
          ),
          ListTile(
            leading: const Icon(Icons.local_fire_department_outlined),
            title: const Text('Earn Rewards'),
            subtitle: const Text('Daily check-in, tasks and invite friends', style: TextStyle(fontSize: 12, color: Colors.white60)),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const RewardsScreen())),
          ),
          ListTile(
            leading: const Icon(Icons.notifications_none),
            title: const Text('Notifications'),
            subtitle: const Text('Messages, offers and updates', style: TextStyle(fontSize: 12, color: Colors.white60)),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const NotificationsScreen())),
          ),
          if (config != null) ...[
            const Divider(height: 24),
            if (config.privacyPolicyUrl.isNotEmpty)
              ListTile(
                leading: const Icon(Icons.privacy_tip_outlined),
                title: const Text('Privacy Policy'),
                trailing: const Icon(Icons.open_in_new, size: 16),
                onTap: () => _openLink(context, config.privacyPolicyUrl),
              ),
            if (config.termsUrl.isNotEmpty)
              ListTile(
                leading: const Icon(Icons.description_outlined),
                title: const Text('Terms of Service'),
                trailing: const Icon(Icons.open_in_new, size: 16),
                onTap: () => _openLink(context, config.termsUrl),
              ),
            if (config.supportEmail.isNotEmpty)
              ListTile(
                leading: const Icon(Icons.support_agent_outlined),
                title: const Text('Contact support'),
                subtitle: Text(config.supportEmail, style: const TextStyle(fontSize: 12, color: Colors.white60)),
                trailing: const Icon(Icons.open_in_new, size: 16),
                onTap: () => _openLink(context, 'mailto:${config.supportEmail}'),
              ),
          ],
          const SizedBox(height: 16),
          OutlinedButton.icon(
            onPressed: () => ref.read(authControllerProvider.notifier).logout(),
            icon: const Icon(Icons.logout),
            label: const Text('Sign out'),
          ),
        ],
      ),
    );
  }
}

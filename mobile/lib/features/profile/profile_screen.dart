import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/auth_controller.dart';
import '../../core/theme.dart';

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authControllerProvider);
    final user = auth.user;
    if (user == null) {
      return const Center(child: Text('Not signed in.', style: TextStyle(color: Colors.white60)));
    }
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
          const SizedBox(height: 20),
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

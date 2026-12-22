import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:share_plus/share_plus.dart';

import '../../core/api_client.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

final referralProvider = FutureProvider<ReferralInfo>((ref) => ref.watch(apiServiceProvider).fetchReferral());

class InviteScreen extends ConsumerStatefulWidget {
  const InviteScreen({super.key});

  @override
  ConsumerState<InviteScreen> createState() => _InviteScreenState();
}

class _InviteScreenState extends ConsumerState<InviteScreen> {
  final _code = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _redeem(ReferralInfo info, String Function(String, {Map<String, String>? args}) t) async {
    if (_code.text.trim().isEmpty) return;
    setState(() => _busy = true);
    try {
      await ref.read(apiServiceProvider).redeemReferral(_code.text.trim());
      await ref.read(sessionProvider.notifier).refreshUser();
      ref.invalidate(referralProvider);
      if (mounted) AppSnack.show(context, t('invite_redeemed', args: {'coins': '${info.inviteeCoins}'}));
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final referral = ref.watch(referralProvider);
    final settings = ref.watch(settingsProvider).value;
    final appName = settings?.appName ?? 'ViralStories AI';

    return Scaffold(
      appBar: AppBar(title: Text(t('invite_friends'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: referral.when(
        loading: () => const LoadingView(),
        error: (error, _) => AppErrorView(message: '$error', retryLabel: t('retry'), onRetry: () => ref.invalidate(referralProvider)),
        data: (info) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(18),
                gradient: const LinearGradient(colors: [Color(0xFF2A1220), Color(0xFF16131F)]),
                border: Border.all(color: const Color(0xFF33192B)),
              ),
              child: Column(
                children: [
                  Image.asset('assets/images/marketing_bg.webp', height: 110, errorBuilder: (_, _, _) => const Icon(Icons.group_add_rounded, size: 54)),
                  Text(t('invite_hero_title'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 6),
                  Text(
                    t('invite_hero_sub', args: {'inviter': '${info.inviterCoins}', 'invitee': '${info.inviteeCoins}'}),
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 13, color: Color(0xFF9A9AAB), height: 1.45),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(16)),
              child: Column(
                children: [
                  Text(t('your_invite_code'), style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
                  const SizedBox(height: 6),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      SelectableText(info.code, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, letterSpacing: 2)),
                      IconButton(
                        icon: const Icon(Icons.copy_rounded, size: 18),
                        onPressed: () {
                          Clipboard.setData(ClipboardData(text: info.code));
                          AppSnack.show(context, t('copied'));
                        },
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  FilledButton.icon(
                    onPressed: () {
                      SharePlus.instance.share(ShareParams(
                        text: t('invite_share_text', args: {'app': appName, 'code': info.code, 'coins': '${info.inviteeCoins}'}),
                      ));
                    },
                    icon: const Icon(Icons.share_rounded),
                    label: Text(t('share')),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                Expanded(child: _stat(t('invite_hero_title'), '${info.invitedCount}', t('friends_joined'))),
                const SizedBox(width: 10),
                Expanded(child: _stat(t('invite_coins_earned'), '${info.earnedCoins}', t('coins'))),
              ],
            ),
            const SizedBox(height: 18),
            Text(t('invite_how_title'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Text('1. ${t('invite_how_1')}', style: const TextStyle(fontSize: 13, color: Color(0xFFB6B6C6), height: 1.5)),
            Text('2. ${t('invite_how_2', args: {'coins': '${info.inviteeCoins}'})}', style: const TextStyle(fontSize: 13, color: Color(0xFFB6B6C6), height: 1.5)),
            Text('3. ${t('invite_how_3', args: {'coins': '${info.inviterCoins}'})}', style: const TextStyle(fontSize: 13, color: Color(0xFFB6B6C6), height: 1.5)),
            if (info.canRedeem) ...[
              const SizedBox(height: 18),
              Text(t('have_invite_code'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(child: TextField(controller: _code, textCapitalization: TextCapitalization.characters, decoration: InputDecoration(labelText: t('invite_code'))),),
                  const SizedBox(width: 8),
                  FilledButton(
                    style: FilledButton.styleFrom(minimumSize: const Size(90, 50)),
                    onPressed: _busy ? null : () => _redeem(info, t),
                    child: Text(t('activate')),
                  ),
                ],
              ),
            ] else if (info.redeemed) ...[
              const SizedBox(height: 14),
              Text(t('already_redeemed_code'), style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 12.5)),
            ],
          ],
        ),
      ),
    );
  }

  Widget _stat(String label, String value, String unit) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(14)),
      child: Column(
        children: [
          Text(label, style: const TextStyle(fontSize: 11.5, color: Color(0xFF9A9AAB))),
          const SizedBox(height: 4),
          Text(value, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          Text(unit, style: const TextStyle(fontSize: 11, color: Color(0xFF7A7A8C))),
        ],
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/ads.dart';
import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

final rewardConfigProvider = FutureProvider<RewardConfig>((ref) => ref.watch(apiServiceProvider).fetchRewardConfig());

class RewardsScreen extends ConsumerWidget {
  const RewardsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = ref.watch(l10nProvider).t;
    final session = ref.watch(sessionProvider);
    final config = ref.watch(rewardConfigProvider);
    final user = session.user;
    final primary = Theme.of(context).colorScheme.primary;

    return Scaffold(
      appBar: AppBar(
        title: Text(t('earn_rewards'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: Row(
              children: [
                Image.asset('assets/images/ic_stone.png', width: 18, height: 18),
                const SizedBox(width: 5),
                Text(formatCoins(user?.coinsBalance ?? 0), style: TextStyle(fontWeight: FontWeight.w700, color: primary)),
              ],
            ),
          ),
        ],
      ),
      body: !session.isAuthenticated
          ? EmptyState(icon: Icons.card_giftcard_rounded, title: t('Sign In Required'), subtitle: t('sign_in_to_continue'))
          : config.when(
              loading: () => const LoadingView(),
              error: (error, _) => AppErrorView(message: '$error', retryLabel: t('retry'), onRetry: () => ref.invalidate(rewardConfigProvider)),
              data: (data) => RefreshIndicator(
                onRefresh: () async {
                  ref.invalidate(rewardConfigProvider);
                  await ref.read(sessionProvider.notifier).refreshUser();
                },
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    _header(data, t, primary),
                    const SizedBox(height: 16),
                    _checkinCard(context, ref, data, t),
                    const SizedBox(height: 18),
                    Text(t('daily_tasks'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                    Text(t('daily_tasks_desc'), style: const TextStyle(fontSize: 12.5, color: Color(0xFF9A9AAB))),
                    const SizedBox(height: 10),
                    if (data.tasks.isEmpty) EmptyState(title: t('no_tasks_available')),
                    for (final task in data.tasks) _taskTile(context, ref, task, t),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _header(RewardConfig data, String Function(String, {Map<String, String>? args}) t, Color primary) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(18),
        gradient: const LinearGradient(colors: [Color(0xFF29131F), Color(0xFF16131F)]),
        border: Border.all(color: const Color(0xFF33192B)),
      ),
      child: Row(
        children: [
          Image.asset('assets/images/daily_checkin_top_ic.png', width: 54, height: 54, errorBuilder: (_, _, _) => const Icon(Icons.card_giftcard_rounded, size: 44)),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(t('daily_reward_center'), style: const TextStyle(fontSize: 11.5, letterSpacing: 0.6, color: Color(0xFFB6B6C6))),
                const SizedBox(height: 4),
                Text(
                  '+${data.availableCoins} ${t('coins')}',
                  style: TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: primary),
                ),
                Text(
                  data.checkin.claimedToday
                      ? t('come_back_tomorrow')
                      : t('claim_daily_coins'),
                  style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB)),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _checkinCard(BuildContext context, WidgetRef ref, RewardConfig data, String Function(String, {Map<String, String>? args}) t) {
    final primary = Theme.of(context).colorScheme.primary;
    final nextDay = data.checkin.day.clamp(1, data.checkinSchedule.isEmpty ? 1 : data.checkinSchedule.length);
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFF232332))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(t('daily_checkin'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700))),
              if (data.checkin.streak > 0)
                Text('${t('active_streak')}: ${data.checkin.streak}', style: const TextStyle(fontSize: 11, color: Color(0xFFF7B955), fontWeight: FontWeight.w700)),
            ],
          ),
          const SizedBox(height: 4),
          Text(t('consecutive_checkins_desc'), style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
          const SizedBox(height: 14),
          Row(
            children: [
              for (var i = 0; i < data.checkinSchedule.length; i++)
                Expanded(
                  child: Column(
                    children: [
                      Container(
                        height: 48,
                        margin: const EdgeInsets.symmetric(horizontal: 2),
                        decoration: BoxDecoration(
                          color: (i + 1) < nextDay
                              ? const Color(0xFF1E2B20)
                              : (i + 1) == nextDay
                                  ? primary
                                  : const Color(0xFF1C1C28),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        alignment: Alignment.center,
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            if ((i + 1) < nextDay)
                              const Icon(Icons.check_rounded, size: 15, color: Color(0xFF4ADE80))
                            else
                              Image.asset('assets/images/ic_stone.png', width: 15, height: 15),
                            const SizedBox(height: 3),
                            Text('${data.checkinSchedule[i]}', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700)),
                          ],
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text('${t('streak_day')} ${i + 1}', style: const TextStyle(fontSize: 9.5, color: Color(0xFF7A7A8C))),
                    ],
                  ),
                ),
            ],
          ),
          const SizedBox(height: 14),
          FilledButton(
            onPressed: data.checkin.claimedToday ? null : () => _checkin(context, ref, t),
            child: Text(data.checkin.claimedToday ? t('claimed_for_today') : t('claim_todays_reward')),
          ),
        ],
      ),
    );
  }

  Future<void> _checkin(BuildContext context, WidgetRef ref, String Function(String, {Map<String, String>? args}) t) async {
    try {
      await ref.read(apiServiceProvider).checkin();
      ref.invalidate(rewardConfigProvider);
      await ref.read(sessionProvider.notifier).refreshUser();
      if (context.mounted) AppSnack.show(context, t('checkin_claimed'));
    } on ApiException catch (error) {
      if (context.mounted) AppSnack.show(context, error.message);
    }
  }

  Widget _taskTile(BuildContext context, WidgetRef ref, RewardTask task, String Function(String, {Map<String, String>? args}) t) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(14)),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(color: const Color(0xFF1F1F2D), borderRadius: BorderRadius.circular(12)),
            child: Icon(task.isAd ? Icons.play_circle_fill_rounded : Icons.link_rounded, color: const Color(0xFFF7B955), size: 22),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(task.title, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5)),
                const SizedBox(height: 2),
                Row(
                  children: [
                    Image.asset('assets/images/ic_stone.png', width: 13, height: 13),
                    const SizedBox(width: 4),
                    Text('+${task.rewardCoins}', style: const TextStyle(fontSize: 12, color: Color(0xFFF7B955), fontWeight: FontWeight.w700)),
                  ],
                ),
              ],
            ),
          ),
          FilledButton(
            style: FilledButton.styleFrom(minimumSize: const Size(78, 36), padding: const EdgeInsets.symmetric(horizontal: 14)),
            onPressed: () => _runTask(context, ref, task, t),
            child: Text(t('claim'), style: const TextStyle(fontSize: 12.5)),
          ),
        ],
      ),
    );
  }

  Future<void> _runTask(BuildContext context, WidgetRef ref, RewardTask task, String Function(String, {Map<String, String>? args}) t) async {
    final api = ref.read(apiServiceProvider);
    try {
      if (task.isLink) {
        final url = task.targetUrl ?? '';
        if (url.isNotEmpty) {
          await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
        }
        await Future<void>.delayed(const Duration(seconds: 3));
        await api.claimTask(task.id);
      } else {
        final ticket = await api.adTicket(type: 'task', id: task.id);
        final config = await ref.read(appConfigProvider.future);
        final unitId = config.admobUnit('rewarded_id');
        final ads = ref.read(rewardedAdServiceProvider);
        final loaded = await ads.load(unitId, userId: '${ref.read(sessionProvider).user?.id}', customData: ticket.ticket);
        if (!loaded) throw ApiException(t('ad_not_completed'));
        final outcome = await ads.show();
        if (!outcome.earned) throw ApiException(outcome.error ?? t('ad_not_completed'));
        await api.claimTask(task.id);
      }
      ref.invalidate(rewardConfigProvider);
      await ref.read(sessionProvider.notifier).refreshUser();
      if (context.mounted) AppSnack.show(context, t('task_claimed'));
    } on ApiException catch (error) {
      if (context.mounted) AppSnack.show(context, error.message);
    }
  }
}

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/auth_controller.dart';
import '../../models/rewards.dart';
import '../../services/api_service.dart';

class RewardsScreen extends ConsumerStatefulWidget {
  const RewardsScreen({super.key});

  @override
  ConsumerState<RewardsScreen> createState() => _RewardsScreenState();
}

class _RewardsScreenState extends ConsumerState<RewardsScreen> {
  RewardsState? _rewards;
  String? _error;
  bool _loading = true;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final rewards = await ref.read(apiServiceProvider).fetchRewards();
      if (!mounted) return;
      setState(() {
        _rewards = rewards;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.toString();
        _loading = false;
      });
    }
  }

  Future<void> _claimCheckin() async {
    if (_busy || _rewards == null || _rewards!.checkedInToday) return;
    setState(() => _busy = true);
    try {
      await ref.read(apiServiceProvider).dailyCheckin();
      _snack('Daily reward claimed!');
      await ref.read(authControllerProvider.notifier).refreshUser();
      await _load();
    } catch (error) {
      _snack(error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _completeTask(RewardTaskItem task) async {
    if (_busy || task.completedToday) return;
    setState(() => _busy = true);
    try {
      await ref.read(apiServiceProvider).completeRewardTask(task.id);
      _snack('You earned +${task.rewardCoins} coins!');
      await ref.read(authControllerProvider.notifier).refreshUser();
      await _load();
    } catch (error) {
      _snack(error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _copyReferral(String code) async {
    await Clipboard.setData(ClipboardData(text: code));
    _snack('Referral code copied: $code');
  }

  void _snack(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Earn Rewards')),
      body: Builder(
        builder: (context) {
          if (_loading) return const Center(child: CircularProgressIndicator());
          if (_error != null || _rewards == null) {
            return Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(_error ?? 'Could not load rewards.', style: const TextStyle(color: Colors.white60)),
                  const SizedBox(height: 12),
                  FilledButton(onPressed: _load, child: const Text('Retry')),
                ],
              ),
            );
          }
          final rewards = _rewards!;
          return RefreshIndicator(
            onRefresh: _load,
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Icon(Icons.local_fire_department_outlined, color: Color(0xFFF59E0B)),
                            const SizedBox(width: 8),
                            Text('Daily check-in', style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                            const Spacer(),
                            Text('${rewards.streak}-day streak', style: const TextStyle(fontSize: 12, color: Colors.white60)),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: rewards.schedule
                              .map((day) => Expanded(
                                    child: Container(
                                      margin: const EdgeInsets.symmetric(horizontal: 2),
                                      padding: const EdgeInsets.symmetric(vertical: 8),
                                      decoration: BoxDecoration(
                                        color: day.day <= rewards.streak ? const Color(0xFF1E1E2A) : const Color(0xFF14141C),
                                        borderRadius: BorderRadius.circular(8),
                                        border: day.day == rewards.nextDay && !rewards.checkedInToday ? Border.all(color: Theme.of(context).colorScheme.primary) : null,
                                      ),
                                      child: Column(
                                        children: [
                                          Text('D${day.day}', style: const TextStyle(fontSize: 10, color: Colors.white54)),
                                          const SizedBox(height: 2),
                                          Text('${day.coins}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                                        ],
                                      ),
                                    ),
                                  ))
                              .toList(),
                        ),
                        const SizedBox(height: 12),
                        FilledButton.icon(
                          key: const Key('checkin_button'),
                          onPressed: rewards.checkedInToday || _busy ? null : _claimCheckin,
                          icon: const Icon(Icons.redeem_outlined),
                          label: Text(rewards.checkedInToday ? 'Claimed today' : 'Claim +${rewards.nextReward} coins'),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                Text('Earn more coins', style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                const SizedBox(height: 8),
                if (rewards.tasks.isEmpty)
                  const Padding(padding: EdgeInsets.symmetric(vertical: 8), child: Text('No tasks available right now.', style: TextStyle(color: Colors.white60)))
                else
                  ...rewards.tasks.map((task) => Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: ListTile(
                          leading: const Icon(Icons.stars_outlined),
                          title: Text(task.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text('+${task.rewardCoins} coins', style: const TextStyle(fontSize: 12, color: Colors.white54)),
                          trailing: FilledButton(
                            onPressed: task.completedToday || _busy ? null : () => _completeTask(task),
                            style: FilledButton.styleFrom(minimumSize: const Size(72, 36), padding: const EdgeInsets.symmetric(horizontal: 12)),
                            child: Text(task.completedToday ? 'Done' : 'Earn'),
                          ),
                        ),
                      )),
                const SizedBox(height: 18),
                Text('Invite friends', style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                const SizedBox(height: 8),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Share your code — you earn +${rewards.inviteInviterCoins} coins and your friend gets +${rewards.inviteInviteeCoins} coins.',
                          style: const TextStyle(fontSize: 12.5, color: Colors.white60),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                decoration: BoxDecoration(color: const Color(0xFF0B0B10), borderRadius: BorderRadius.circular(10)),
                                child: Text(rewards.referralCode, style: const TextStyle(fontFamily: 'monospace', fontWeight: FontWeight.w700)),
                              ),
                            ),
                            const SizedBox(width: 10),
                            OutlinedButton.icon(
                              onPressed: () => _copyReferral(rewards.referralCode),
                              icon: const Icon(Icons.copy, size: 16),
                              label: const Text('Copy'),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Text('Friends joined: ${rewards.friendsJoined}', style: const TextStyle(fontSize: 12, color: Colors.white54)),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

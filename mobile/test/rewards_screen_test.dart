import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/features/rewards/rewards_screen.dart';
import 'package:viralstories/models/rewards.dart';
import 'package:viralstories/services/api_service.dart';

class _FakeApiService extends ApiService {
  _FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  bool checkedIn = false;
  int coins = 100;
  bool taskDone = false;
  int checkinCalls = 0;
  final List<int> completedTasks = [];

  @override
  Future<RewardsState> fetchRewards() async => RewardsState(
        coins: coins,
        checkedInToday: checkedIn,
        streak: checkedIn ? 3 : 2,
        nextDay: checkedIn ? 4 : 3,
        nextReward: 30,
        schedule: const [
          RewardScheduleDay(day: 1, coins: 10),
          RewardScheduleDay(day: 2, coins: 20),
          RewardScheduleDay(day: 3, coins: 30),
          RewardScheduleDay(day: 4, coins: 40),
          RewardScheduleDay(day: 5, coins: 50),
          RewardScheduleDay(day: 6, coins: 60),
          RewardScheduleDay(day: 7, coins: 100),
        ],
        tasks: [
          RewardTaskItem(id: 7, title: 'Watch a trailer', type: 'link', rewardCoins: 15, completedToday: taskDone),
        ],
        referralCode: 'DR-KHNTWD',
        inviteInviterCoins: 50,
        inviteInviteeCoins: 30,
        friendsJoined: 2,
      );

  @override
  Future<Map<String, dynamic>> dailyCheckin() async {
    checkinCalls++;
    checkedIn = true;
    coins += 30;
    return {'day': 3, 'coins': 30, 'balance': coins};
  }

  @override
  Future<Map<String, dynamic>> completeRewardTask(int taskId) async {
    completedTasks.add(taskId);
    taskDone = true;
    coins += 15;
    return {'coins': 15, 'balance': coins};
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('rewards screen shows schedule, tasks and invite details and claims rewards', (tester) async {
    final api = _FakeApiService();
    await tester.pumpWidget(ProviderScope(
      overrides: [apiServiceProvider.overrideWithValue(api)],
      child: const MaterialApp(home: RewardsScreen()),
    ));
    await tester.pumpAndSettle();

    expect(find.text('Daily check-in'), findsOneWidget);
    expect(find.text('2-day streak'), findsOneWidget);
    expect(find.text('Claim +30 coins'), findsOneWidget);
    expect(find.text('Watch a trailer'), findsOneWidget);
    expect(find.text('DR-KHNTWD'), findsOneWidget);
    expect(find.text('Friends joined: 2'), findsOneWidget);

    await tester.tap(find.byKey(const Key('checkin_button')));
    await tester.pumpAndSettle();

    expect(api.checkinCalls, 1);
    expect(find.text('Claimed today'), findsOneWidget);
    expect(find.text('3-day streak'), findsOneWidget);

    await tester.tap(find.text('Earn'));
    await tester.pumpAndSettle();

    expect(api.completedTasks, [7]);
    expect(find.text('Done'), findsOneWidget);
  });
}

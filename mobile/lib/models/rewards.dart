class RewardScheduleDay {
  const RewardScheduleDay({required this.day, required this.coins});

  final int day;
  final int coins;

  factory RewardScheduleDay.fromJson(Map<String, dynamic> json) => RewardScheduleDay(
        day: (json['day'] as num?)?.toInt() ?? 1,
        coins: (json['coins'] as num?)?.toInt() ?? 0,
      );
}

class RewardTaskItem {
  const RewardTaskItem({
    required this.id,
    required this.title,
    required this.type,
    required this.rewardCoins,
    this.targetUrl,
    required this.completedToday,
  });

  final int id;
  final String title;
  final String type;
  final int rewardCoins;
  final String? targetUrl;
  final bool completedToday;

  RewardTaskItem copyWith({bool? completedToday}) => RewardTaskItem(
        id: id,
        title: title,
        type: type,
        rewardCoins: rewardCoins,
        targetUrl: targetUrl,
        completedToday: completedToday ?? this.completedToday,
      );

  factory RewardTaskItem.fromJson(Map<String, dynamic> json) => RewardTaskItem(
        id: (json['id'] as num).toInt(),
        title: json['title'] as String? ?? '',
        type: json['type'] as String? ?? 'link',
        rewardCoins: (json['reward_coins'] as num?)?.toInt() ?? 0,
        targetUrl: json['target_url'] as String?,
        completedToday: json['completed_today'] == true,
      );
}

class RewardsState {
  const RewardsState({
    required this.coins,
    required this.checkedInToday,
    required this.streak,
    required this.nextDay,
    required this.nextReward,
    required this.schedule,
    required this.tasks,
    required this.referralCode,
    required this.inviteInviterCoins,
    required this.inviteInviteeCoins,
    required this.friendsJoined,
  });

  final int coins;
  final bool checkedInToday;
  final int streak;
  final int nextDay;
  final int nextReward;
  final List<RewardScheduleDay> schedule;
  final List<RewardTaskItem> tasks;
  final String referralCode;
  final int inviteInviterCoins;
  final int inviteInviteeCoins;
  final int friendsJoined;

  RewardsState copyWith({int? coins, bool? checkedInToday, int? streak, int? nextDay, int? nextReward, List<RewardTaskItem>? tasks}) =>
      RewardsState(
        coins: coins ?? this.coins,
        checkedInToday: checkedInToday ?? this.checkedInToday,
        streak: streak ?? this.streak,
        nextDay: nextDay ?? this.nextDay,
        nextReward: nextReward ?? this.nextReward,
        schedule: schedule,
        tasks: tasks ?? this.tasks,
        referralCode: referralCode,
        inviteInviterCoins: inviteInviterCoins,
        inviteInviteeCoins: inviteInviteeCoins,
        friendsJoined: friendsJoined,
      );

  factory RewardsState.fromJson(Map<String, dynamic> json) => RewardsState(
        coins: (json['coins'] as num?)?.toInt() ?? 0,
        checkedInToday: json['checked_in_today'] == true,
        streak: (json['streak'] as num?)?.toInt() ?? 0,
        nextDay: (json['next_day'] as num?)?.toInt() ?? 1,
        nextReward: (json['next_reward'] as num?)?.toInt() ?? 0,
        schedule: (json['schedule'] as List? ?? const [])
            .map((e) => RewardScheduleDay.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        tasks: (json['tasks'] as List? ?? const [])
            .map((e) => RewardTaskItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        referralCode: json['referral_code'] as String? ?? '',
        inviteInviterCoins: (json['invite_inviter_coins'] as num?)?.toInt() ?? 0,
        inviteInviteeCoins: (json['invite_invitee_coins'] as num?)?.toInt() ?? 0,
        friendsJoined: (json['friends_joined'] as num?)?.toInt() ?? 0,
      );
}

class AppNotificationItem {
  const AppNotificationItem({
    required this.id,
    this.title,
    this.body,
    this.imageUrl,
    this.actionUrl,
    required this.isRead,
    this.createdAt,
  });

  final String id;
  final String? title;
  final String? body;
  final String? imageUrl;
  final String? actionUrl;
  final bool isRead;
  final DateTime? createdAt;

  AppNotificationItem copyWith({bool? isRead}) => AppNotificationItem(
        id: id,
        title: title,
        body: body,
        imageUrl: imageUrl,
        actionUrl: actionUrl,
        isRead: isRead ?? this.isRead,
        createdAt: createdAt,
      );

  factory AppNotificationItem.fromJson(Map<String, dynamic> json) => AppNotificationItem(
        id: json['id']?.toString() ?? '',
        title: json['title'] as String?,
        body: json['body'] as String?,
        imageUrl: json['image_url'] as String?,
        actionUrl: json['action_url'] as String?,
        isRead: json['is_read'] == true,
        createdAt: json['created_at'] == null ? null : DateTime.tryParse(json['created_at'] as String),
      );
}

/// Data models for the /api/v1 contract (same shapes as the original DrameReel app).
library;

Map<String, dynamic> _map(dynamic value) =>
    value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};
List<dynamic> _list(dynamic value) => value is List ? value : const [];
String _str(dynamic value, [String fallback = '']) => value == null ? fallback : value.toString();
int _int(dynamic value, [int fallback = 0]) => value is num ? value.toInt() : int.tryParse('$value') ?? fallback;
double _dbl(dynamic value, [double fallback = 0]) => value is num ? value.toDouble() : double.tryParse('$value') ?? fallback;
bool _bool(dynamic value, [bool fallback = false]) {
  if (value is bool) return value;
  if (value is num) return value != 0;
  if (value is String) return ['1', 'true', 'yes', 'on', 'enabled'].contains(value.toLowerCase());
  return fallback;
}

DateTime? parseDate(dynamic value) {
  if (value == null) return null;
  final raw = value.toString();
  if (raw.isEmpty) return null;
  return DateTime.tryParse(raw)?.toLocal();
}

class AppUser {
  const AppUser({
    required this.id,
    required this.userCode,
    required this.name,
    required this.email,
    required this.username,
    this.phone,
    required this.coinsBalance,
    this.membershipExpiresAt,
    this.lastCheckinDate,
    required this.checkinStreak,
    required this.authProvider,
    required this.status,
    required this.emailVerified,
    this.joinedAt,
    required this.avatarUrl,
    required this.twoFactorEnabled,
    required this.availableRewardsCoins,
  });

  final int id;
  final String userCode;
  final String name;
  final String email;
  final String username;
  final String? phone;
  final int coinsBalance;
  final String? membershipExpiresAt;
  final String? lastCheckinDate;
  final int checkinStreak;
  final String authProvider;
  final String status;
  final bool emailVerified;
  final String? joinedAt;
  final String avatarUrl;
  final bool twoFactorEnabled;
  final int availableRewardsCoins;

  bool get isVip {
    final expiry = parseDate(membershipExpiresAt);
    return expiry != null && expiry.isAfter(DateTime.now());
  }

  factory AppUser.fromJson(Map<String, dynamic> json) => AppUser(
        id: _int(json['id']),
        userCode: _str(json['user_code']),
        name: _str(json['name']),
        email: _str(json['email']),
        username: _str(json['username']),
        phone: json['phone'] == null ? null : _str(json['phone']),
        coinsBalance: _int(json['coins_balance']),
        membershipExpiresAt: json['membership_expires_at']?.toString(),
        lastCheckinDate: json['last_checkin_date']?.toString(),
        checkinStreak: _int(json['checkin_streak']),
        authProvider: _str(json['auth_provider'], 'email'),
        status: _str(json['status'], 'active'),
        emailVerified: _bool(json['email_verified']),
        joinedAt: json['joined_at']?.toString(),
        avatarUrl: _str(json['avatar_url']),
        twoFactorEnabled: _bool(json['two_factor_enabled']),
        availableRewardsCoins: _int(json['available_rewards_coins']),
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'user_code': userCode,
        'name': name,
        'email': email,
        'username': username,
        'phone': phone,
        'coins_balance': coinsBalance,
        'membership_expires_at': membershipExpiresAt,
        'last_checkin_date': lastCheckinDate,
        'checkin_streak': checkinStreak,
        'auth_provider': authProvider,
        'status': status,
        'email_verified': emailVerified,
        'joined_at': joinedAt,
        'avatar_url': avatarUrl,
        'two_factor_enabled': twoFactorEnabled,
        'available_rewards_coins': availableRewardsCoins,
      };
}

class CategoryInfo {
  const CategoryInfo({required this.id, required this.name, required this.slug, this.imageUrl});

  final int id;
  final String name;
  final String slug;
  final String? imageUrl;

  factory CategoryInfo.fromJson(Map<String, dynamic> json) => CategoryInfo(
        id: _int(json['id']),
        name: _str(json['name']),
        slug: _str(json['slug']),
        imageUrl: json['image_url'] == null ? null : _str(json['image_url']),
      );
}

class SeriesCard {
  const SeriesCard({
    required this.id,
    required this.slug,
    required this.title,
    this.synopsis = '',
    this.genre = '',
    this.genres = const [],
    required this.isPremium,
    required this.contentRating,
    required this.isFeatured,
    required this.isDubbed,
    required this.initialViews,
    required this.posterUrl,
    required this.featuredImageUrl,
    required this.logoUrl,
    this.freeEpisodes = 0,
    this.searchCount = 0,
    this.watchEpisode = 1,
  });

  final int id;
  final String slug;
  final String title;
  final String synopsis;
  final String genre;
  final List<String> genres;
  final bool isPremium;
  final String contentRating;
  final bool isFeatured;
  final bool isDubbed;
  final int initialViews;
  final String posterUrl;
  final String featuredImageUrl;
  final String logoUrl;
  final int freeEpisodes;
  final int searchCount;
  final int watchEpisode;

  String get image => featuredImageUrl.isNotEmpty ? featuredImageUrl : posterUrl;
  String get cover => posterUrl.isNotEmpty ? posterUrl : featuredImageUrl;

  factory SeriesCard.fromJson(Map<String, dynamic> json) {
    final watch = _map(json['watch']);
    return SeriesCard(
      id: _int(json['id']),
      slug: _str(json['slug']),
      title: _str(json['title']),
      synopsis: _str(json['synopsis']),
      genre: _str(json['genre']),
      genres: _list(json['genres']).map((e) => e.toString()).toList(),
      isPremium: _bool(json['is_premium']),
      contentRating: _str(json['content_rating'], 'all'),
      isFeatured: _bool(json['is_featured']),
      isDubbed: _bool(json['is_dubbed']),
      initialViews: _int(json['initial_views']),
      posterUrl: _str(json['poster_url']),
      featuredImageUrl: _str(json['featured_image_url']),
      logoUrl: _str(json['logo_url']),
      freeEpisodes: _int(json['free_episodes']),
      searchCount: _int(json['search_count']),
      watchEpisode: _int(watch['episode_number'], 1),
    );
  }
}

class HomeSection {
  const HomeSection({required this.key, required this.title, this.categorySlug, this.genre, required this.items});

  final String key;
  final String title;
  final String? categorySlug;
  final String? genre;
  final List<SeriesCard> items;

  bool get isGenre => key.startsWith('genre:');

  factory HomeSection.fromJson(Map<String, dynamic> json) => HomeSection(
        key: _str(json['key']),
        title: _str(json['title']),
        categorySlug: json['category_slug']?.toString(),
        genre: json['genre']?.toString(),
        items: _list(json['items']).map((e) => SeriesCard.fromJson(_map(e))).toList(),
      );
}

class HomeFeed {
  const HomeFeed({required this.hero, required this.categories, required this.sections});

  final List<SeriesCard> hero;
  final List<CategoryInfo> categories;
  final List<HomeSection> sections;

  factory HomeFeed.fromJson(Map<String, dynamic> json) => HomeFeed(
        hero: _list(json['hero']).map((e) => SeriesCard.fromJson(_map(e))).toList(),
        categories: _list(json['categories']).map((e) => CategoryInfo.fromJson(_map(e))).toList(),
        sections: _list(json['sections']).map((e) => HomeSection.fromJson(_map(e))).toList(),
      );
}

class GenreSection {
  const GenreSection({required this.key, required this.title, required this.category, required this.items});

  final String key;
  final String title;
  final CategoryInfo category;
  final List<SeriesCard> items;

  factory GenreSection.fromJson(Map<String, dynamic> json) => GenreSection(
        key: _str(json['key']),
        title: _str(json['title']),
        category: CategoryInfo.fromJson(_map(json['category'])),
        items: _list(json['items']).map((e) => SeriesCard.fromJson(_map(e))).toList(),
      );
}

class PageResult<T> {
  const PageResult({required this.items, required this.page, required this.lastPage, required this.total, this.perPage = 15});

  final List<T> items;
  final int page;
  final int lastPage;
  final int total;
  final int perPage;

  bool get hasMore => page < lastPage;

  factory PageResult.fromJson(dynamic raw, T Function(Map<String, dynamic>) parser) {
    final json = _map(raw);
    return PageResult<T>(
      items: _list(json['data']).map((e) => parser(_map(e))).toList(),
      page: _int(json['current_page'], 1),
      lastPage: _int(json['last_page'], 1),
      total: _int(json['total']),
      perPage: _int(json['per_page'], 15),
    );
  }
}

class EpisodeSource {
  const EpisodeSource({required this.quality, required this.sourceType, required this.sourceUrl});

  final String quality;
  final String sourceType;
  final String sourceUrl;

  factory EpisodeSource.fromJson(Map<String, dynamic> json) => EpisodeSource(
        quality: _str(json['quality']),
        sourceType: _str(json['source_type']),
        sourceUrl: _str(json['source_url']),
      );
}

class EpisodeItem {
  const EpisodeItem({
    required this.id,
    required this.episodeNumber,
    required this.isFree,
    required this.isUnlocked,
    required this.videoUrl,
    required this.sources,
  });

  final int id;
  final int episodeNumber;
  final bool isFree;
  final bool isUnlocked;
  final String videoUrl;
  final List<EpisodeSource> sources;

  factory EpisodeItem.fromJson(Map<String, dynamic> json) => EpisodeItem(
        id: _int(json['id']),
        episodeNumber: _int(json['episode_number']),
        isFree: _bool(json['is_free']),
        isUnlocked: _bool(json['is_unlocked']),
        videoUrl: _str(json['video_url']),
        sources: _list(json['sources']).map((e) => EpisodeSource.fromJson(_map(e))).toList(),
      );
}

class EpisodeRef {
  const EpisodeRef({required this.id, required this.episodeNumber});

  final int id;
  final int episodeNumber;

  factory EpisodeRef.fromJson(Map<String, dynamic> json) =>
      EpisodeRef(id: _int(json['id']), episodeNumber: _int(json['episode_number']));
}

class ResumeInfo {
  const ResumeInfo({required this.episodeNumber, required this.positionMs, required this.completed});

  final int episodeNumber;
  final int positionMs;
  final bool completed;

  factory ResumeInfo.fromJson(Map<String, dynamic> json) => ResumeInfo(
        episodeNumber: _int(json['episode_number']),
        positionMs: _int(json['position_ms']),
        completed: _bool(json['completed']),
      );
}

class UnlockInfo {
  const UnlockInfo({
    required this.method,
    required this.cost,
    required this.allowVip,
    required this.dailyAdLimit,
    required this.adUnlocksToday,
  });

  final String method;
  final int cost;
  final bool allowVip;
  final int dailyAdLimit;
  final int adUnlocksToday;

  bool get coinsEnabled => method == 'coins' || method == 'coins_ads';
  bool get adsEnabled => method == 'ads' || method == 'coins_ads';
  bool get vipOnly => method == 'vip';
  int get adUnlocksLeft => dailyAdLimit <= 0 ? 999 : (dailyAdLimit - adUnlocksToday).clamp(0, 99);

  factory UnlockInfo.fromJson(Map<String, dynamic> json) => UnlockInfo(
        method: _str(json['method'], 'coins_ads'),
        cost: _int(json['cost'], 20),
        allowVip: _bool(json['allow_vip'], true),
        dailyAdLimit: _int(json['daily_ad_limit'], 3),
        adUnlocksToday: _int(json['ad_unlocks_today']),
      );
}

class WatchSeries {
  const WatchSeries({
    required this.id,
    required this.slug,
    required this.title,
    required this.synopsis,
    required this.genres,
    required this.isPremium,
    required this.contentRating,
    required this.isFeatured,
    required this.isDubbed,
    required this.freeEpisodes,
    required this.initialViews,
    required this.viewsCount,
    required this.posterUrl,
    required this.featuredImageUrl,
    required this.logoUrl,
    required this.likesCount,
    required this.isLiked,
    required this.isFavorited,
  });

  final int id;
  final String slug;
  final String title;
  final String synopsis;
  final List<String> genres;
  final bool isPremium;
  final String contentRating;
  final bool isFeatured;
  final bool isDubbed;
  final int freeEpisodes;
  final int initialViews;
  final int viewsCount;
  final String posterUrl;
  final String featuredImageUrl;
  final String logoUrl;
  final int likesCount;
  final bool isLiked;
  final bool isFavorited;

  factory WatchSeries.fromJson(Map<String, dynamic> json) => WatchSeries(
        id: _int(json['id']),
        slug: _str(json['slug']),
        title: _str(json['title']),
        synopsis: _str(json['synopsis']),
        genres: _list(json['genres']).map((e) => e.toString()).toList(),
        isPremium: _bool(json['is_premium']),
        contentRating: _str(json['content_rating'], 'all'),
        isFeatured: _bool(json['is_featured']),
        isDubbed: _bool(json['is_dubbed']),
        freeEpisodes: _int(json['free_episodes']),
        initialViews: _int(json['initial_views']),
        viewsCount: _int(json['views_count']),
        posterUrl: _str(json['poster_url']),
        featuredImageUrl: _str(json['featured_image_url']),
        logoUrl: _str(json['logo_url']),
        likesCount: _int(json['likes_count']),
        isLiked: _bool(json['is_liked']),
        isFavorited: _bool(json['is_favorited']),
      );
}

class WatchData {
  const WatchData({
    required this.series,
    required this.episodes,
    required this.episodesPage,
    required this.episodesPerPage,
    required this.episodesTotal,
    required this.episodesPages,
    this.activeEpisode,
    this.resume,
    required this.unlock,
  });

  final WatchSeries series;
  final List<EpisodeItem> episodes;
  final int episodesPage;
  final int episodesPerPage;
  final int episodesTotal;
  final int episodesPages;
  final EpisodeRef? activeEpisode;
  final ResumeInfo? resume;
  final UnlockInfo unlock;

  factory WatchData.fromJson(Map<String, dynamic> json) => WatchData(
        series: WatchSeries.fromJson(_map(json['series'])),
        episodes: _list(json['episodes']).map((e) => EpisodeItem.fromJson(_map(e))).toList(),
        episodesPage: _int(json['episodes_page'], 1),
        episodesPerPage: _int(json['episodes_per_page'], 30),
        episodesTotal: _int(json['episodes_total']),
        episodesPages: _int(json['episodes_pages'], 1),
        activeEpisode: json['active_episode'] == null ? null : EpisodeRef.fromJson(_map(json['active_episode'])),
        resume: json['resume'] == null ? null : ResumeInfo.fromJson(_map(json['resume'])),
        unlock: UnlockInfo.fromJson(_map(json['unlock'])),
      );
}

class ContinueWatchingItem {
  const ContinueWatchingItem({
    required this.series,
    required this.episodeNumber,
    required this.positionMs,
    required this.durationMs,
    required this.progress,
    required this.completed,
    this.updatedAt,
  });

  final SeriesCard series;
  final int episodeNumber;
  final int positionMs;
  final int durationMs;
  final double progress;
  final bool completed;
  final DateTime? updatedAt;

  factory ContinueWatchingItem.fromJson(Map<String, dynamic> json) => ContinueWatchingItem(
        series: SeriesCard.fromJson(_map(json['series'])),
        episodeNumber: _int(json['episode_number'], 1),
        positionMs: _int(json['position_ms']),
        durationMs: _int(json['duration_ms']),
        progress: _dbl(json['progress']),
        completed: _bool(json['completed']),
        updatedAt: parseDate(json['updated_at']),
      );
}

class RewardTask {
  const RewardTask({
    required this.id,
    required this.title,
    required this.type,
    this.targetUrl,
    required this.rewardCoins,
  });

  final int id;
  final String title;
  final String type;
  final String? targetUrl;
  final int rewardCoins;

  bool get isAd => type == 'ad';
  bool get isLink => type == 'link';

  factory RewardTask.fromJson(Map<String, dynamic> json) => RewardTask(
        id: _int(json['id']),
        title: _str(json['title']),
        type: _str(json['type'], 'ad'),
        targetUrl: json['target_url']?.toString(),
        rewardCoins: _int(json['reward_coins']),
      );
}

class CheckinState {
  const CheckinState({
    required this.claimedToday,
    required this.streak,
    required this.nextStreak,
    required this.day,
    required this.broken,
  });

  final bool claimedToday;
  final int streak;
  final int nextStreak;
  final int day;
  final bool broken;

  factory CheckinState.fromJson(Map<String, dynamic> json) => CheckinState(
        claimedToday: _bool(json['claimed_today']),
        streak: _int(json['streak']),
        nextStreak: _int(json['next_streak']),
        day: _int(json['day'], 1),
        broken: _bool(json['broken']),
      );
}

class RewardConfig {
  const RewardConfig({
    required this.platform,
    required this.enabled,
    required this.checkinSchedule,
    required this.tasks,
    required this.availableCoins,
    required this.checkin,
    required this.serverDate,
  });

  final String platform;
  final bool enabled;
  final List<int> checkinSchedule;
  final List<RewardTask> tasks;
  final int availableCoins;
  final CheckinState checkin;
  final String serverDate;

  factory RewardConfig.fromJson(Map<String, dynamic> json) => RewardConfig(
        platform: _str(json['platform']),
        enabled: _bool(json['enabled']),
        checkinSchedule: _list(json['checkin_schedule']).map((e) => _int(e)).toList(),
        tasks: _list(json['tasks']).map((e) => RewardTask.fromJson(_map(e))).toList(),
        availableCoins: _int(json['available_coins']),
        checkin: CheckinState.fromJson(_map(json['checkin'])),
        serverDate: _str(json['server_date']),
      );
}

class ReferralInfo {
  const ReferralInfo({
    required this.enabled,
    required this.code,
    required this.inviterCoins,
    required this.inviteeCoins,
    required this.invitedCount,
    required this.earnedCoins,
    required this.redeemed,
    required this.canRedeem,
    this.redeemUntil,
    required this.shareUrl,
  });

  final bool enabled;
  final String code;
  final int inviterCoins;
  final int inviteeCoins;
  final int invitedCount;
  final int earnedCoins;
  final bool redeemed;
  final bool canRedeem;
  final String? redeemUntil;
  final String shareUrl;

  factory ReferralInfo.fromJson(Map<String, dynamic> json) => ReferralInfo(
        enabled: _bool(json['enabled']),
        code: _str(json['code']),
        inviterCoins: _int(json['inviter_coins']),
        inviteeCoins: _int(json['invitee_coins']),
        invitedCount: _int(json['invited_count']),
        earnedCoins: _int(json['earned_coins']),
        redeemed: _bool(json['redeemed']),
        canRedeem: _bool(json['can_redeem']),
        redeemUntil: json['redeem_until']?.toString(),
        shareUrl: _str(json['share_url']),
      );
}

class CoinPackage {
  const CoinPackage({
    required this.code,
    required this.name,
    required this.coins,
    required this.priceAmount,
    required this.priceCurrency,
    required this.bonusActive,
    required this.bonusCoins,
    this.bonusEndsAt,
    required this.bonusSecondsRemaining,
  });

  final String code;
  final String name;
  final int coins;
  final double priceAmount;
  final String priceCurrency;
  final bool bonusActive;
  final int bonusCoins;
  final String? bonusEndsAt;
  final int bonusSecondsRemaining;

  int get totalCoins => coins + (bonusActive ? bonusCoins : 0);

  factory CoinPackage.fromJson(Map<String, dynamic> json) => CoinPackage(
        code: _str(json['code']),
        name: _str(json['name']),
        coins: _int(json['coins']),
        priceAmount: _dbl(json['price_amount']),
        priceCurrency: _str(json['price_currency'], 'USD'),
        bonusActive: _bool(json['bonus_active']),
        bonusCoins: _int(json['bonus_coins']),
        bonusEndsAt: json['bonus_ends_at']?.toString(),
        bonusSecondsRemaining: _int(json['bonus_seconds_remaining']),
      );
}

class MembershipPackage {
  const MembershipPackage({
    required this.code,
    required this.name,
    required this.durationDays,
    required this.description,
    required this.priceAmount,
    required this.priceCurrency,
    required this.promoPriceAmount,
    required this.promoActive,
    required this.currentPriceAmount,
    required this.discountPercent,
    required this.promoSecondsRemaining,
  });

  final String code;
  final String name;
  final int durationDays;
  final String description;
  final double priceAmount;
  final String priceCurrency;
  final double promoPriceAmount;
  final bool promoActive;
  final double currentPriceAmount;
  final int discountPercent;
  final int promoSecondsRemaining;

  double get perWeek => durationDays > 0 ? currentPriceAmount / (durationDays / 7) : currentPriceAmount;

  factory MembershipPackage.fromJson(Map<String, dynamic> json) => MembershipPackage(
        code: _str(json['code']),
        name: _str(json['name']),
        durationDays: _int(json['duration_days']),
        description: _str(json['description']),
        priceAmount: _dbl(json['price_amount']),
        priceCurrency: _str(json['price_currency'], 'USD'),
        promoPriceAmount: _dbl(json['promo_price_amount']),
        promoActive: _bool(json['promo_active']),
        currentPriceAmount: _dbl(json['current_price_amount'], _dbl(json['price_amount'])),
        discountPercent: _int(json['discount_percent']),
        promoSecondsRemaining: _int(json['promo_seconds_remaining']),
      );
}

class PaymentOrder {
  const PaymentOrder({
    required this.paymentOrderId,
    required this.provider,
    required this.status,
    required this.itemType,
    required this.coins,
    required this.amount,
    required this.currency,
    required this.packageCode,
    required this.packageName,
    this.paidAt,
    this.createdAt,
  });

  final String paymentOrderId;
  final String provider;
  final String status;
  final String itemType;
  final int coins;
  final double amount;
  final String currency;
  final String packageCode;
  final String packageName;
  final String? paidAt;
  final String? createdAt;

  bool get isPaid => status == 'paid' || status == 'completed' || status == 'success';

  factory PaymentOrder.fromJson(Map<String, dynamic> json) => PaymentOrder(
        paymentOrderId: _str(json['payment_order_id']),
        provider: _str(json['provider']),
        status: _str(json['status'], 'pending'),
        itemType: _str(json['item_type']),
        coins: _int(json['coins']),
        amount: _dbl(json['amount']),
        currency: _str(json['currency'], 'USD'),
        packageCode: _str(json['package_code']),
        packageName: _str(json['package_name']),
        paidAt: json['paid_at']?.toString(),
        createdAt: json['created_at']?.toString(),
      );
}

class UnlockedEpisode {
  const UnlockedEpisode({
    required this.id,
    required this.seriesId,
    required this.seriesTitle,
    required this.seriesSlug,
    required this.posterUrl,
    required this.episodeNumber,
    required this.coinsSpent,
    required this.unlockMethod,
    this.createdAt,
  });

  final int id;
  final int seriesId;
  final String seriesTitle;
  final String seriesSlug;
  final String posterUrl;
  final int episodeNumber;
  final int coinsSpent;
  final String unlockMethod;
  final String? createdAt;

  factory UnlockedEpisode.fromJson(Map<String, dynamic> json) => UnlockedEpisode(
        id: _int(json['id']),
        seriesId: _int(json['series_id']),
        seriesTitle: _str(json['series_title']),
        seriesSlug: _str(json['series_slug']),
        posterUrl: _str(json['poster_url']),
        episodeNumber: _int(json['episode_number']),
        coinsSpent: _int(json['coins_spent']),
        unlockMethod: _str(json['unlock_method']),
        createdAt: json['created_at']?.toString(),
      );
}

class InboxItem {
  const InboxItem({
    required this.id,
    required this.title,
    required this.body,
    required this.imageUrl,
    required this.actionUrl,
    this.readAt,
    this.createdAt,
  });

  final String id;
  final String title;
  final String body;
  final String imageUrl;
  final String actionUrl;
  final String? readAt;
  final String? createdAt;

  bool get isRead => readAt != null;

  factory InboxItem.fromJson(Map<String, dynamic> json) => InboxItem(
        id: _str(json['id']),
        title: _str(json['title']),
        body: _str(json['body']),
        imageUrl: _str(json['image_url']),
        actionUrl: _str(json['action_url']),
        readAt: json['read_at']?.toString(),
        createdAt: json['created_at']?.toString(),
      );
}

class UserDevice {
  const UserDevice({
    required this.id,
    required this.deviceUid,
    required this.platform,
    required this.ipAddress,
    required this.loginMethod,
    required this.brand,
    required this.model,
    required this.deviceName,
    required this.osVersion,
    required this.systemName,
    required this.appVersion,
    required this.appBuild,
    required this.isPhysicalDevice,
    this.lastSeenAt,
    this.createdAt,
  });

  final int id;
  final String deviceUid;
  final String platform;
  final String ipAddress;
  final String loginMethod;
  final String brand;
  final String model;
  final String deviceName;
  final String osVersion;
  final String systemName;
  final String appVersion;
  final String appBuild;
  final bool isPhysicalDevice;
  final String? lastSeenAt;
  final String? createdAt;

  factory UserDevice.fromJson(Map<String, dynamic> json) => UserDevice(
        id: _int(json['id']),
        deviceUid: _str(json['device_uid']),
        platform: _str(json['platform']),
        ipAddress: _str(json['ip_address']),
        loginMethod: _str(json['login_method']),
        brand: _str(json['brand']),
        model: _str(json['model']),
        deviceName: _str(json['device_name']),
        osVersion: _str(json['os_version']),
        systemName: _str(json['system_name']),
        appVersion: _str(json['app_version']),
        appBuild: _str(json['app_build']),
        isPhysicalDevice: _bool(json['is_physical_device'], true),
        lastSeenAt: json['last_seen_at']?.toString(),
        createdAt: json['created_at']?.toString(),
      );
}

class SupportTicket {
  const SupportTicket({
    required this.id,
    required this.subject,
    required this.status,
    required this.lastMessage,
    this.lastMessageAt,
    this.closedAt,
    this.createdAt,
  });

  final int id;
  final String subject;
  final String status;
  final String lastMessage;
  final String? lastMessageAt;
  final String? closedAt;
  final String? createdAt;

  factory SupportTicket.fromJson(Map<String, dynamic> json) => SupportTicket(
        id: _int(json['id']),
        subject: _str(json['subject']),
        status: _str(json['status'], 'open'),
        lastMessage: _str(json['last_message']),
        lastMessageAt: json['last_message_at']?.toString(),
        closedAt: json['closed_at']?.toString(),
        createdAt: json['created_at']?.toString(),
      );
}

class SupportMessage {
  const SupportMessage({required this.id, required this.sender, required this.body, this.createdAt});

  final int id;
  final String sender;
  final String body;
  final String? createdAt;

  bool get isSupport => sender == 'support';

  factory SupportMessage.fromJson(Map<String, dynamic> json) => SupportMessage(
        id: _int(json['id']),
        sender: _str(json['sender'], 'user'),
        body: _str(json['body']),
        createdAt: json['created_at']?.toString(),
      );
}

class SupportTicketDetail {
  const SupportTicketDetail({
    required this.id,
    required this.subject,
    required this.status,
    required this.messages,
    this.lastMessageAt,
    this.closedAt,
    this.createdAt,
  });

  final int id;
  final String subject;
  final String status;
  final List<SupportMessage> messages;
  final String? lastMessageAt;
  final String? closedAt;
  final String? createdAt;

  factory SupportTicketDetail.fromJson(Map<String, dynamic> json) => SupportTicketDetail(
        id: _int(json['id']),
        subject: _str(json['subject']),
        status: _str(json['status'], 'open'),
        messages: _list(json['messages']).map((e) => SupportMessage.fromJson(_map(e))).toList(),
        lastMessageAt: json['last_message_at']?.toString(),
        closedAt: json['closed_at']?.toString(),
        createdAt: json['created_at']?.toString(),
      );
}

class NotificationSettingsModel {
  const NotificationSettingsModel({required this.newEpisode, required this.continueWatching, required this.vipExpiry});

  final bool newEpisode;
  final bool continueWatching;
  final bool vipExpiry;

  factory NotificationSettingsModel.fromJson(Map<String, dynamic> json) => NotificationSettingsModel(
        newEpisode: _bool(json['new_episode'], true),
        continueWatching: _bool(json['continue_watching'], true),
        vipExpiry: _bool(json['vip_expiry'], true),
      );
}

class LanguageOption {
  const LanguageOption({required this.name, required this.code, required this.flag, required this.isDefault});

  final String name;
  final String code;
  final String flag;
  final bool isDefault;

  factory LanguageOption.fromJson(Map<String, dynamic> json) => LanguageOption(
        name: _str(json['name']),
        code: _str(json['code']),
        flag: _str(json['flag']),
        isDefault: _bool(json['is_default']),
      );
}

class AppSettings {
  const AppSettings({
    required this.appName,
    required this.primaryColor,
    required this.primaryColorTo,
    required this.isGradient,
    required this.supportEmail,
    required this.supportPhone,
    required this.maintenanceMode,
    required this.referralEnabled,
    required this.allowEmailVerificationSkip,
    required this.googleLoginEnabled,
    required this.googleClientId,
    required this.appleLoginEnabled,
    required this.phoneLoginEnabled,
    required this.usernamePrefix,
    required this.coinSystemEnabled,
    required this.episodeUnlockCost,
    required this.storeCurrency,
    required this.episodeUnlockMethod,
    required this.dailyAdUnlockLimit,
    required this.privacyPolicy,
    required this.termsOfService,
    required this.cookiePolicy,
    required this.contactUs,
    required this.googlePlayUrl,
    required this.appStoreUrl,
    required this.social,
    required this.raw,
  });

  final String appName;
  final String primaryColor;
  final String primaryColorTo;
  final bool isGradient;
  final String supportEmail;
  final String supportPhone;
  final bool maintenanceMode;
  final bool referralEnabled;
  final bool allowEmailVerificationSkip;
  final bool googleLoginEnabled;
  final String googleClientId;
  final bool appleLoginEnabled;
  final bool phoneLoginEnabled;
  final String usernamePrefix;
  final bool coinSystemEnabled;
  final int episodeUnlockCost;
  final String storeCurrency;
  final String episodeUnlockMethod;
  final int dailyAdUnlockLimit;
  final String privacyPolicy;
  final String termsOfService;
  final String cookiePolicy;
  final String contactUs;
  final String googlePlayUrl;
  final String appStoreUrl;
  final Map<String, String> social;
  final Map<String, dynamic> raw;

  factory AppSettings.fromJson(Map<String, dynamic> json) {
    final auth = _map(json['auth']);
    final monetization = _map(json['monetization']);
    final legal = _map(json['legal']);
    final links = _map(json['app_links']);
    final social = _map(json['social']);
    return AppSettings(
      appName: _str(json['app_name'], 'ViralStories AI'),
      primaryColor: _str(json['primary_color'], '#e11d48'),
      primaryColorTo: _str(json['primary_color_to'], '#f97316'),
      isGradient: _bool(json['is_gradient'], true),
      supportEmail: _str(json['support_email']),
      supportPhone: _str(json['support_phone']),
      maintenanceMode: _bool(json['maintenance_mode']),
      referralEnabled: _bool(json['referral_enabled'], true),
      allowEmailVerificationSkip: _bool(auth['allow_email_verification_skip'], true),
      googleLoginEnabled: _bool(auth['google_login_enabled']),
      googleClientId: _str(auth['google_client_id']),
      appleLoginEnabled: _bool(auth['apple_login_enabled']),
      phoneLoginEnabled: _bool(auth['phone_login_enabled']),
      usernamePrefix: _str(auth['username_prefix'], 'Drama'),
      coinSystemEnabled: _bool(monetization['coin_system_enabled'], true),
      episodeUnlockCost: _int(monetization['episode_unlock_cost'], 20),
      storeCurrency: _str(monetization['store_currency'], 'USD'),
      episodeUnlockMethod: _str(monetization['episode_unlock_method'], 'coins_ads'),
      dailyAdUnlockLimit: _int(monetization['daily_ad_unlock_limit'], 3),
      privacyPolicy: _str(legal['privacy_policy']),
      termsOfService: _str(legal['terms_of_service']),
      cookiePolicy: _str(legal['cookie_policy']),
      contactUs: _str(legal['contact_us']),
      googlePlayUrl: _str(links['google_play']),
      appStoreUrl: _str(links['app_store']),
      social: {for (final entry in social.entries) entry.key: _str(entry.value)},
      raw: json,
    );
  }
}

class AppConfigData {
  const AppConfigData({
    required this.platform,
    required this.versionCode,
    required this.forceUpdate,
    required this.updateLink,
    required this.castEnabled,
    required this.adsEnabled,
    required this.ads,
    required this.raw,
  });

  final String platform;
  final String versionCode;
  final bool forceUpdate;
  final String updateLink;
  final bool castEnabled;
  final bool adsEnabled;
  final Map<String, dynamic> ads;
  final Map<String, dynamic> raw;

  String admobUnit(String key) => _str(_map(_map(ads['admob'])[key]));

  factory AppConfigData.fromJson(Map<String, dynamic> json) {
    final general = _map(json['general']);
    final ads = _map(json['ads']);
    return AppConfigData(
      platform: _str(json['platform']),
      versionCode: _str(general['version_code'], '1'),
      forceUpdate: _bool(general['force_update']),
      updateLink: _str(general['update_link']),
      castEnabled: _bool(general['cast_enabled'], true),
      adsEnabled: _bool(ads['enabled'], true),
      ads: ads,
      raw: json,
    );
  }
}

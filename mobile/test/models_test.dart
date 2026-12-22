import 'package:flutter_test/flutter_test.dart';
import 'package:viralstories/core/models.dart';

void main() {
  test('AppUser parses the /auth/me payload and knows VIP state', () {
    final user = AppUser.fromJson({
      'id': 54,
      'user_code': 'DR-KHNTWD',
      'name': 'Demo User',
      'email': 'user@example.com',
      'username': 'a',
      'phone': null,
      'coins_balance': 39930,
      'membership_expires_at': DateTime.now().add(const Duration(days: 10)).toIso8601String(),
      'last_checkin_date': '2026-12-20',
      'checkin_streak': 2,
      'auth_provider': 'email',
      'status': 'active',
      'email_verified': true,
      'joined_at': '2026-08-12 08:20:31',
      'avatar_url': 'https://cdn.example.com/avatar.jpg',
      'two_factor_enabled': false,
      'available_rewards_coins': 345,
    });

    expect(user.userCode, 'DR-KHNTWD');
    expect(user.coinsBalance, 39930);
    expect(user.checkinStreak, 2);
    expect(user.emailVerified, isTrue);
    expect(user.isVip, isTrue);
    expect(user.twoFactorEnabled, isFalse);
  });

  test('HomeFeed parses hero, categories and genre sections', () {
    final feed = HomeFeed.fromJson({
      'hero': [
        {'id': 17, 'slug': 'love-lies-latte', 'title': 'Love, Lies & Latte', 'is_premium': true, 'content_rating': 'all', 'genres': ['Drama', 'Revenge'], 'free_episodes': 2, 'initial_views': 52258}
      ],
      'categories': [
        {'id': 8, 'name': 'Hadith', 'slug': 'hadith', 'image_url': null}
      ],
      'sections': [
        {
          'key': 'new_releases',
          'title': 'New releases',
          'items': [
            {'id': 18, 'slug': 'when-the-wolf-fell-in-love', 'title': 'When the Wolf Fell in Love', 'initial_views': 81665}
          ],
        },
        {
          'key': 'genre:hadith',
          'title': 'Hadith',
          'category_slug': 'hadith',
          'genre': 'hadith',
          'items': [],
        },
      ],
    });

    expect(feed.hero.single.isPremium, isTrue);
    expect(feed.hero.single.genres, ['Drama', 'Revenge']);
    expect(feed.hero.single.freeEpisodes, 2);
    expect(feed.categories.single.slug, 'hadith');
    expect(feed.sections.first.key, 'new_releases');
    expect(feed.sections.last.isGenre, isTrue);
    expect(feed.sections.last.categorySlug, 'hadith');
  });

  test('WatchData exposes unlock rules and episode sources', () {
    final data = WatchData.fromJson({
      'series': {'id': 18, 'slug': 'wolf', 'title': 'Wolf', 'genres': ['Romance'], 'is_premium': true, 'free_episodes': 1, 'views_count': 10, 'likes_count': 4, 'is_liked': false, 'is_favorited': true},
      'episodes': [
        {'id': 325, 'episode_number': 1, 'is_free': true, 'is_unlocked': true, 'video_url': 'https://cdn/stream/1.mp4', 'sources': [{'quality': '1080p', 'source_type': 'upload', 'source_url': 'https://cdn/stream/1.mp4'}]},
        {'id': 326, 'episode_number': 2, 'is_free': false, 'is_unlocked': false, 'video_url': '', 'sources': []},
      ],
      'episodes_page': 1,
      'episodes_per_page': 30,
      'episodes_total': 67,
      'episodes_pages': 3,
      'active_episode': {'id': 325, 'episode_number': 1},
      'resume': {'episode_number': 1, 'position_ms': 5000, 'completed': false},
      'unlock': {'method': 'coins_ads', 'cost': 20, 'allow_vip': true, 'daily_ad_limit': 3, 'ad_unlocks_today': 1},
    });

    expect(data.episodesTotal, 67);
    expect(data.episodesPages, 3);
    expect(data.episodes.first.isUnlocked, isTrue);
    expect(data.episodes.last.isUnlocked, isFalse);
    expect(data.episodes.first.sources.single.quality, '1080p');
    expect(data.activeEpisode?.id, 325);
    expect(data.resume?.positionMs, 5000);
    expect(data.unlock.coinsEnabled, isTrue);
    expect(data.unlock.adsEnabled, isTrue);
    expect(data.unlock.adUnlocksLeft, 2);
    expect(data.series.isFavorited, isTrue);
  });

  test('RewardConfig, packages and orders parse their fields', () {
    final config = RewardConfig.fromJson({
      'platform': 'android',
      'enabled': true,
      'checkin_schedule': [10, 20, 30, 40, 50, 60, 70],
      'tasks': [
        {'id': 7, 'title': 'Task 1', 'type': 'ad', 'reward_coins': 20},
      ],
      'available_coins': 345,
      'checkin': {'claimed_today': false, 'streak': 0, 'next_streak': 1, 'day': 1, 'broken': true},
      'server_date': '2026-12-22',
    });
    expect(config.tasks.single.isAd, isTrue);
    expect(config.checkin.day, 1);
    expect(config.checkinSchedule.last, 70);

    final coins = CoinPackage.fromJson({'code': 'coins_100', 'name': 'Pack 100 coins', 'coins': 100, 'price_amount': 3, 'price_currency': 'USD', 'bonus_active': true, 'bonus_coins': 20});
    expect(coins.totalCoins, 120);

    final vip = MembershipPackage.fromJson({'code': 'vip_7_days', 'name': 'Vip 7 day', 'duration_days': 7, 'price_amount': 5, 'price_currency': 'USD', 'promo_active': false, 'current_price_amount': 5, 'discount_percent': 0});
    expect(vip.perWeek, 5);

    final order = PaymentOrder.fromJson({'payment_order_id': '01abc', 'provider': 'stripe', 'status': 'paid', 'item_type': 'coins', 'coins': 500, 'amount': 9.99, 'currency': 'USD', 'package_code': 'coins_500', 'package_name': 'Pack 500'});
    expect(order.isPaid, isTrue);
  });
}

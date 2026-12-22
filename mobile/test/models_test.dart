import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:viralstories/core/app_config.dart';
import 'package:viralstories/core/theme.dart';
import 'package:viralstories/models/catalog.dart';
import 'package:viralstories/models/home_feed.dart';
import 'package:viralstories/models/user.dart';

void main() {
  group('AppUser', () {
    test('parses the API user payload', () {
      final user = AppUser.fromJson({
        'id': 54,
        'uid': 'DR-KHNTWD',
        'name': 'Rosie Tyler',
        'username': 'Drama_33944',
        'email': 'user@example.com',
        'phone': null,
        'avatar': 'https://cdn.example.com/a.jpg',
        'coins': 120,
        'bonus_coins': 5,
        'vip': true,
        'vip_expires_at': '2027-01-01T00:00:00+00:00',
        'referral_code': 'DR-KHNTWD',
        'email_verified': true,
      });

      expect(user.id, 54);
      expect(user.name, 'Rosie Tyler');
      expect(user.coins, 120);
      expect(user.vip, isTrue);
      expect(user.vipExpiresAt, isNotNull);
      expect(user.emailVerified, isTrue);
      expect(user.toJson()['uid'], 'DR-KHNTWD');
    });
  });

  group('Catalog', () {
    final seriesJson = {
      'id': 10,
      'title': 'Beneath the Hypnosis',
      'slug': 'beneath-the-hypnosis',
      'synopsis': 'A stormy night...',
      'poster': 'https://cdn.example.com/poster.jpg',
      'featured_image': 'https://cdn.example.com/featured.jpg',
      'is_premium': true,
      'is_featured': true,
      'free_episodes': 3,
      'episode_price': 20,
      'views': 12345,
      'likes': 640,
      'genres': ['Drama', 'Revenge'],
      'episodes_count': 40,
    };

    test('parses a series card', () {
      final series = Series.fromJson(seriesJson);

      expect(series.title, 'Beneath the Hypnosis');
      expect(series.isPremium, isTrue);
      expect(series.freeEpisodes, 3);
      expect(series.genres, ['Drama', 'Revenge']);
      expect(series.episodesCount, 40);
    });

    test('parses series detail with locked and unlocked episodes', () {
      final detail = SeriesDetail.fromJson({
        ...seriesJson,
        'episodes': [
          {'id': 101, 'series_id': 10, 'number': 1, 'title': 'Pilot', 'source_type': 'upload', 'is_locked': false, 'video_url': 'https://cdn.example.com/stream?signature=x'},
          {'id': 102, 'series_id': 10, 'number': 2, 'title': 'Second', 'source_type': 'upload', 'is_locked': true, 'video_url': ''},
        ],
        'is_favorite': true,
        'resume_episode_number': 2,
        'progress_ms': 12000,
      });

      expect(detail.isFavorite, isTrue);
      expect(detail.episodes, hasLength(2));
      expect(detail.episodes.first.isLocked, isFalse);
      expect(detail.episodes.first.videoUrl, contains('/stream'));
      expect(detail.episodes.last.isLocked, isTrue);
      expect(detail.episodeByNumber(2)?.id, 102);
      expect(detail.resumeEpisodeNumber, 2);
    });
  });

  group('HomeFeed', () {
    test('parses sections and continue watching progress', () {
      final feed = HomeFeed.fromJson({
        'featured': [
          {'id': 1, 'title': 'Featured', 'slug': 'featured', 'poster': 'p.jpg'},
        ],
        'trending': [],
        'latest': [],
        'continue_watching': [
          {
            'series': {'id': 2, 'title': 'Continue', 'slug': 'continue', 'poster': 'c.jpg'},
            'episode_id': 9,
            'episode_number': 4,
            'progress_ms': 30000,
            'duration_ms': 120000,
            'watched_at': '2026-12-22T10:00:00+00:00',
          }
        ],
        'categories': [
          {'id': 1, 'name': 'Drama', 'slug': 'drama', 'icon': 'film'}
        ],
      });

      expect(feed.featured.single.title, 'Featured');
      expect(feed.continueWatching.single.progress, closeTo(0.25, 0.0001));
      expect(feed.categories.single.slug, 'drama');
    });
  });

  group('AppConfig', () {
    test('maps the /app/config payload', () {
      final config = AppConfig.fromJson({
        'app': {'name': 'ViralStories AI', 'primary_color': '#e11d48', 'primary_color_to': '#f97316', 'maintenance_mode': false},
        'support': {'email': 'support@mail.com', 'phone': '+18005555555'},
        'social': {'facebook': 'https://facebook.com/x'},
        'store': {'play_store_url': 'https://play.google.com', 'app_store_url': 'https://apple.com'},
        'legal': {'privacy_policy': 'https://x/privacy', 'terms_of_service': 'https://x/terms'},
        'update': {'platform': 'android', 'version_code': '7', 'force_update': true, 'update_link': ''},
        'features': {'ads_enabled': true},
        'auth': {'google': true, 'apple': false, 'phone': false},
        'rewards': {'welcome_bonus_coins': 10, 'episode_unlock_cost': 20, 'daily_ad_unlock_limit': 3, 'invite_inviter_coins': 50, 'invite_invitee_coins': 30},
        'ads': {'admob_banner_id': 'banner-1'},
      });

      expect(config.appName, 'ViralStories AI');
      expect(config.forceUpdate, isTrue);
      expect(config.versionCode, '7');
      expect(config.ads['admob_banner_id'], 'banner-1');
      expect(config.unlockCost, 20);
      expect(config.social['facebook'], 'https://facebook.com/x');
    });
  });

  group('theme helpers', () {
    test('parses hex colors and formats numbers', () {
      expect(colorFromHex('#e11d48').toARGB32(), 0xFFE11D48);
      expect(colorFromHex('#12345', fallback: const Color(0xFF000000)).toARGB32(), 0xFF000000);
      expect(colorFromHex('f0a').toARGB32(), 0xFFFF00AA);
      expect(compactNumber(950), '950');
      expect(compactNumber(15000), '15.0K');
      expect(compactNumber(2300000), '2.3M');
      expect(formatDuration(const Duration(minutes: 2, seconds: 5)), '02:05');
      expect(formatDuration(const Duration(hours: 1, minutes: 2, seconds: 5)), '1:02:05');
    });
  });
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/ads.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/core/app_config.dart';
import 'package:viralstories/core/auth_controller.dart';
import 'package:viralstories/models/user.dart';
import 'package:viralstories/features/catalog/series_detail_screen.dart';
import 'package:viralstories/models/catalog.dart';
import 'package:viralstories/services/api_service.dart';

class _FakeRewardedAds implements RewardedAdService {
  _FakeRewardedAds({this.outcome = const RewardOutcome(earned: true), this.onEarned});

  final bool loadResult = true;
  final RewardOutcome outcome;
  final void Function()? onEarned;
  final List<String> loadedUnits = [];
  String? lastUserId;
  String? lastCustomData;
  int shown = 0;

  @override
  Future<bool> load(String adUnitId, {String? userId, String? customData}) async {
    loadedUnits.add(adUnitId);
    lastUserId = userId;
    lastCustomData = customData;
    return loadResult;
  }

  @override
  Future<RewardOutcome> show() async {
    shown++;
    if (outcome.earned) onEarned?.call();
    return outcome;
  }
}

class _FakeApiService extends ApiService {
  _FakeApiService({this.adsEnabled = true}) : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  final bool adsEnabled;
  bool unlocked = false;
  int fetchEpisodeCalls = 0;

  @override
  Future<AppConfig> fetchConfig({String? platform}) async {
    return AppConfig.fromJson({
      'app': {'name': 'ViralStories AI', 'primary_color': '#e11d48', 'primary_color_to': '#f97316'},
      'ads': {'admob_status': adsEnabled, 'admob_rewarded_id': 'ca-app-pub-test/rewarded'},
      'store': {'play_store_url': 'https://play.google.com', 'app_store_url': 'https://apple.com'},
      'update': {'platform': 'android', 'version_code': '1', 'force_update': false},
    });
  }

  Episode get _episode => Episode(
        id: 101,
        seriesId: 10,
        number: 1,
        title: 'Pilot',
        sourceType: 'upload',
        isLocked: !unlocked,
        videoUrl: unlocked ? 'https://cdn.example.com/signed/ep1.mp4?signature=x' : '',
      );

  @override
  Future<SeriesDetail> fetchSeriesDetail(String slug) async {
    return SeriesDetail(
      series: const Series(
        id: 10,
        title: 'Paid Show',
        slug: 'paid-show',
        poster: 'https://cdn.example.com/poster.jpg',
        isPremium: true,
        isFeatured: false,
        freeEpisodes: 0,
        episodePrice: 20,
        views: 10,
        likes: 2,
        genres: ['Drama'],
        episodesCount: 1,
      ),
      episodes: [_episode],
      isFavorite: false,
      resumeEpisodeNumber: 1,
      progressMs: 0,
    );
  }

  @override
  Future<Episode> fetchEpisode(int id) async {
    fetchEpisodeCalls++;
    return _episode;
  }

  @override
  Future<Episode> unlockEpisode(int episodeId, {String method = 'coins'}) async {
    throw ApiException('Rewarded unlocks are granted by the ad network.', statusCode: 422);
  }
}

class _LoggedInAuth extends AuthController {
  @override
  AuthState build() => const AuthState(
        user: AppUser(
          id: 54,
          uid: 'DR-KHNTWD',
          name: 'Viewer',
          username: 'Drama_33944',
          email: 'viewer@example.com',
          coins: 5,
          bonusCoins: 0,
          vip: false,
          referralCode: 'DR-KHNTWD',
          emailVerified: true,
        ),
        token: 'token',
        restored: true,
      );
}

Widget _wrap(_FakeApiService api, _FakeRewardedAds ads, Widget child) {
  return ProviderScope(
    overrides: [
      apiServiceProvider.overrideWithValue(api),
      rewardedAdServiceProvider.overrideWithValue(ads),
      authControllerProvider.overrideWith(_LoggedInAuth.new),
      adConfirmPollIntervalProvider.overrideWithValue(Duration.zero),
      adConfirmAttemptsProvider.overrideWithValue(3),
    ],
    child: child,
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('rewarded ad unlock waits for the server callback and opens the player', (tester) async {
    final api = _FakeApiService();
    final ads = _FakeRewardedAds(onEarned: () => api.unlocked = true);

    await tester.pumpWidget(_wrap(api, ads, const MaterialApp(home: SeriesDetailScreen(slug: 'paid-show'))));
    await tester.pumpAndSettle();

    expect(find.text('Paid Show'), findsWidgets);
    expect(find.byIcon(Icons.lock_outline), findsOneWidget);

    await tester.ensureVisible(find.byIcon(Icons.lock_outline));
    await tester.pumpAndSettle();
    await tester.tap(find.byIcon(Icons.lock_outline));
    await tester.pumpAndSettle();

    expect(find.text('Unlock Episode 1'), findsOneWidget);
    await tester.tap(find.text('Watch a rewarded ad'));
    await tester.pumpAndSettle();

    expect(ads.loadedUnits, ['ca-app-pub-test/rewarded']);
    expect(ads.lastUserId, '54');
    expect(ads.lastCustomData, '{"episode_id":101}');
    expect(ads.shown, 1);
    expect(api.fetchEpisodeCalls, greaterThanOrEqualTo(1));
    expect(find.text('Paid Show · EP 1'), findsOneWidget);
  });

  testWidgets('rewarded ad button is refused when ads are disabled in the admin settings', (tester) async {
    final api = _FakeApiService(adsEnabled: false);
    final ads = _FakeRewardedAds();

    await tester.pumpWidget(_wrap(api, ads, const MaterialApp(home: SeriesDetailScreen(slug: 'paid-show'))));
    await tester.pumpAndSettle();

    await tester.ensureVisible(find.byIcon(Icons.lock_outline));
    await tester.pumpAndSettle();
    await tester.tap(find.byIcon(Icons.lock_outline));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Watch a rewarded ad'));
    await tester.pump();

    expect(ads.shown, 0);
    expect(find.text('Rewarded ads are not available right now. Please try again later.'), findsOneWidget);
  });

  testWidgets('no unlock happens when the viewer closes the ad early', (tester) async {
    final api = _FakeApiService();
    final ads = _FakeRewardedAds(outcome: const RewardOutcome(earned: false));

    await tester.pumpWidget(_wrap(api, ads, const MaterialApp(home: SeriesDetailScreen(slug: 'paid-show'))));
    await tester.pumpAndSettle();

    await tester.ensureVisible(find.byIcon(Icons.lock_outline));
    await tester.pumpAndSettle();
    await tester.tap(find.byIcon(Icons.lock_outline));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Watch a rewarded ad'));
    await tester.pumpAndSettle();

    expect(ads.shown, 1);
    expect(api.fetchEpisodeCalls, 0);
    expect(find.text('Paid Show · EP 1'), findsNothing);
  });
}

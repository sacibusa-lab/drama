import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';

class RewardOutcome {
  const RewardOutcome({required this.earned, this.error});

  final bool earned;
  final String? error;
}

abstract class RewardedAdService {
  Future<bool> load(String adUnitId, {String? userId, String? customData});

  Future<RewardOutcome> show();
}

class GoogleRewardedAdService implements RewardedAdService {
  static bool _initialized = false;
  RewardedAd? _ad;

  Future<void> _ensureInitialized() async {
    if (_initialized) return;
    try {
      await MobileAds.instance.initialize();
      _initialized = true;
    } catch (error) {
      debugPrint('MobileAds initialisation failed: $error');
    }
  }

  @override
  Future<bool> load(String adUnitId, {String? userId, String? customData}) async {
    try {
      await _ensureInitialized();
      final completer = Completer<bool>();
      RewardedAd.load(
        adUnitId: adUnitId,
        request: const AdRequest(),
        rewardedAdLoadCallback: RewardedAdLoadCallback(
          onAdLoaded: (ad) async {
            _ad = ad;
            // Server-side verification options make AdMob send user_id + custom_data
            // to the SSV callback, which is what actually grants the unlock.
            if (userId != null && userId.isNotEmpty) {
              try {
                await ad.setServerSideOptions(
                  ServerSideVerificationOptions(userId: userId, customData: customData),
                );
              } catch (error) {
                debugPrint('Rewarded ad SSV options failed: $error');
              }
            }
            if (!completer.isCompleted) completer.complete(true);
          },
          onAdFailedToLoad: (error) {
            _ad = null;
            debugPrint('Rewarded ad failed to load: ${error.message}');
            if (!completer.isCompleted) completer.complete(false);
          },
        ),
      );
      return await completer.future;
    } catch (error) {
      debugPrint('Rewarded ad load error: $error');
      return false;
    }
  }

  @override
  Future<RewardOutcome> show() async {
    final ad = _ad;
    if (ad == null) return const RewardOutcome(earned: false, error: 'No ad loaded.');
    final completer = Completer<RewardOutcome>();
    var earned = false;
    ad.fullScreenContentCallback = FullScreenContentCallback(
      onAdDismissedFullScreenContent: (ad) {
        ad.dispose();
        _ad = null;
        if (!completer.isCompleted) completer.complete(RewardOutcome(earned: earned));
      },
      onAdFailedToShowFullScreenContent: (ad, error) {
        ad.dispose();
        _ad = null;
        if (!completer.isCompleted) completer.complete(RewardOutcome(earned: false, error: error.message));
      },
    );
    await ad.show(onUserEarnedReward: (ad, reward) {
      earned = true;
    });
    return completer.future;
  }
}

final rewardedAdServiceProvider = Provider<RewardedAdService>((ref) => GoogleRewardedAdService());

/// Delay between polls while waiting for the ad network's server callback.
final adConfirmPollIntervalProvider = Provider<Duration>((ref) => const Duration(milliseconds: 1500));

final adConfirmAttemptsProvider = Provider<int>((ref) => 8);

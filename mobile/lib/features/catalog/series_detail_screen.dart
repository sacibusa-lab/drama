import 'dart:convert';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/ads.dart';
import '../../core/app_config.dart';
import '../../core/auth_controller.dart';
import '../../models/catalog.dart';
import '../../services/api_service.dart';
import '../player/player_screen.dart';

class SeriesDetailScreen extends ConsumerStatefulWidget {
  const SeriesDetailScreen({super.key, required this.slug, this.initialTitle});

  final String slug;
  final String? initialTitle;

  @override
  ConsumerState<SeriesDetailScreen> createState() => _SeriesDetailScreenState();
}

class _SeriesDetailScreenState extends ConsumerState<SeriesDetailScreen> {
  SeriesDetail? _detail;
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
      final detail = await ref.read(apiServiceProvider).fetchSeriesDetail(widget.slug);
      if (!mounted) return;
      setState(() {
        _detail = detail;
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

  Future<void> _toggleFavorite() async {
    final detail = _detail;
    if (detail == null || _busy) return;
    if (!ref.read(authControllerProvider).isAuthenticated) {
      _snack('Please sign in to save series to My List.');
      return;
    }
    setState(() => _busy = true);
    try {
      final isFavorite = await ref.read(apiServiceProvider).toggleFavorite(detail.series.id);
      if (!mounted) return;
      setState(() {
        _detail = SeriesDetail(
          series: detail.series,
          episodes: detail.episodes,
          isFavorite: isFavorite,
          resumeEpisodeNumber: detail.resumeEpisodeNumber,
          progressMs: detail.progressMs,
        );
      });
      _snack(isFavorite ? 'Added to My List.' : 'Removed from My List.');
    } catch (error) {
      _snack(error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _openEpisode(Episode episode) async {
    final detail = _detail;
    if (detail == null) return;
    if (!episode.isLocked) {
      _play(detail.series, episode, episode.videoUrl);
      return;
    }
    if (!ref.read(authControllerProvider).isAuthenticated) {
      _snack('Sign in to unlock this episode.');
      return;
    }
    final price = detail.series.episodePrice > 0 ? detail.series.episodePrice : 20;
    final method = await showModalBottomSheet<String>(
      context: context,
      backgroundColor: const Color(0xFF14141C),
      builder: (context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text('Unlock Episode ${episode.number}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 6),
              Text('Use $price coins or watch a short rewarded ad to unlock this episode.',
                  style: const TextStyle(fontSize: 12.5, color: Colors.white60)),
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: () => Navigator.of(context).pop('coins'),
                icon: const Icon(Icons.monetization_on_outlined),
                label: Text('Unlock for $price coins'),
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: () => Navigator.of(context).pop('ad'),
                icon: const Icon(Icons.ondemand_video_outlined),
                label: const Text('Watch a rewarded ad'),
              ),
            ],
          ),
        ),
      ),
    );
    if (method == null) return;
    if (method == 'ad') {
      await _unlockWithRewardedAd(episode);
      return;
    }
    await _unlockWithCoins(episode);
  }

  Future<void> _unlockWithCoins(Episode episode) async {
    setState(() => _busy = true);
    try {
      final unlocked = await ref.read(apiServiceProvider).unlockEpisode(episode.id, method: 'coins');
      if (!mounted) return;
      await ref.read(authControllerProvider.notifier).refreshUser();
      _applyUnlocked(episode, unlocked);
      _snack('Episode unlocked successfully!');
      _play(_detail!.series, unlocked, unlocked.videoUrl);
    } catch (error) {
      _snack(error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _unlockWithRewardedAd(Episode episode) async {
    AppConfig? config;
    try {
      config = await ref.read(appConfigProvider.future);
    } catch (_) {
      config = null;
    }
    final ads = config?.ads ?? const {};
    final adUnitId = (ads['admob_rewarded_id'] ?? '').toString();
    if (config == null || ads['admob_status'] != true || adUnitId.isEmpty) {
      _snack('Rewarded ads are not available right now. Please try again later.');
      return;
    }
    setState(() => _busy = true);
    try {
      final rewardedAds = ref.read(rewardedAdServiceProvider);
      final userId = ref.read(authControllerProvider).user?.id;
      final loaded = await rewardedAds.load(
        adUnitId,
        userId: userId?.toString(),
        customData: jsonEncode({'episode_id': episode.id}),
      );
      if (!mounted) return;
      if (!loaded) {
        _snack('No ad is available right now. Please try again shortly.');
        return;
      }
      final outcome = await rewardedAds.show();
      if (!mounted) return;
      if (!outcome.earned) {
        if (outcome.error != null) _snack(outcome.error!);
        return;
      }

      _snack('Reward received — confirming your unlock…');
      final api = ref.read(apiServiceProvider);
      final interval = ref.read(adConfirmPollIntervalProvider);
      final attempts = ref.read(adConfirmAttemptsProvider);
      for (var attempt = 0; attempt < attempts; attempt++) {
        if (interval > Duration.zero) {
          await Future<void>.delayed(interval);
        }
        if (!mounted) return;
        final fresh = await api.fetchEpisode(episode.id);
        if (!fresh.isLocked) {
          _applyUnlocked(episode, fresh);
          _snack('Episode unlocked successfully!');
          _play(_detail!.series, fresh, fresh.videoUrl);
          return;
        }
      }
      _snack('We could not confirm the reward yet. Please try again in a moment.');
    } catch (error) {
      _snack(error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _applyUnlocked(Episode original, Episode unlocked) {
    final detail = _detail;
    if (detail == null) return;
    setState(() {
      _detail = SeriesDetail(
        series: detail.series,
        episodes: detail.episodes.map((item) => item.id == unlocked.id ? unlocked : item).toList(),
        isFavorite: detail.isFavorite,
        resumeEpisodeNumber: detail.resumeEpisodeNumber,
        progressMs: detail.progressMs,
      );
    });
  }

  void _play(Series series, Episode episode, String videoUrl) {
    if (videoUrl.isEmpty) {
      _snack('This episode has no playable video yet.');
      return;
    }
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => PlayerScreen(series: series, episode: episode, videoUrl: videoUrl),
      ),
    );
  }

  void _snack(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    final detail = _detail;
    return Scaffold(
      appBar: AppBar(
        title: Text(detail?.series.title ?? widget.initialTitle ?? 'Series'),
        actions: [
          if (detail != null)
            IconButton(
              onPressed: _busy ? null : _toggleFavorite,
              icon: Icon(detail.isFavorite ? Icons.favorite : Icons.favorite_border),
              tooltip: 'My List',
            ),
        ],
      ),
      body: Builder(
        builder: (context) {
          if (_loading) return const Center(child: CircularProgressIndicator());
          if (_error != null || detail == null) {
            return Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(_error ?? 'Series not found.', style: const TextStyle(color: Colors.white60)),
                  const SizedBox(height: 12),
                  FilledButton(onPressed: _load, child: const Text('Retry')),
                ],
              ),
            );
          }
          final series = detail.series;
          return RefreshIndicator(
            onRefresh: _load,
            child: ListView(
              padding: const EdgeInsets.only(bottom: 40),
              children: [
                AspectRatio(
                  aspectRatio: 16 / 9,
                  child: Stack(
                    fit: StackFit.expand,
                    children: [
                      CachedNetworkImage(
                        imageUrl: series.featuredImage ?? series.poster,
                        fit: BoxFit.cover,
                        errorWidget: (context, url, error) => const ColoredBox(color: Color(0xFF14141C)),
                      ),
                      const DecoratedBox(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topCenter,
                            end: Alignment.bottomCenter,
                            colors: [Colors.transparent, Color(0xFF0B0B10)],
                          ),
                        ),
                      ),
                      if (series.isPremium)
                        Positioned(
                          top: 12,
                          left: 12,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: Theme.of(context).colorScheme.primary,
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: const Text('PREMIUM', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Colors.white)),
                          ),
                        ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 4, 16, 0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(series.title, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          const Icon(Icons.visibility_outlined, size: 14, color: Colors.white54),
                          const SizedBox(width: 4),
                          Text('${series.views}', style: const TextStyle(fontSize: 12, color: Colors.white54)),
                          const SizedBox(width: 14),
                          const Icon(Icons.thumb_up_alt_outlined, size: 14, color: Colors.white54),
                          const SizedBox(width: 4),
                          Text('${series.likes}', style: const TextStyle(fontSize: 12, color: Colors.white54)),
                          const SizedBox(width: 14),
                          Text('${series.episodesCount} episodes', style: const TextStyle(fontSize: 12, color: Colors.white54)),
                        ],
                      ),
                      if (series.genres.isNotEmpty) ...[
                        const SizedBox(height: 10),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: series.genres
                              .map((genre) => Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(20),
                                      border: Border.all(color: Colors.white12),
                                    ),
                                    child: Text(genre, style: const TextStyle(fontSize: 11, color: Colors.white70)),
                                  ))
                              .toList(),
                        ),
                      ],
                      if ((series.synopsis ?? '').isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Text(series.synopsis!, style: const TextStyle(fontSize: 13, color: Colors.white70, height: 1.5)),
                      ],
                      const SizedBox(height: 18),
                      Text('Episodes (${detail.episodes.length})', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 10),
                      GridView.builder(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
                          maxCrossAxisExtent: 74,
                          mainAxisSpacing: 10,
                          crossAxisSpacing: 10,
                          childAspectRatio: 1.35,
                        ),
                        itemCount: detail.episodes.length,
                        itemBuilder: (context, index) {
                          final episode = detail.episodes[index];
                          final isCurrent = episode.number == detail.resumeEpisodeNumber && detail.progressMs > 0;
                          return InkWell(
                            onTap: _busy ? null : () => _openEpisode(episode),
                            borderRadius: BorderRadius.circular(10),
                            child: Container(
                              alignment: Alignment.center,
                              decoration: BoxDecoration(
                                color: isCurrent ? const Color(0xFF1E1E2A) : const Color(0xFF14141C),
                                borderRadius: BorderRadius.circular(10),
                                border: isCurrent ? Border.all(color: Theme.of(context).colorScheme.primary) : null,
                              ),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    episode.isLocked ? Icons.lock_outline : Icons.play_arrow_rounded,
                                    size: 16,
                                    color: episode.isLocked ? Colors.white38 : Colors.white,
                                  ),
                                  const SizedBox(height: 2),
                                  Text('${episode.number}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ],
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

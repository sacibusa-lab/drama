import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:share_plus/share_plus.dart';
import 'package:video_player/video_player.dart';

import '../../core/ads.dart';
import '../../core/api_client.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class WatchScreen extends ConsumerStatefulWidget {
  const WatchScreen({super.key, required this.slug, this.episode});

  final String slug;
  final int? episode;

  @override
  ConsumerState<WatchScreen> createState() => _WatchScreenState();
}

class _WatchScreenState extends ConsumerState<WatchScreen> {
  WatchData? _data;
  String? _error;
  bool _loading = true;
  int _page = 1;
  VideoPlayerController? _video;
  int _activeEpisodeId = 0;
  Timer? _progressTimer;
  bool _busy = false;
  List<SeriesCard> _similar = const [];

  @override
  void initState() {
    super.initState();
    _load();
    _progressTimer = Timer.periodic(const Duration(seconds: 10), (_) => _saveProgress());
  }

  @override
  void dispose() {
    _progressTimer?.cancel();
    _saveProgress();
    _video?.dispose();
    super.dispose();
  }

  Future<void> _load({int? page, int? episode}) async {
    setState(() {
      _loading = _data == null;
      _error = null;
    });
    try {
      final data = await ref.read(apiServiceProvider).fetchWatch(
            widget.slug,
            episode: episode ?? widget.episode,
            page: page ?? _page,
          );
      if (!mounted) return;
      setState(() {
        _data = data;
        _page = data.episodesPage;
        _loading = false;
      });
      final active = data.activeEpisode;
      if (active != null) {
        _activeEpisodeId = active.id;
        _prepareEpisode(_episodeById(active.id));
      }
      _loadSimilar();
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _loading = false;
      });
    }
  }

  Future<void> _loadSimilar() async {
    try {
      final items = await ref.read(apiServiceProvider).fetchRecommendations(limit: 10);
      if (!mounted) return;
      setState(() => _similar = items.where((item) => item.slug != widget.slug).take(10).toList());
    } catch (_) {}
  }

  EpisodeItem? _episodeById(int id) {
    for (final episode in _data?.episodes ?? const <EpisodeItem>[]) {
      if (episode.id == id) return episode;
    }
    return null;
  }

  Future<void> _prepareEpisode(EpisodeItem? episode) async {
    if (episode == null) return;
    await _video?.dispose();
    _video = null;
    if (episode.isUnlocked && episode.videoUrl.isNotEmpty) {
      final controller = VideoPlayerController.networkUrl(Uri.parse(episode.videoUrl));
      _video = controller;
      try {
        await controller.initialize();
        await controller.play();
        controller.addListener(_onVideoTick);
      } catch (_) {}
    }
    if (mounted) setState(() {});
  }

  void _onVideoTick() {
    if (!mounted) return;
    setState(() {});
    final video = _video;
    final data = _data;
    if (video == null || data == null) return;
    if (video.value.isInitialized && video.value.position >= video.value.duration - const Duration(seconds: 2) && video.value.duration > Duration.zero) {
      final current = _episodeById(_activeEpisodeId);
      final next = _nextEpisode(current?.episodeNumber ?? 0);
      if (next != null) _selectEpisode(next);
    }
  }

  EpisodeItem? _nextEpisode(int number) {
    for (final episode in _data?.episodes ?? const <EpisodeItem>[]) {
      if (episode.episodeNumber == number + 1) return episode;
    }
    return null;
  }

  Future<void> _saveProgress() async {
    final data = _data;
    final video = _video;
    if (data == null || video == null || !video.value.isInitialized) return;
    if (!ref.read(sessionProvider).isAuthenticated) return;
    final episode = _episodeById(_activeEpisodeId);
    if (episode == null) return;
    try {
      await ref.read(apiServiceProvider).saveProgress(
            seriesId: data.series.id,
            episodeNumber: episode.episodeNumber,
            positionMs: video.value.position.inMilliseconds,
            durationMs: video.value.duration.inMilliseconds,
          );
    } catch (_) {}
  }

  Future<void> _selectEpisode(EpisodeItem episode) async {
    if (_activeEpisodeId == episode.id && _video != null) return;
    _activeEpisodeId = episode.id;
    await _prepareEpisode(episode);
    if (episode.isUnlocked && episode.videoUrl.isEmpty) {
      await _load(episode: episode.episodeNumber);
    }
  }

  Future<void> _toggleLike() async {
    final data = _data;
    if (data == null) return;
    if (!ref.read(sessionProvider).isAuthenticated) return _requireLogin();
    try {
      final result = await ref.read(apiServiceProvider).toggleLike('${data.series.id}');
      if (!mounted) return;
      setState(() {
        _data = _copySeries(data, likesCount: result.likesCount, isLiked: result.isLiked);
      });
    } on ApiException catch (error) {
      AppSnack.show(context, error.message);
    }
  }

  Future<void> _toggleFavorite() async {
    final data = _data;
    if (data == null) return;
    if (!ref.read(sessionProvider).isAuthenticated) return _requireLogin();
    try {
      final favorited = await ref.read(apiServiceProvider).toggleMyList('${data.series.id}');
      if (!mounted) return;
      setState(() => _data = _copySeries(data, isFavorited: favorited));
      AppSnack.show(context, ref.read(l10nProvider).t(favorited ? 'added_to_list' : 'removed_from_list'));
    } on ApiException catch (error) {
      AppSnack.show(context, error.message);
    }
  }

  WatchData _copySeries(WatchData data, {int? likesCount, bool? isLiked, bool? isFavorited}) {
    final series = data.series;
    return WatchData(
      series: WatchSeries(
        id: series.id,
        slug: series.slug,
        title: series.title,
        synopsis: series.synopsis,
        genres: series.genres,
        isPremium: series.isPremium,
        contentRating: series.contentRating,
        isFeatured: series.isFeatured,
        isDubbed: series.isDubbed,
        freeEpisodes: series.freeEpisodes,
        initialViews: series.initialViews,
        viewsCount: series.viewsCount,
        posterUrl: series.posterUrl,
        featuredImageUrl: series.featuredImageUrl,
        logoUrl: series.logoUrl,
        likesCount: likesCount ?? series.likesCount,
        isLiked: isLiked ?? series.isLiked,
        isFavorited: isFavorited ?? series.isFavorited,
      ),
      episodes: data.episodes,
      episodesPage: data.episodesPage,
      episodesPerPage: data.episodesPerPage,
      episodesTotal: data.episodesTotal,
      episodesPages: data.episodesPages,
      activeEpisode: data.activeEpisode,
      resume: data.resume,
      unlock: data.unlock,
    );
  }

  void _requireLogin() {
    final t = ref.read(l10nProvider).t;
    AppSnack.show(context, t('Sign In Required'));
    context.push('/login');
  }

  Future<void> _unlockCoins(EpisodeItem episode) async {
    if (!ref.read(sessionProvider).isAuthenticated) return _requireLogin();
    final t = ref.read(l10nProvider).t;
    final data = _data!;
    setState(() => _busy = true);
    try {
      await ref.read(apiServiceProvider).unlockEpisode(episode.id, method: 'coins');
      await ref.read(sessionProvider.notifier).refreshUser();
      if (!mounted) return;
      AppSnack.show(context, t('episode_unlocked_successfully'));
      await _load(episode: episode.episodeNumber);
    } on ApiException catch (error) {
      if (!mounted) return;
      AppSnack.show(context, error.message);
      if (error.message.contains('Insufficient')) {
        context.push('/wallet');
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
    if (data.unlock.cost > 0) _maybeVipUpsell();
  }

  void _maybeVipUpsell() {}

  Future<void> _unlockWithAd(EpisodeItem episode) async {
    if (!ref.read(sessionProvider).isAuthenticated) return _requireLogin();
    final t = ref.read(l10nProvider).t;
    setState(() => _busy = true);
    try {
      final api = ref.read(apiServiceProvider);
      final ticket = await api.adTicket(type: 'episode', id: episode.id);
      final config = await ref.read(appConfigProvider.future);
      final unitId = config.admobUnit('rewarded_id');
      if (unitId.isEmpty) {
        throw ApiException(t('ad_not_completed'));
      }
      final ads = ref.read(rewardedAdServiceProvider);
      final loaded = await ads.load(unitId, userId: '${ref.read(sessionProvider).user?.id}', customData: ticket.ticket);
      if (!loaded) throw ApiException(t('ad_not_completed'));
      final outcome = await ads.show();
      if (!outcome.earned) throw ApiException(outcome.error ?? t('ad_not_completed'));
      try {
        await api.unlockEpisode(episode.id, method: 'ad', ticket: ticket.ticket);
      } on ApiException catch (error) {
        if (!error.message.contains('Already unlocked')) rethrow;
      }
      await ref.read(sessionProvider.notifier).refreshUser();
      if (!mounted) return;
      AppSnack.show(context, t('episode_unlocked_successfully'));
      await _load(episode: episode.episodeNumber);
    } on ApiException catch (error) {
      if (!mounted) return;
      AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _showUnlockSheet(EpisodeItem episode) {
    final t = ref.read(l10nProvider).t;
    final data = _data!;
    final unlock = data.unlock;
    final user = ref.watch(sessionProvider).user;
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      builder: (context) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 26),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(t('unlock_episode'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
            const SizedBox(height: 4),
            Text('EP ${episode.episodeNumber}', textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF9A9AAB))),
            const SizedBox(height: 18),
            if (unlock.coinsEnabled)
              FilledButton.icon(
                onPressed: () {
                  Navigator.pop(context);
                  _unlockCoins(episode);
                },
                icon: Image.asset('assets/images/ic_stone.png', width: 18, height: 18),
                label: Text(t('unlock_with_coins', args: {'cost': '${unlock.cost}', 'unit': t('coins')})),
              ),
            if (unlock.adsEnabled) ...[
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: unlock.adUnlocksLeft > 0
                    ? () {
                        Navigator.pop(context);
                        _unlockWithAd(episode);
                      }
                    : null,
                icon: const Icon(Icons.play_circle_outline_rounded),
                label: Text(unlock.adUnlocksLeft > 0 ? t('watch_ad_to_unlock') : t('daily_ad_limit_reached')),
              ),
            ],
            if (unlock.allowVip) ...[
              const SizedBox(height: 14),
              TextButton(
                onPressed: () {
                  Navigator.pop(context);
                  context.push('/wallet?tab=vip');
                },
                child: Text(t('Skip the coins — get VIP instead')),
              ),
            ],
            if (user != null) ...[
              const SizedBox(height: 6),
              Text(
                '${t('my_coins_balance')}: ${user.coinsBalance}',
                textAlign: TextAlign.center,
                style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 12.5),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Future<void> _report() async {
    if (!ref.read(sessionProvider).isAuthenticated) return _requireLogin();
    final t = ref.read(l10nProvider).t;
    final reasons = [t('report_reason_video'), t('report_reason_audio'), t('report_reason_subtitles'), t('report_reason_other')];
    String selected = reasons.first;
    await showDialog<void>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (dialogContext, setLocal) => AlertDialog(
          title: Text(t('report_episode')),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              for (final reason in reasons)
                RadioListTile<String>(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  value: reason,
                  groupValue: selected,
                  title: Text(reason),
                  onChanged: (value) => setLocal(() => selected = value ?? reason),
                ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(dialogContext), child: Text(t('app_cancel'))),
            FilledButton(
              onPressed: () async {
                Navigator.pop(dialogContext);
                try {
                  await ref.read(apiServiceProvider).reportEpisode(_activeEpisodeId, reason: selected);
                  if (mounted) AppSnack.show(context, t('report_submitted'));
                } on ApiException catch (error) {
                  if (mounted) AppSnack.show(context, error.message);
                }
              },
              child: Text(t('Submit Report')),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    if (_loading) {
      return Scaffold(appBar: AppBar(), body: const LoadingView());
    }
    final data = _data;
    if (data == null) {
      return Scaffold(
        appBar: AppBar(),
        body: AppErrorView(message: _error ?? '', retryLabel: t('retry'), onRetry: () => _load()),
      );
    }
    final series = data.series;
    final active = _episodeById(_activeEpisodeId);

    return Scaffold(
      backgroundColor: const Color(0xFF0B0B10),
      body: SafeArea(
        child: Column(
          children: [
            _videoArea(data, active, t),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.only(bottom: 30),
                children: [
                  _titleRow(series, active, t),
                  _actionRow(series, active, t),
                  _episodesGrid(data, t),
                  if (_similar.isNotEmpty) ...[
                    SectionHeader(title: t('You May Also Like')),
                    SizedBox(
                      height: 208,
                      child: ListView.separated(
                        scrollDirection: Axis.horizontal,
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        itemCount: _similar.length,
                        separatorBuilder: (_, _) => const SizedBox(width: 12),
                        itemBuilder: (context, index) {
                          final item = _similar[index];
                          return SeriesPosterCard(series: item, onTap: () => context.pushReplacement('/watch/${item.slug}'));
                        },
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _videoArea(WatchData data, EpisodeItem? active, String Function(String, {Map<String, String>? args}) t) {
    final video = _video;
    final className = active != null && !active.isUnlocked ? 'locked' : '';
    return Container(
      color: Colors.black,
      height: 240,
      width: double.infinity,
      child: Stack(
        alignment: Alignment.center,
        fit: StackFit.expand,
        children: [
          if (className != 'locked' && video != null && video.value.isInitialized)
            AspectRatio(
              aspectRatio: video.value.aspectRatio == 0 ? 16 / 9 : video.value.aspectRatio,
              child: VideoPlayer(video),
            )
          else
            AppImage(url: data.series.featuredImageUrl.isNotEmpty ? data.series.featuredImageUrl : data.series.posterUrl),
          Positioned(
            top: 4,
            left: 4,
            child: IconButton(
              icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 20),
              onPressed: () {
                if (context.canPop()) {
                  context.pop();
                } else {
                  context.go('/home');
                }
              },
            ),
          ),
          Positioned(
            top: 6,
            right: 6,
            child: IconButton(icon: const Icon(Icons.flag_outlined, size: 20), onPressed: _report, tooltip: t('report_episode')),
          ),
          if (active == null)
            const CircularProgressIndicator(strokeWidth: 2.2)
          else if (!active.isUnlocked)
            _lockedOverlay(active, t)
          else if (video != null && video.value.isInitialized)
            GestureDetector(
              onTap: () => setState(() {
                video.value.isPlaying ? video.pause() : video.play();
              }),
              child: AnimatedOpacity(
                opacity: video.value.isPlaying ? 0 : 1,
                duration: const Duration(milliseconds: 200),
                child: Container(
                  color: Colors.black26,
                  alignment: Alignment.center,
                  child: const Icon(Icons.play_arrow_rounded, size: 62),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _lockedOverlay(EpisodeItem episode, String Function(String, {Map<String, String>? args}) t) {
    return Container(
      color: Colors.black54,
      alignment: Alignment.center,
      padding: const EdgeInsets.all(18),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.lock_rounded, size: 34, color: Colors.white70),
          const SizedBox(height: 8),
          Text('EP ${episode.episodeNumber}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
          const SizedBox(height: 12),
          SizedBox(
            width: 200,
            child: FilledButton(
              onPressed: _busy ? null : () => _showUnlockSheet(episode),
              child: Text(t('unlock_now')),
            ),
          ),
        ],
      ),
    );
  }

  Widget _titleRow(WatchSeries series, EpisodeItem? active, String Function(String, {Map<String, String>? args}) t) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(series.title, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
          const SizedBox(height: 6),
          Row(
            children: [
              RatingBadge(rating: series.contentRating, size: 18),
              const SizedBox(width: 8),
              Text(
                active != null ? 'EP ${active.episodeNumber} / ${_data!.episodesTotal}' : '',
                style: const TextStyle(fontSize: 12.5, color: Color(0xFF9A9AAB)),
              ),
              const SizedBox(width: 10),
              const Icon(Icons.remove_red_eye_outlined, size: 14, color: Color(0xFF9A9AAB)),
              const SizedBox(width: 3),
              Text('${series.viewsCount}', style: const TextStyle(fontSize: 12.5, color: Color(0xFF9A9AAB))),
            ],
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              for (final genre in series.genres.take(4))
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                  decoration: BoxDecoration(color: const Color(0xFF191925), borderRadius: BorderRadius.circular(14)),
                  child: Text(genre, style: const TextStyle(fontSize: 11, color: Color(0xFFB6B6C6))),
                ),
            ],
          ),
          if (series.synopsis.isNotEmpty) ...[
            const SizedBox(height: 10),
            Text(series.synopsis, maxLines: 4, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, height: 1.45, color: Color(0xFFB6B6C6))),
          ],
        ],
      ),
    );
  }

  Widget _actionRow(WatchSeries series, EpisodeItem? active, String Function(String, {Map<String, String>? args}) t) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(10, 10, 10, 4),
      child: Row(
        children: [
          Expanded(
            child: _actionButton(
              icon: series.isLiked ? Icons.favorite_rounded : Icons.favorite_border_rounded,
              label: '${series.likesCount}',
              onTap: _toggleLike,
              active: series.isLiked,
            ),
          ),
          Expanded(
            child: _actionButton(
              icon: series.isFavorited ? Icons.bookmark_rounded : Icons.bookmark_border_rounded,
              label: t('Add to Watchlist'),
              onTap: _toggleFavorite,
              active: series.isFavorited,
            ),
          ),
          Expanded(
            child: _actionButton(
              icon: Icons.ios_share_rounded,
              label: t('share'),
              onTap: () {
                final url = '${ref.read(apiServiceProvider).client.baseUrl.replaceFirst('/api/v1', '')}/watch/${series.slug}';
                SharePlus.instance.share(ShareParams(text: '${series.title} - $url'));
              },
            ),
          ),
          if (_nextEpisode(active?.episodeNumber ?? 0) != null)
            Expanded(
              child: _actionButton(
                icon: Icons.skip_next_rounded,
                label: t('next_episode'),
                onTap: () {
                  final next = _nextEpisode(active?.episodeNumber ?? 0);
                  if (next != null) _selectEpisode(next);
                },
              ),
            ),
        ],
      ),
    );
  }

  Widget _actionButton({required IconData icon, required String label, required VoidCallback onTap, bool active = false}) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Column(
          children: [
            Icon(icon, size: 22, color: active ? Theme.of(context).colorScheme.primary : Colors.white70),
            const SizedBox(height: 4),
            Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 10.5, color: Color(0xFF9A9AAB))),
          ],
        ),
      ),
    );
  }

  Widget _episodesGrid(WatchData data, String Function(String, {Map<String, String>? args}) t) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(title: '${t('episodes')} (${data.episodesTotal})'),
        if (data.episodesPages > 1)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: [
                Expanded(
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(4),
                    child: LinearProgressIndicator(value: data.episodesPage / data.episodesPages, minHeight: 4, backgroundColor: const Color(0xFF1C1C28)),
                  ),
                ),
                const SizedBox(width: 10),
                Text('${data.episodesPage}/${data.episodesPages}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF9A9AAB))),
                if (data.episodesPage < data.episodesPages)
                  TextButton(
                    onPressed: () => _load(page: data.episodesPage + 1, episode: _episodeById(_activeEpisodeId)?.episodeNumber),
                    child: Text(t('more_episodes')),
                  ),
              ],
            ),
          ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
          child: Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final episode in data.episodes)
                GestureDetector(
                  onTap: () {
                    if (!episode.isUnlocked) {
                      setState(() => _activeEpisodeId = episode.id);
                      _prepareEpisode(episode);
                      _showUnlockSheet(episode);
                    } else {
                      _selectEpisode(episode);
                    }
                  },
                  child: Container(
                    width: 54,
                    height: 44,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: episode.id == _activeEpisodeId
                          ? Theme.of(context).colorScheme.primary
                          : const Color(0xFF191925),
                      borderRadius: BorderRadius.circular(9),
                      border: episode.id == _activeEpisodeId ? null : Border.all(color: const Color(0xFF232332)),
                    ),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text('${episode.episodeNumber}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                        if (!episode.isUnlocked) const Icon(Icons.lock_rounded, size: 10, color: Color(0xFFB6B6C6)),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }
}

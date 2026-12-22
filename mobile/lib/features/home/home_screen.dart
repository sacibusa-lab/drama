import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

final homeFeedProvider = FutureProvider<HomeFeed>((ref) => ref.watch(apiServiceProvider).fetchHome());

final continueWatchingProvider = FutureProvider<List<ContinueWatchingItem>>((ref) async {
  final session = ref.watch(sessionProvider);
  if (!session.isAuthenticated) return const [];
  return ref.watch(apiServiceProvider).fetchContinueWatching();
});

final unreadInboxProvider = FutureProvider<int>((ref) async {
  final session = ref.watch(sessionProvider);
  if (!session.isAuthenticated) return 0;
  return ref.watch(apiServiceProvider).fetchUnreadCount();
});

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({super.key});

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  final _heroController = PageController(viewportFraction: 0.88);
  int _heroPage = 0;

  @override
  void dispose() {
    _heroController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final home = ref.watch(homeFeedProvider);
    final session = ref.watch(sessionProvider);
    final unread = ref.watch(unreadInboxProvider).value ?? 0;
    final primary = Theme.of(context).colorScheme.primary;

    return Scaffold(
      appBar: AppBar(
        titleSpacing: 16,
        title: Row(
          children: [
            ClipRRect(borderRadius: BorderRadius.circular(8), child: Image.asset('assets/images/icon.png', width: 28, height: 28)),
            const SizedBox(width: 10),
            Text(t('nav_home'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
          ],
        ),
        actions: [
          IconButton(icon: const Icon(Icons.search_rounded), onPressed: () => context.push('/search')),
          IconButton(
            onPressed: () => context.push('/inbox'),
            icon: Badge(
              isLabelVisible: unread > 0,
              label: Text('$unread'),
              child: const Icon(Icons.notifications_none_rounded),
            ),
          ),
          Padding(
            padding: const EdgeInsets.only(right: 8),
            child: GestureDetector(
              onTap: () => session.isAuthenticated ? context.push('/rewards') : context.push('/login'),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(color: const Color(0xFF1A1A25), borderRadius: BorderRadius.circular(20)),
                child: Row(
                  children: [
                    Image.asset('assets/images/ic_stone.png', width: 16, height: 16),
                    const SizedBox(width: 5),
                    Text('${session.user?.coinsBalance ?? 0}', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: primary)),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
      body: home.when(
        loading: () => const LoadingView(),
        error: (error, _) => AppErrorView(message: '$error', retryLabel: t('retry'), onRetry: () => ref.invalidate(homeFeedProvider)),
        data: (feed) => RefreshIndicator(
          color: primary,
          onRefresh: () async {
            ref.invalidate(homeFeedProvider);
            ref.invalidate(continueWatchingProvider);
            ref.invalidate(unreadInboxProvider);
            await ref.read(homeFeedProvider.future);
          },
          child: ListView(
            padding: const EdgeInsets.only(bottom: 40),
            children: [
              if (feed.hero.isNotEmpty) _hero(feed.hero, t),
              _categoryChips(feed.categories, t),
              _continueWatching(t),
              for (final section in feed.sections) ..._section(section, t),
            ],
          ),
        ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push(session.isAuthenticated ? '/rewards' : '/login'),
        backgroundColor: const Color(0xFF1E1E2B),
        foregroundColor: Colors.white,
        elevation: 2,
        icon: Image.asset('assets/images/mine_earn_rewards.png', width: 20, height: 20),
        label: Text(t('earn_rewards'), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
      ),
    );
  }

  Widget _hero(List<SeriesCard> hero, String Function(String, {Map<String, String>? args}) t) {
    return Padding(
      padding: const EdgeInsets.only(top: 6, bottom: 4),
      child: SizedBox(
        height: 210,
        child: Stack(
          alignment: Alignment.bottomCenter,
          children: [
            PageView.builder(
              controller: _heroController,
              itemCount: hero.length,
              onPageChanged: (page) => setState(() => _heroPage = page),
              itemBuilder: (context, index) {
                final series = hero[index];
                return Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 6),
                  child: GestureDetector(
                    onTap: () => context.push('/watch/${series.slug}'),
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        AppImage(url: series.image, borderRadius: BorderRadius.circular(16)),
                        Positioned(
                          left: 0,
                          right: 0,
                          bottom: 0,
                          child: Container(
                            padding: const EdgeInsets.fromLTRB(14, 34, 14, 12),
                            decoration: BoxDecoration(
                              borderRadius: const BorderRadius.vertical(bottom: Radius.circular(16)),
                              gradient: LinearGradient(
                                begin: Alignment.topCenter,
                                end: Alignment.bottomCenter,
                                colors: [Colors.transparent, Colors.black.withValues(alpha: 0.82)],
                              ),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(series.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                                const SizedBox(height: 6),
                                Row(
                                  children: [
                                    RatingBadge(rating: series.contentRating, size: 16),
                                    const SizedBox(width: 6),
                                    Expanded(
                                      child: Text(
                                        series.genres.take(3).join(' · '),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 11.5, color: Color(0xFFC9C9D6)),
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                                      decoration: BoxDecoration(
                                        gradient: const LinearGradient(colors: [Color(0xFFE11D48), Color(0xFFF97316)]),
                                        borderRadius: BorderRadius.circular(16),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          const Icon(Icons.play_arrow_rounded, size: 15),
                                          Text(t('home_play'), style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
            Positioned(
              bottom: 6,
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  for (var i = 0; i < hero.length; i++)
                    AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      margin: const EdgeInsets.symmetric(horizontal: 2),
                      width: i == _heroPage ? 14 : 5,
                      height: 4,
                      decoration: BoxDecoration(
                        color: i == _heroPage ? Colors.white : Colors.white38,
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _categoryChips(List<CategoryInfo> categories, String Function(String, {Map<String, String>? args}) t) {
    if (categories.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(title: t('categories'), onMore: () => context.go('/genres'), moreLabel: t('view_all')),
        SizedBox(
          height: 40,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            itemCount: categories.length,
            separatorBuilder: (_, _) => const SizedBox(width: 8),
            itemBuilder: (context, index) {
              final category = categories[index];
              return GestureDetector(
                onTap: () => context.push('/genre/${category.slug}?title=${Uri.encodeComponent(category.name)}'),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 15),
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: const Color(0xFF171722),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFF232332)),
                  ),
                  child: Text(category.name, style: const TextStyle(fontSize: 13)),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  Widget _continueWatching(String Function(String, {Map<String, String>? args}) t) {
    final items = ref.watch(continueWatchingProvider).value ?? const <ContinueWatchingItem>[];
    if (items.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(title: t('continue_watching'), onMore: () => context.go('/my-list'), moreLabel: t('history')),
        SizedBox(
          height: 190,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            itemCount: items.length,
            separatorBuilder: (_, _) => const SizedBox(width: 12),
            itemBuilder: (context, index) {
              final item = items[index];
              return GestureDetector(
                onTap: () => context.push('/watch/${item.series.slug}?episode=${item.episodeNumber}'),
                child: SizedBox(
                  width: 220,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      AspectRatio(
                        aspectRatio: 16 / 9,
                        child: Stack(
                          fit: StackFit.expand,
                          children: [
                            AppImage(url: item.series.image, borderRadius: BorderRadius.circular(10)),
                            Positioned(
                              left: 8,
                              bottom: 8,
                              right: 8,
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(3),
                                child: LinearProgressIndicator(
                                  value: item.progress.clamp(0, 1).toDouble(),
                                  minHeight: 4,
                                  backgroundColor: Colors.black45,
                                ),
                              ),
                            ),
                            const Center(child: Icon(Icons.play_circle_fill_rounded, size: 34, color: Colors.white70)),
                          ],
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(item.series.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                      Text('EP ${item.episodeNumber}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF9A9AAB))),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  List<Widget> _section(HomeSection section, String Function(String, {Map<String, String>? args}) t) {
    return [
      SectionHeader(
        title: section.title,
        moreLabel: t('view_all'),
        onMore: section.categorySlug != null
            ? () => context.push('/genre/${section.categorySlug}?title=${Uri.encodeComponent(section.title)}')
            : null,
      ),
      SizedBox(
        height: 208,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 16),
          itemCount: section.items.length,
          separatorBuilder: (_, _) => const SizedBox(width: 12),
          itemBuilder: (context, index) {
            final series = section.items[index];
            return SeriesPosterCard(series: series, onTap: () => context.push('/watch/${series.slug}'));
          },
        ),
      ),
    ];
  }
}

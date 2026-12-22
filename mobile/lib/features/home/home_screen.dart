import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/auth_controller.dart';
import '../../models/home_feed.dart';
import '../../services/api_service.dart';
import '../../widgets/section_row.dart';
import '../catalog/series_detail_screen.dart';
import '../catalog/series_list_screen.dart';
import '../notifications/notifications_screen.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({super.key});

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  Future<HomeFeed>? _future;

  Future<HomeFeed> _load() => ref.read(apiServiceProvider).fetchHome();

  void _openSeries(String slug, String title) {
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => SeriesDetailScreen(slug: slug, initialTitle: title)));
  }

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authControllerProvider);
    return Scaffold(
      appBar: AppBar(
        title: const Text('ViralStories', style: TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          IconButton(
            tooltip: 'Notifications',
            icon: const Icon(Icons.notifications_none),
            onPressed: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const NotificationsScreen())),
          ),
          IconButton(
            tooltip: 'Search',
            icon: const Icon(Icons.search),
            onPressed: () async {
              final navigator = Navigator.of(context);
              final query = await showSearch<String>(context: context, delegate: _SearchDelegate());
              if (query != null && query.trim().isNotEmpty) {
                navigator.push(MaterialPageRoute(builder: (_) => SeriesListScreen(query: query.trim())));
              }
            },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async => setState(() => _future = _load()),
        child: FutureBuilder<HomeFeed>(
          future: _future ??= _load(),
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return ListView(
                children: [
                  const SizedBox(height: 140),
                  Center(child: Text(snapshot.error.toString(), style: const TextStyle(color: Colors.white60))),
                  const SizedBox(height: 12),
                  Center(child: FilledButton(onPressed: () => setState(() => _future = _load()), child: const Text('Retry'))),
                ],
              );
            }
            final feed = snapshot.data!;
            return ListView(
              padding: const EdgeInsets.only(bottom: 30),
              children: [
                if (feed.categories.isNotEmpty)
                  SizedBox(
                    height: 46,
                    child: ListView.separated(
                      padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
                      scrollDirection: Axis.horizontal,
                      itemCount: feed.categories.length,
                      separatorBuilder: (context, index) => const SizedBox(width: 8),
                      itemBuilder: (context, index) {
                        final category = feed.categories[index];
                        return ActionChip(
                          label: Text(category.name, style: const TextStyle(fontSize: 12)),
                          onPressed: () => Navigator.of(context).push(
                            MaterialPageRoute(builder: (_) => SeriesListScreen(title: category.name, category: category.slug)),
                          ),
                        );
                      },
                    ),
                  ),
                if (feed.continueWatching.isNotEmpty && auth.isAuthenticated) _continueWatching(context, feed.continueWatching),
                SeriesSectionRow(title: 'Featured', series: feed.featured, onOpen: (s) => _openSeries(s.slug, s.title)),
                SeriesSectionRow(title: 'Trending now', series: feed.trending, onOpen: (s) => _openSeries(s.slug, s.title)),
                SeriesSectionRow(title: 'Latest releases', series: feed.latest, onOpen: (s) => _openSeries(s.slug, s.title)),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _continueWatching(BuildContext context, List<ContinueWatchingItem> items) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Padding(
          padding: EdgeInsets.fromLTRB(16, 20, 16, 10),
          child: Text('Continue watching', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        ),
        SizedBox(
          height: 150,
          child: ListView.separated(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            scrollDirection: Axis.horizontal,
            itemCount: items.length,
            separatorBuilder: (context, index) => const SizedBox(width: 10),
            itemBuilder: (context, index) {
              final item = items[index];
              return SizedBox(
                width: 200,
                child: InkWell(
                  onTap: () => _openSeries(item.series.slug, item.series.title),
                  borderRadius: BorderRadius.circular(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: Stack(
                          children: [
                            CachedNetworkImage(
                              imageUrl: item.series.featuredImage ?? item.series.poster,
                              width: 200,
                              height: 108,
                              fit: BoxFit.cover,
                              errorWidget: (context, url, error) => const ColoredBox(color: Color(0xFF14141C), child: SizedBox(width: 200, height: 108)),
                            ),
                            Positioned(
                              left: 8,
                              bottom: 8,
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                decoration: BoxDecoration(color: Colors.black.withValues(alpha: 0.7), borderRadius: BorderRadius.circular(6)),
                                child: Text('EP ${item.episodeNumber}', style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700)),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 5),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(3),
                        child: LinearProgressIndicator(value: item.progress, minHeight: 3, backgroundColor: Colors.white12),
                      ),
                      const SizedBox(height: 4),
                      Text(item.series.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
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
}

class _SearchDelegate extends SearchDelegate<String> {
  @override
  List<Widget>? buildActions(BuildContext context) => [IconButton(icon: const Icon(Icons.clear), onPressed: () => query = '')];

  @override
  Widget? buildLeading(BuildContext context) => IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => close(context, ''));

  @override
  Widget buildResults(BuildContext context) => const SizedBox.shrink();

  @override
  Widget buildSuggestions(BuildContext context) => const SizedBox.shrink();
}

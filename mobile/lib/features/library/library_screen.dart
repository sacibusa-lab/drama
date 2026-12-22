import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/auth_controller.dart';
import '../../models/catalog.dart';
import '../../models/home_feed.dart';
import '../../services/api_service.dart';
import '../catalog/series_detail_screen.dart';

class LibraryScreen extends ConsumerStatefulWidget {
  const LibraryScreen({super.key});

  @override
  ConsumerState<LibraryScreen> createState() => _LibraryScreenState();
}

class _LibraryScreenState extends ConsumerState<LibraryScreen> {
  Future<_LibraryData>? _future;

  Future<_LibraryData> _load() async {
    final api = ref.read(apiServiceProvider);
    final results = await Future.wait([api.fetchMyList(), api.fetchHistory()]);
    return _LibraryData(myList: results[0] as List<Series>, history: results[1] as List<ContinueWatchingItem>);
  }

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authControllerProvider);
    if (!auth.isAuthenticated) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Text('Sign in to see your My List and watch history.', textAlign: TextAlign.center, style: TextStyle(color: Colors.white60)),
        ),
      );
    }
    _future ??= _load();
    return DefaultTabController(
      length: 2,
      child: Column(
        children: [
          const TabBar(tabs: [Tab(text: 'My List'), Tab(text: 'History')]),
          Expanded(
            child: FutureBuilder<_LibraryData>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const Center(child: CircularProgressIndicator());
                }
                if (snapshot.hasError) {
                  return Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(snapshot.error.toString(), style: const TextStyle(color: Colors.white60)),
                        const SizedBox(height: 12),
                        FilledButton(
                          onPressed: () => setState(() => _future = _load()),
                          child: const Text('Retry'),
                        ),
                      ],
                    ),
                  );
                }
                final data = snapshot.data!;
                return TabBarView(
                  children: [
                    _MyListTab(items: data.myList, onRefresh: () async => setState(() => _future = _load())),
                    _HistoryTab(items: data.history, onRefresh: () async => setState(() => _future = _load())),
                  ],
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _LibraryData {
  const _LibraryData({required this.myList, required this.history});

  final List<Series> myList;
  final List<ContinueWatchingItem> history;
}

class _MyListTab extends StatelessWidget {
  const _MyListTab({required this.items, required this.onRefresh});

  final List<Series> items;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: items.isEmpty
          ? ListView(children: const [SizedBox(height: 120), Center(child: Text('Your list is empty.', style: TextStyle(color: Colors.white60)))])
          : ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: items.length,
              separatorBuilder: (context, index) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final series = items[index];
                return ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: CachedNetworkImage(
                      imageUrl: series.poster,
                      width: 48,
                      height: 68,
                      fit: BoxFit.cover,
                      errorWidget: (context, url, error) => const ColoredBox(color: Color(0xFF14141C), child: SizedBox(width: 48, height: 68)),
                    ),
                  ),
                  title: Text(series.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text('${series.episodesCount} episodes', style: const TextStyle(fontSize: 12, color: Colors.white60)),
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => SeriesDetailScreen(slug: series.slug, initialTitle: series.title)),
                  ),
                );
              },
            ),
    );
  }
}

class _HistoryTab extends StatelessWidget {
  const _HistoryTab({required this.items, required this.onRefresh});

  final List<ContinueWatchingItem> items;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: items.isEmpty
          ? ListView(children: const [SizedBox(height: 120), Center(child: Text('No watch history yet.', style: TextStyle(color: Colors.white60)))])
          : ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: items.length,
              separatorBuilder: (context, index) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final item = items[index];
                return InkWell(
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => SeriesDetailScreen(slug: item.series.slug, initialTitle: item.series.title)),
                  ),
                  child: Row(
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: CachedNetworkImage(
                          imageUrl: item.series.poster,
                          width: 48,
                          height: 68,
                          fit: BoxFit.cover,
                          errorWidget: (context, url, error) => const ColoredBox(color: Color(0xFF14141C), child: SizedBox(width: 48, height: 68)),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(item.series.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                            const SizedBox(height: 4),
                            Text('Episode ${item.episodeNumber}', style: const TextStyle(fontSize: 12, color: Colors.white60)),
                            const SizedBox(height: 6),
                            ClipRRect(
                              borderRadius: BorderRadius.circular(4),
                              child: LinearProgressIndicator(value: item.progress, minHeight: 4, backgroundColor: Colors.white12),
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

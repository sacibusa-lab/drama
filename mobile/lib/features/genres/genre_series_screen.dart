import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class GenreSeriesScreen extends ConsumerStatefulWidget {
  const GenreSeriesScreen({super.key, required this.slug, this.title});

  final String slug;
  final String? title;

  @override
  ConsumerState<GenreSeriesScreen> createState() => _GenreSeriesScreenState();
}

class _GenreSeriesScreenState extends ConsumerState<GenreSeriesScreen> {
  final List<SeriesCard> _items = [];
  int _page = 1;
  bool _loading = true;
  bool _loadingMore = false;
  bool _hasMore = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  Future<void> _load({bool reset = false}) async {
    if (reset) {
      setState(() {
        _loading = true;
        _error = null;
        _page = 1;
        _hasMore = true;
      });
    } else {
      if (_loadingMore || !_hasMore) return;
      setState(() => _loadingMore = true);
    }
    try {
      final result = await ref.read(apiServiceProvider).fetchSeries(categorySlug: widget.slug, page: _page);
      if (!mounted) return;
      setState(() {
        if (reset) _items.clear();
        _items.addAll(result.items);
        _hasMore = result.hasMore;
        _loading = false;
        _loadingMore = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _loading = false;
        _loadingMore = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    return Scaffold(
      appBar: AppBar(title: Text(widget.title ?? widget.slug, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: _loading
          ? const LoadingView()
          : _error != null && _items.isEmpty
              ? AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: () => _load(reset: true))
              : _items.isEmpty
                  ? EmptyState(title: t('search_no_results', args: {'q': ''}), subtitle: t('try_different_keywords'))
                  : NotificationListener<ScrollNotification>(
                      onNotification: (notification) {
                        if (notification.metrics.extentAfter < 400) {
                          if (!_loadingMore && _hasMore) {
                            _page++;
                            _load();
                          }
                        }
                        return false;
                      },
                      child: RefreshIndicator(
                        onRefresh: () => _load(reset: true),
                        child: GridView.builder(
                          padding: const EdgeInsets.all(16),
                          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                            crossAxisCount: 3,
                            mainAxisSpacing: 14,
                            crossAxisSpacing: 10,
                            childAspectRatio: 0.56,
                          ),
                          itemCount: _items.length + (_loadingMore ? 3 : 0),
                          itemBuilder: (context, index) {
                            if (index >= _items.length) return const Center(child: SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2)));
                            final series = _items[index];
                            return SeriesGridCard(series: series, onTap: () => context.push('/watch/${series.slug}'));
                          },
                        ),
                      ),
                    ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../models/catalog.dart';
import '../../services/api_service.dart';
import '../../widgets/series_poster_card.dart';
import 'series_detail_screen.dart';

class SeriesListScreen extends ConsumerStatefulWidget {
  const SeriesListScreen({super.key, this.title, this.category, this.query});

  final String? title;
  final String? category;
  final String? query;

  @override
  ConsumerState<SeriesListScreen> createState() => _SeriesListScreenState();
}

class _SeriesListScreenState extends ConsumerState<SeriesListScreen> {
  final List<Series> _items = [];
  final ScrollController _scrollController = ScrollController();
  bool _loading = false;
  bool _hasMore = true;
  String? _error;
  int _page = 1;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _load(reset: true);
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels > _scrollController.position.maxScrollExtent - 400) {
      _load();
    }
  }

  Future<void> _load({bool reset = false}) async {
    if (_loading) return;
    if (!reset && !_hasMore) return;
    setState(() {
      _loading = true;
      _error = null;
      if (reset) {
        _page = 1;
        _hasMore = true;
      }
    });
    try {
      final page = reset ? 1 : _page + 1;
      final items = await ref.read(apiServiceProvider).fetchSeries(
            category: widget.category,
            search: widget.query,
            page: page,
          );
      if (!mounted) return;
      setState(() {
        if (reset) _items.clear();
        _items.addAll(items);
        _page = page;
        _hasMore = items.length >= 20;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.title ?? (widget.query != null ? 'Search: ${widget.query}' : 'Drama Shorts'))),
      body: RefreshIndicator(
        onRefresh: () => _load(reset: true),
        child: Builder(
          builder: (context) {
            if (_items.isEmpty && _loading) {
              return const Center(child: CircularProgressIndicator());
            }
            if (_items.isEmpty && _error != null) {
              return ListView(
                children: [
                  const SizedBox(height: 120),
                  Center(child: Text(_error!, style: const TextStyle(color: Colors.white60))),
                  const SizedBox(height: 12),
                  Center(child: FilledButton(onPressed: () => _load(reset: true), child: const Text('Retry'))),
                ],
              );
            }
            if (_items.isEmpty) {
              return ListView(
                children: const [
                  SizedBox(height: 140),
                  Center(child: Text('Nothing here yet.', style: TextStyle(color: Colors.white60))),
                ],
              );
            }
            return GridView.builder(
              controller: _scrollController,
              padding: const EdgeInsets.all(16),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 3,
                mainAxisSpacing: 12,
                crossAxisSpacing: 10,
                childAspectRatio: 0.52,
              ),
              itemCount: _items.length + (_hasMore ? 1 : 0),
              itemBuilder: (context, index) {
                if (index >= _items.length) {
                  return const Center(child: CircularProgressIndicator(strokeWidth: 2));
                }
                final series = _items[index];
                return SeriesPosterCard(
                  series: series,
                  width: null,
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => SeriesDetailScreen(slug: series.slug, initialTitle: series.title)),
                  ),
                );
              },
            );
          },
        ),
      ),
    );
  }
}

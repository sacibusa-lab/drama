import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/api_client.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

final trendingProvider = FutureProvider<List<SeriesCard>>((ref) => ref.watch(apiServiceProvider).searchTrending());

class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key});

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  final _controller = TextEditingController();
  Timer? _debounce;
  final List<SeriesCard> _results = [];
  List<String> _recent = [];
  bool _loading = false;
  String? _error;
  String _query = '';

  @override
  void initState() {
    super.initState();
    _loadRecent();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    super.dispose();
  }

  Future<void> _loadRecent() async {
    final prefs = await SharedPreferences.getInstance();
    if (!mounted) return;
    setState(() => _recent = prefs.getStringList('recent_searches') ?? const []);
  }

  Future<void> _saveRecent(String term) async {
    if (term.trim().isEmpty) return;
    final prefs = await SharedPreferences.getInstance();
    final list = [..._recent.where((item) => item.toLowerCase() != term.toLowerCase())];
    list.insert(0, term);
    await prefs.setStringList('recent_searches', list.take(8).toList());
    if (mounted) setState(() => _recent = list.take(8).toList());
  }

  void _onChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () => _search(value));
  }

  Future<void> _search(String term) async {
    final query = term.trim();
    setState(() {
      _query = query;
      _error = null;
    });
    if (query.isEmpty) {
      setState(() {
        _results.clear();
        _loading = false;
      });
      return;
    }
    setState(() => _loading = true);
    try {
      final page = await ref.read(apiServiceProvider).search(query);
      if (!mounted) return;
      setState(() {
        _results
          ..clear()
          ..addAll(page.items);
        _loading = false;
      });
      if (page.items.isNotEmpty) {
        // record the term in the background (needs an authenticated user)
        if (ref.read(sessionProvider).isAuthenticated) {
          ref.read(apiServiceProvider).trackSearch(term: query).catchError((_) {});
        }
      }
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _loading = false;
      });
    }
  }

  void _openSeries(SeriesCard series) {
    _saveRecent(_query);
    if (ref.read(sessionProvider).isAuthenticated) {
      ref.read(apiServiceProvider).trackSearch(seriesId: series.id).catchError((_) {});
    }
    context.push('/watch/${series.slug}');
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    return Scaffold(
      appBar: AppBar(
        titleSpacing: 0,
        title: TextField(
          controller: _controller,
          autofocus: true,
          textInputAction: TextInputAction.search,
          onChanged: _onChanged,
          onSubmitted: _search,
          decoration: InputDecoration(
            hintText: t('app_search'),
            prefixIcon: const Icon(Icons.search_rounded),
            suffixIcon: _controller.text.isEmpty
                ? null
                : IconButton(
                    icon: const Icon(Icons.close_rounded),
                    onPressed: () {
                      _controller.clear();
                      _search('');
                    },
                  ),
            border: InputBorder.none,
            enabledBorder: InputBorder.none,
            focusedBorder: InputBorder.none,
            filled: false,
          ),
        ),
      ),
      body: _query.isEmpty ? _idle(t) : _resultsView(t),
    );
  }

  Widget _idle(String Function(String, {Map<String, String>? args}) t) {
    final trending = ref.watch(trendingProvider);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (_recent.isNotEmpty) ...[
          Row(
            children: [
              Expanded(child: Text(t('search_recent'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700))),
              TextButton(
                onPressed: () async {
                  final prefs = await SharedPreferences.getInstance();
                  await prefs.remove('recent_searches');
                  if (mounted) setState(() => _recent = const []);
                },
                child: Text(t('search_clear_recent')),
              ),
            ],
          ),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final term in _recent)
                ActionChip(
                  label: Text(term),
                  onPressed: () {
                    _controller.text = term;
                    _search(term);
                  },
                ),
            ],
          ),
          const SizedBox(height: 18),
        ],
        Row(
          children: [
            Image.asset('assets/images/app_hot_search.png', width: 18, height: 18, errorBuilder: (_, _, _) => const Icon(Icons.local_fire_department_rounded, size: 18, color: Color(0xFFF97316))),
            const SizedBox(width: 6),
            Text(t('home_trending'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
          ],
        ),
        const SizedBox(height: 10),
        trending.when(
          loading: () => const Padding(padding: EdgeInsets.all(24), child: LoadingView()),
          error: (error, _) => Text('$error', style: const TextStyle(color: Color(0xFF9A9AAB))),
          data: (items) => Column(
            children: [
              for (final series in items)
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: AppImage(url: series.cover, width: 54, height: 72, borderRadius: BorderRadius.circular(8)),
                  title: Text(series.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600)),
                  subtitle: Text(
                    series.genre.isNotEmpty ? series.genre : series.genres.take(2).join(' · '),
                    style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB)),
                  ),
                  trailing: series.searchCount > 0
                      ? Text('${series.searchCount}', style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 12))
                      : null,
                  onTap: () => context.push('/watch/${series.slug}'),
                ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _resultsView(String Function(String, {Map<String, String>? args}) t) {
    if (_loading) return const LoadingView();
    if (_error != null) return AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: () => _search(_query));
    if (_results.isEmpty) {
      return EmptyState(
        icon: Icons.search_off_rounded,
        title: t('search_no_results', args: {'q': _query}),
        subtitle: t('search_no_results_hint'),
      );
    }
    return GridView.builder(
      padding: const EdgeInsets.all(16),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 3, mainAxisSpacing: 14, crossAxisSpacing: 10, childAspectRatio: 0.56),
      itemCount: _results.length,
      itemBuilder: (context, index) {
        final series = _results[index];
        return SeriesGridCard(series: series, onTap: () => _openSeries(series));
      },
    );
  }
}

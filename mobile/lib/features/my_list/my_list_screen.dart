import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class MyListScreen extends ConsumerStatefulWidget {
  const MyListScreen({super.key});

  @override
  ConsumerState<MyListScreen> createState() => _MyListScreenState();
}

class _MyListScreenState extends ConsumerState<MyListScreen> {
  final List<SeriesCard> _items = [];
  int _page = 1;
  bool _loading = false;
  bool _loadingMore = false;
  bool _hasMore = true;
  String? _error;
  bool _loaded = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (!_loaded) {
      _loaded = true;
      _load(reset: true);
    }
  }

  Future<void> _load({bool reset = false}) async {
    final session = ref.read(sessionProvider);
    if (!session.isAuthenticated) return;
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
      final result = await ref.read(apiServiceProvider).fetchMyList(page: _page);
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
    final session = ref.watch(sessionProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(t('my_list'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
        actions: [
          if (session.isAuthenticated)
            IconButton(
              icon: const Icon(Icons.history_rounded),
              tooltip: t('watch_history'),
              onPressed: () => context.push('/wallet/unlocked'),
            ),
        ],
      ),
      body: !session.isAuthenticated
          ? _signInPrompt(t)
          : _loading
              ? const LoadingView()
              : _error != null && _items.isEmpty
                  ? AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: () => _load(reset: true))
                  : _items.isEmpty
                      ? EmptyState(
                          icon: Icons.bookmark_border_rounded,
                          title: t('my_list_empty'),
                          subtitle: t('my_list_empty_desc'),
                        )
                      : NotificationListener<ScrollNotification>(
                          onNotification: (notification) {
                            if (notification.metrics.extentAfter < 400 && !_loadingMore && _hasMore) {
                              _page++;
                              _load();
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
                                if (index >= _items.length) {
                                  return const Center(child: SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2)));
                                }
                                final series = _items[index];
                                return SeriesGridCard(series: series, onTap: () => context.push('/watch/${series.slug}'));
                              },
                            ),
                          ),
                        ),
    );
  }

  Widget _signInPrompt(String Function(String, {Map<String, String>? args}) t) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.bookmark_border_rounded, size: 48, color: Color(0xFF3E3E50)),
            const SizedBox(height: 14),
            Text(t('Sign In Required'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Text(t('my_list_guest_desc'), textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF9A9AAB), height: 1.4)),
            const SizedBox(height: 20),
            SizedBox(width: 220, child: FilledButton(onPressed: () => context.push('/login'), child: Text(t('sign_in')))),
          ],
        ),
      ),
    );
  }
}

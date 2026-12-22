import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';
import '../home/home_screen.dart' show unreadInboxProvider;

class InboxScreen extends ConsumerStatefulWidget {
  const InboxScreen({super.key});

  @override
  ConsumerState<InboxScreen> createState() => _InboxScreenState();
}

class _InboxScreenState extends ConsumerState<InboxScreen> {
  final List<InboxItem> _items = [];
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
      final page = await ref.read(apiServiceProvider).fetchInbox(page: _page);
      if (!mounted) return;
      setState(() {
        if (reset) _items.clear();
        _items.addAll(page.items);
        _hasMore = page.hasMore;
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

  Future<void> _markAll() async {
    try {
      await ref.read(apiServiceProvider).markAllInboxRead();
      ref.invalidate(unreadInboxProvider);
      await _load(reset: true);
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    }
  }

  Future<void> _open(InboxItem item) async {
    if (!item.isRead) {
      await ref.read(apiServiceProvider).markInboxRead(item.id).catchError((_) {});
      ref.invalidate(unreadInboxProvider);
    }
    if (!mounted) return;
    setState(() {
      final index = _items.indexWhere((element) => element.id == item.id);
      if (index >= 0) {
        _items[index] = InboxItem(
          id: item.id,
          title: item.title,
          body: item.body,
          imageUrl: item.imageUrl,
          actionUrl: item.actionUrl,
          readAt: DateTime.now().toIso8601String(),
          createdAt: item.createdAt,
        );
      }
    });
    final action = item.actionUrl;
    if (action.startsWith('/')) {
      final routes = {
        '/devices': '/profile/devices',
        '/wallet': '/wallet',
        '/rewards': '/rewards',
        '/invite': '/invite',
        '/my-list': '/my-list',
        '/profile': '/profile',
      };
      final target = routes[action];
      if (target != null) context.push(target);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final unread = ref.watch(unreadInboxProvider).value ?? 0;
    return Scaffold(
      appBar: AppBar(
        title: Text(t('inbox'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
        actions: [
          if (unread > 0)
            TextButton(onPressed: _markAll, child: Text(t('mark_all_read'), style: const TextStyle(fontSize: 12.5))),
        ],
      ),
      body: _loading
          ? const LoadingView()
          : _error != null && _items.isEmpty
              ? AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: () => _load(reset: true))
              : _items.isEmpty
                  ? EmptyState(icon: Icons.mail_outline_rounded, title: t('inbox_empty'), subtitle: t('inbox_empty_desc'))
                  : RefreshIndicator(
                      onRefresh: () => _load(reset: true),
                      child: ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: _items.length + (_loadingMore ? 1 : 0),
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          if (index >= _items.length) {
                            return const Padding(padding: EdgeInsets.all(10), child: Center(child: SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))));
                          }
                          final item = _items[index];
                          return InkWell(
                            borderRadius: BorderRadius.circular(14),
                            onTap: () => _open(item),
                            onLongPress: () async {
                              await ref.read(apiServiceProvider).deleteInbox(item.id).catchError((_) {});
                              ref.invalidate(unreadInboxProvider);
                              _load(reset: true);
                            },
                            child: Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(14)),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Container(
                                    width: 8,
                                    height: 8,
                                    margin: const EdgeInsets.only(top: 6, right: 10),
                                    decoration: BoxDecoration(color: item.isRead ? Colors.transparent : Theme.of(context).colorScheme.primary, shape: BoxShape.circle),
                                  ),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(item.title, style: TextStyle(fontWeight: item.isRead ? FontWeight.w500 : FontWeight.w700, fontSize: 14)),
                                        const SizedBox(height: 4),
                                        Text(item.body, maxLines: 3, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: Color(0xFF9A9AAB), height: 1.4)),
                                        const SizedBox(height: 6),
                                        Text(formatRelative(item.createdAt), style: const TextStyle(fontSize: 11, color: Color(0xFF6E6E80))),
                                      ],
                                    ),
                                  ),
                                  if (item.imageUrl.isNotEmpty) ...[
                                    const SizedBox(width: 10),
                                    AppImage(url: item.imageUrl, width: 56, height: 56, borderRadius: BorderRadius.circular(10)),
                                  ],
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
    );
  }
}

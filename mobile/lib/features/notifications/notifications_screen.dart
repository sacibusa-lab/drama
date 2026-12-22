import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../models/rewards.dart';
import '../../services/api_service.dart';

class NotificationsScreen extends ConsumerStatefulWidget {
  const NotificationsScreen({super.key});

  @override
  ConsumerState<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends ConsumerState<NotificationsScreen> {
  List<AppNotificationItem> _items = const [];
  int _unread = 0;
  String? _error;
  bool _loading = true;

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
      final result = await ref.read(apiServiceProvider).fetchNotifications();
      if (!mounted) return;
      setState(() {
        _items = result.items;
        _unread = result.unreadCount;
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

  Future<void> _open(AppNotificationItem item) async {
    if (!item.isRead) {
      try {
        await ref.read(apiServiceProvider).markNotificationRead(item.id);
        if (!mounted) return;
        setState(() {
          _items = _items.map((n) => n.id == item.id ? n.copyWith(isRead: true) : n).toList();
          _unread = (_unread - 1).clamp(0, 1 << 30);
        });
      } catch (error) {
        if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(error.toString())));
        return;
      }
    }
    final url = item.actionUrl;
    if (url != null && url.isNotEmpty) {
      await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
    } else if (item.body != null) {
      if (!mounted) return;
      showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(item.title ?? 'Notification'),
          content: Text(item.body ?? ''),
          actions: [TextButton(onPressed: () => Navigator.of(context).pop(), child: const Text('Close'))],
        ),
      );
    }
  }

  Future<void> _markAllRead() async {
    try {
      await ref.read(apiServiceProvider).markAllNotificationsRead();
      if (!mounted) return;
      setState(() {
        _items = _items.map((n) => n.copyWith(isRead: true)).toList();
        _unread = 0;
      });
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(error.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Notifications'),
        actions: [
          if (_unread > 0)
            TextButton(onPressed: _markAllRead, child: const Text('Mark all read')),
        ],
      ),
      body: Builder(
        builder: (context) {
          if (_loading) return const Center(child: CircularProgressIndicator());
          if (_error != null) {
            return Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(_error!, style: const TextStyle(color: Colors.white60)),
                  const SizedBox(height: 12),
                  FilledButton(onPressed: _load, child: const Text('Retry')),
                ],
              ),
            );
          }
          if (_items.isEmpty) {
            return const Center(child: Text('You have no notifications yet.', style: TextStyle(color: Colors.white60)));
          }
          return RefreshIndicator(
            onRefresh: _load,
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: _items.length,
              separatorBuilder: (context, index) => const SizedBox(height: 8),
              itemBuilder: (context, index) {
                final item = _items[index];
                return Card(
                  margin: EdgeInsets.zero,
                  child: ListTile(
                    leading: Icon(
                      item.isRead ? Icons.notifications_none : Icons.notifications_active,
                      color: item.isRead ? Colors.white38 : Theme.of(context).colorScheme.primary,
                    ),
                    title: Text(item.title ?? 'Notification', style: TextStyle(fontWeight: item.isRead ? FontWeight.w500 : FontWeight.w800)),
                    subtitle: Text(item.body ?? '', style: const TextStyle(fontSize: 12, color: Colors.white60)),
                    trailing: item.isRead ? null : Container(width: 8, height: 8, decoration: BoxDecoration(color: Theme.of(context).colorScheme.primary, shape: BoxShape.circle)),
                    onTap: () => _open(item),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}

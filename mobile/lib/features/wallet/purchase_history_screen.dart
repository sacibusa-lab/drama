import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class PurchaseHistoryScreen extends ConsumerStatefulWidget {
  const PurchaseHistoryScreen({super.key, required this.showUnlocked});

  final bool showUnlocked;

  @override
  ConsumerState<PurchaseHistoryScreen> createState() => _PurchaseHistoryScreenState();
}

class _PurchaseHistoryScreenState extends ConsumerState<PurchaseHistoryScreen> {
  final List<dynamic> _items = [];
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
      if (widget.showUnlocked) {
        final page = await ref.read(apiServiceProvider).fetchUnlockedEpisodes(page: _page);
        setState(() {
          if (reset) _items.clear();
          _items.addAll(page.items);
          _hasMore = page.hasMore;
        });
      } else {
        final page = await ref.read(apiServiceProvider).fetchPaymentOrders(page: _page);
        setState(() {
          if (reset) _items.clear();
          _items.addAll(page.items);
          _hasMore = page.hasMore;
        });
      }
      if (mounted) {
        setState(() {
          _loading = false;
          _loadingMore = false;
        });
      }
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
      appBar: AppBar(title: Text(widget.showUnlocked ? t('unlocked_episodes') : t('purchase_history'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: _loading
          ? const LoadingView()
          : _error != null && _items.isEmpty
              ? AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: () => _load(reset: true))
              : _items.isEmpty
                  ? EmptyState(
                      icon: widget.showUnlocked ? Icons.lock_open_rounded : Icons.receipt_long_rounded,
                      title: widget.showUnlocked ? t('no_unlocked_episodes') : t('no_purchases'),
                      subtitle: widget.showUnlocked ? t('ph_unlocked_empty_desc') : t('ph_empty_desc'),
                    )
                  : NotificationListener<ScrollNotification>(
                      onNotification: (notification) {
                        if (notification.metrics.extentAfter < 300 && !_loadingMore && _hasMore) {
                          _page++;
                          _load();
                        }
                        return false;
                      },
                      child: RefreshIndicator(
                        onRefresh: () => _load(reset: true),
                        child: ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _items.length + (_loadingMore ? 1 : 0),
                          separatorBuilder: (_, _) => const SizedBox(height: 10),
                          itemBuilder: (context, index) {
                            if (index >= _items.length) {
                              return const Padding(padding: EdgeInsets.all(12), child: Center(child: SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))));
                            }
                            return widget.showUnlocked ? _unlockedTile(_items[index] as UnlockedEpisode, t) : _orderTile(_items[index] as PaymentOrder, t);
                          },
                        ),
                      ),
                    ),
    );
  }

  Widget _orderTile(PaymentOrder order, String Function(String, {Map<String, String>? args}) t) {
    final statusColor = order.isPaid
        ? const Color(0xFF4ADE80)
        : order.status == 'pending'
            ? const Color(0xFFFBBF24)
            : const Color(0xFFF87171);
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(14)),
      child: Row(
        children: [
          Image.asset(order.provider == 'stripe' ? 'assets/images/payments/stripe.png' : 'assets/images/payments/flutterwave.png', width: 32, height: 32, errorBuilder: (_, _, _) => const Icon(Icons.payment_rounded)),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('${order.packageName} · ${order.itemType == 'coins' ? t('ph_type_coins') : 'VIP'}', style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5)),
                const SizedBox(height: 3),
                Text('${formatMoney(order.amount, order.currency)} · ${formatRelative(order.createdAt)}', style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
                Text(order.paymentOrderId, style: const TextStyle(fontSize: 10.5, color: Color(0xFF6E6E80))),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(t('ph_status_${order.status}'), style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: statusColor)),
              if (order.coins > 0) Text('+${order.coins}', style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
            ],
          ),
        ],
      ),
    );
  }

  Widget _unlockedTile(UnlockedEpisode item, String Function(String, {Map<String, String>? args}) t) {
    return InkWell(
      onTap: () => context.push('/watch/${item.seriesSlug}?episode=${item.episodeNumber}'),
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(14)),
        child: Row(
          children: [
            AppImage(url: item.posterUrl, width: 48, height: 64, borderRadius: BorderRadius.circular(8)),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(item.seriesTitle, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5)),
                  const SizedBox(height: 3),
                  Text('EP ${item.episodeNumber}', style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
                  Text(
                    item.unlockMethod == 'ad' ? t('ph_method_ad') : (item.unlockMethod == 'vip' ? 'VIP' : t('coin_reason_episode_unlock')),
                    style: const TextStyle(fontSize: 11.5, color: Color(0xFF9A9AAB)),
                  ),
                ],
              ),
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                if (item.coinsSpent > 0) Text('-${item.coinsSpent}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFFF87171))),
                Text(formatRelative(item.createdAt), style: const TextStyle(fontSize: 11, color: Color(0xFF6E6E80))),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/auth_controller.dart';
import '../../core/billing.dart';
import '../../models/wallet.dart';
import '../../services/api_service.dart';

class WalletScreen extends ConsumerStatefulWidget {
  const WalletScreen({super.key});

  @override
  ConsumerState<WalletScreen> createState() => _WalletScreenState();
}

class _PendingPurchase {
  const _PendingPurchase({required this.transactionId, required this.gateway, required this.productId});

  final String transactionId;
  final String gateway;
  final String productId;
}

class _WalletScreenState extends ConsumerState<WalletScreen> {
  WalletSummary? _wallet;
  List<CoinPackageItem> _coinPackages = const [];
  List<MembershipPackageItem> _membershipPackages = const [];
  String? _error;
  bool _loading = true;
  bool _busy = false;
  _PendingPurchase? _pending;
  StreamSubscription<StorePurchaseEvent>? _purchaseSub;

  String get _storeGateway => defaultTargetPlatform == TargetPlatform.iOS ? 'app_store' : 'google_play';

  @override
  void initState() {
    super.initState();
    _load();
    _purchaseSub = ref.read(billingServiceProvider).purchases.listen(_onPurchaseEvent);
  }

  @override
  void dispose() {
    _purchaseSub?.cancel();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      final results = await Future.wait([api.fetchWallet(), api.fetchCoinPackages(), api.fetchMembershipPackages()]);
      if (!mounted) return;
      setState(() {
        _wallet = results[0] as WalletSummary;
        _coinPackages = (results[1] as List).cast<CoinPackageItem>();
        _membershipPackages = (results[2] as List).cast<MembershipPackageItem>();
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

  Future<void> _buy({required String itemType, required int itemId}) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      final api = ref.read(apiServiceProvider);
      final session = await api.createCheckout(itemType: itemType, itemId: itemId, gateway: _storeGateway);
      if (!mounted) return;
      if (!session.isStorePurchase) {
        if (session.paymentUrl != null) {
          await launchUrl(Uri.parse(session.paymentUrl!), mode: LaunchMode.externalApplication);
        }
        return;
      }
      final billing = ref.read(billingServiceProvider);
      final products = await billing.loadProducts({session.productId!});
      final product = products[session.productId];
      if (product == null) {
        _snack('This product is not available in the store yet.');
        return;
      }
      _pending = _PendingPurchase(transactionId: session.transactionId, gateway: session.gateway, productId: session.productId!);
      await billing.buy(product, consumable: itemType == 'coins');
    } catch (error) {
      _snack(error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _onPurchaseEvent(StorePurchaseEvent event) async {
    final pending = _pending;
    if (event.pending || pending == null || event.productId != pending.productId) return;
    if (!event.purchased) {
      if (event.error != null) _snack(event.error!);
      return;
    }
    try {
      await ref.read(apiServiceProvider).verifyStorePurchase(
            gateway: pending.gateway,
            transactionId: pending.transactionId,
            serverData: event.serverData ?? '',
            purchaseId: event.purchaseId,
          );
      if (event.purchaseId != null) {
        await ref.read(billingServiceProvider).complete(event.purchaseId!);
      }
      _pending = null;
      _snack('Payment complete — your coins are on the way!');
      await ref.read(authControllerProvider.notifier).refreshUser();
      await _load();
    } catch (error) {
      _snack(error.toString());
    }
  }

  void _snack(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Wallet')),
      body: Builder(
        builder: (context) {
          if (_loading) return const Center(child: CircularProgressIndicator());
          if (_error != null || _wallet == null) {
            return Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(_error ?? 'Could not load your wallet.', style: const TextStyle(color: Colors.white60)),
                  const SizedBox(height: 12),
                  FilledButton(onPressed: _load, child: const Text('Retry')),
                ],
              ),
            );
          }
          final wallet = _wallet!;
          return RefreshIndicator(
            onRefresh: _load,
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('Coins balance', style: TextStyle(fontSize: 12, color: Colors.white60)),
                              const SizedBox(height: 4),
                              Text('${wallet.user.coins}', style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800)),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                          decoration: BoxDecoration(
                            color: wallet.user.vip ? const Color(0xFFF59E0B).withValues(alpha: 0.18) : Colors.white10,
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            wallet.user.vip ? 'VIP' : 'Standard',
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w800,
                              color: wallet.user.vip ? const Color(0xFFFBBF24) : Colors.white60,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 20),
                Text('Coin packages', style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                const SizedBox(height: 8),
                if (_coinPackages.isEmpty)
                  const Padding(padding: EdgeInsets.symmetric(vertical: 8), child: Text('No coin packages available.', style: TextStyle(color: Colors.white60)))
                else
                  ..._coinPackages.map((package) => _PackageTile(
                        title: package.name,
                        subtitle: package.bonusCoins > 0 ? '+${package.bonusCoins} bonus coins' : '${package.coins} coins',
                        trailing: '${package.priceCurrency} ${package.priceAmount.toStringAsFixed(2)}',
                        onBuy: _busy ? null : () => _buy(itemType: 'coins', itemId: package.id),
                      )),
                const SizedBox(height: 20),
                Text('VIP memberships', style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                const SizedBox(height: 8),
                if (_membershipPackages.isEmpty)
                  const Padding(padding: EdgeInsets.symmetric(vertical: 8), child: Text('No membership plans available.', style: TextStyle(color: Colors.white60)))
                else
                  ..._membershipPackages.map((package) => _PackageTile(
                        title: package.name,
                        subtitle: '${package.days} days${package.hasPromo ? ' · promo price' : ''}',
                        trailing: '${package.currency} ${package.effectiveAmount.toStringAsFixed(2)}',
                        onBuy: _busy ? null : () => _buy(itemType: 'membership', itemId: package.id),
                      )),
                const SizedBox(height: 20),
                Text('Recent transactions', style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                const SizedBox(height: 8),
                if (wallet.transactions.isEmpty)
                  const Padding(padding: EdgeInsets.symmetric(vertical: 8), child: Text('No transactions yet.', style: TextStyle(color: Colors.white60)))
                else
                  ...wallet.transactions.map((transaction) => ListTile(
                        contentPadding: EdgeInsets.zero,
                        leading: Icon(
                          transaction.type == 'membership' ? Icons.workspace_premium_outlined : Icons.monetization_on_outlined,
                          color: transaction.status == 'paid' ? const Color(0xFF34D399) : Colors.white38,
                        ),
                        title: Text(transaction.packageName.isEmpty ? transaction.type : transaction.packageName),
                        subtitle: Text(
                          '${transaction.gateway.replaceAll('_', ' ')} · ${transaction.status}',
                          style: const TextStyle(fontSize: 11.5, color: Colors.white54),
                        ),
                        trailing: Text('${transaction.currency} ${transaction.amount.toStringAsFixed(2)}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                      )),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _PackageTile extends StatelessWidget {
  const _PackageTile({required this.title, required this.subtitle, required this.trailing, this.onBuy});

  final String title;
  final String subtitle;
  final String trailing;
  final VoidCallback? onBuy;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 2),
                  Text(subtitle, style: const TextStyle(fontSize: 11.5, color: Colors.white54)),
                ],
              ),
            ),
            Text(trailing, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
            const SizedBox(width: 10),
            FilledButton(
              onPressed: onBuy,
              style: FilledButton.styleFrom(minimumSize: const Size(64, 36), padding: const EdgeInsets.symmetric(horizontal: 12)),
              child: const Text('Buy'),
            ),
          ],
        ),
      ),
    );
  }
}

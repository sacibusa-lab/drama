import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/billing.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

final coinPackagesProvider = FutureProvider<List<CoinPackage>>((ref) => ref.watch(apiServiceProvider).fetchCoinPackages());
final membershipPackagesProvider = FutureProvider<List<MembershipPackage>>((ref) => ref.watch(apiServiceProvider).fetchMembershipPackages());
final paymentProvidersProvider = FutureProvider<Map<String, bool>>((ref) => ref.watch(apiServiceProvider).fetchPaymentProviders());

class WalletScreen extends ConsumerStatefulWidget {
  const WalletScreen({super.key, this.initialTab = 0});

  final int initialTab;

  @override
  ConsumerState<WalletScreen> createState() => _WalletScreenState();
}

class _WalletScreenState extends ConsumerState<WalletScreen> {
  late int _tab = widget.initialTab;
  bool _busy = false;

  static const _providerAssets = {
    'stripe': 'assets/images/payments/stripe.png',
    'paypal': 'assets/images/payments/paypal.png',
    'flutterwave': 'assets/images/payments/flutterwave.png',
    'razorpay': 'assets/images/payments/razorpay.png',
    'google_play': 'assets/images/payments/google_play.png',
    'paystack': 'assets/images/payments/stripe.png',
    'app_store': 'assets/images/payments/google_play.png',
  };

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final session = ref.watch(sessionProvider);
    final user = session.user;

    return Scaffold(
      appBar: AppBar(
        title: Text(t('wallet'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
        actions: [
          IconButton(icon: const Icon(Icons.receipt_long_rounded), tooltip: t('purchase_history'), onPressed: () => context.push('/wallet/history')),
        ],
      ),
      body: !session.isAuthenticated
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(28),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(t('Sign In Required'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
                    const SizedBox(height: 16),
                    SizedBox(width: 220, child: FilledButton(onPressed: () => context.push('/login'), child: Text(t('sign_in')))),
                  ],
                ),
              ),
            )
          : Column(
              children: [
                _balanceCard(user, t),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 4),
                  child: PillTabs(labels: [t('coins'), t('vip')], index: _tab, onChanged: (index) => setState(() => _tab = index)),
                ),
                Expanded(child: _tab == 0 ? _coinsTab(t) : _vipTab(t)),
              ],
            ),
    );
  }

  Widget _balanceCard(AppUser? user, String Function(String, {Map<String, String>? args}) t) {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 8, 16, 0),
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(18),
        gradient: const LinearGradient(colors: [Color(0xFF2A1220), Color(0xFF1A1420)]),
        border: Border.all(color: const Color(0xFF33192B)),
      ),
      child: Row(
        children: [
          Image.asset('assets/images/ic_stone.png', width: 42, height: 42),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(t('my_coins_balance'), style: const TextStyle(fontSize: 11.5, letterSpacing: 0.6, color: Color(0xFFB6B6C6))),
                const SizedBox(height: 3),
                Text(formatCoins(user?.coinsBalance ?? 0), style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w700)),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              if (user?.isVip == true)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(borderRadius: BorderRadius.circular(12), color: const Color(0xFF3B2610)),
                  child: const Text('VIP', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Color(0xFFF7B955))),
                ),
              const SizedBox(height: 8),
              InkWell(
                onTap: () => context.push('/wallet/unlocked'),
                child: Text(t('unlocked_episodes'), style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB), decoration: TextDecoration.underline)),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _coinsTab(String Function(String, {Map<String, String>? args}) t) {
    final packages = ref.watch(coinPackagesProvider);
    final settings = ref.watch(settingsProvider).value;
    if (settings != null && !settings.coinSystemEnabled) {
      return EmptyState(icon: Icons.toll_rounded, title: t('Coin packs are currently disabled. Get VIP to watch every episode — instantly, without ads or unlocking.'));
    }
    return packages.when(
      loading: () => const LoadingView(),
      error: (error, _) => AppErrorView(message: '$error', retryLabel: t('retry'), onRetry: () => ref.invalidate(coinPackagesProvider)),
      data: (items) => GridView.builder(
        padding: const EdgeInsets.all(16),
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, mainAxisSpacing: 12, crossAxisSpacing: 12, childAspectRatio: 1.05),
        itemCount: items.length,
        itemBuilder: (context, index) {
          final package = items[index];
          return _packageCard(
            title: '${package.coins}',
            subtitle: t('coins'),
            price: formatMoney(package.priceAmount, package.priceCurrency),
            badge: package.bonusActive && package.bonusCoins > 0 ? t('coins_bonus_extra', args: {'coins': '${package.bonusCoins}'}) : null,
            onTap: () => _startCheckout(package.code, true, t),
          );
        },
      ),
    );
  }

  Widget _vipTab(String Function(String, {Map<String, String>? args}) t) {
    final packages = ref.watch(membershipPackagesProvider);
    final user = ref.watch(sessionProvider).user;
    return packages.when(
      loading: () => const LoadingView(),
      error: (error, _) => AppErrorView(message: '$error', retryLabel: t('retry'), onRetry: () => ref.invalidate(membershipPackagesProvider)),
      data: (items) => ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(borderRadius: BorderRadius.circular(16), color: const Color(0xFF1D1710), border: Border.all(color: const Color(0xFF3B2A14))),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.workspace_premium_rounded, color: Color(0xFFF7B955)),
                    const SizedBox(width: 8),
                    Text(t('vip_membership_benefits'), style: const TextStyle(fontWeight: FontWeight.w700)),
                  ],
                ),
                const SizedBox(height: 10),
                _benefit(t('vip_benefit_full_access')),
                _benefit(t('vip_benefit_no_ads')),
                _benefit(t('vip_benefit_ultra_hd')),
                if (user?.isVip == true) ...[
                  const SizedBox(height: 10),
                  Text(t('vip_expires_on', args: {'date': formatDate(user!.membershipExpiresAt)}), style: const TextStyle(color: Color(0xFFF7B955), fontSize: 12.5)),
                ],
              ],
            ),
          ),
          const SizedBox(height: 14),
          for (final package in items)
            Container(
              margin: const EdgeInsets.only(bottom: 12),
              child: InkWell(
                borderRadius: BorderRadius.circular(16),
                onTap: () => _startCheckout(package.code, false, t),
                child: Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFF232332))),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Text(package.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
                                if (package.promoActive && package.discountPercent > 0) ...[
                                  const SizedBox(width: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                    decoration: BoxDecoration(color: const Color(0xFFE11D48), borderRadius: BorderRadius.circular(8)),
                                    child: Text(t('vip_save_percent', args: {'percent': '${package.discountPercent}'}), style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700)),
                                  ),
                                ],
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text(
                              t('vip_price_per_week', args: {'price': formatMoney(package.perWeek, package.priceCurrency)}),
                              style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB)),
                            ),
                          ],
                        ),
                      ),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          if (package.promoActive) Text(formatMoney(package.priceAmount, package.priceCurrency), style: const TextStyle(fontSize: 12, color: Color(0xFF7A7A8C), decoration: TextDecoration.lineThrough)),
                          Text(formatMoney(package.currentPriceAmount, package.priceCurrency), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _benefit(String label) => Padding(
        padding: const EdgeInsets.only(bottom: 6),
        child: Row(
          children: [
            const Icon(Icons.check_circle_rounded, size: 16, color: Color(0xFF22C55E)),
            const SizedBox(width: 8),
            Expanded(child: Text(label, style: const TextStyle(fontSize: 13, color: Color(0xFFC9C9D6)))),
          ],
        ),
      );

  Widget _packageCard({
    required String title,
    required String subtitle,
    required String price,
    String? badge,
    required VoidCallback onTap,
  }) {
    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: _busy ? null : onTap,
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFF232332))),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            if (badge != null)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                margin: const EdgeInsets.only(bottom: 8),
                decoration: BoxDecoration(color: const Color(0xFF2B1530), borderRadius: BorderRadius.circular(8)),
                child: Text(badge, style: const TextStyle(fontSize: 10.5, color: Color(0xFFF0ABFC), fontWeight: FontWeight.w700)),
              ),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Image.asset('assets/images/ic_stone.png', width: 22, height: 22),
                const SizedBox(width: 6),
                Text(title, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
              ],
            ),
            Text(subtitle, style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 7),
              decoration: BoxDecoration(
                gradient: const LinearGradient(colors: [Color(0xFFE11D48), Color(0xFFF97316)]),
                borderRadius: BorderRadius.circular(18),
              ),
              child: Text(price, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _startCheckout(String packageCode, bool isCoins, String Function(String, {Map<String, String>? args}) t) async {
    if (_busy) return;
    final providers = ref.read(paymentProvidersProvider).value ?? const <String, bool>{};
    final enabled = providers.entries.where((entry) => entry.value && _providerAssets.containsKey(entry.key)).toList();
    if (enabled.isEmpty) {
      AppSnack.show(context, t('no_payment_methods'));
      return;
    }
    final provider = await showModalBottomSheet<String>(
      context: context,
      showDragHandle: true,
      builder: (context) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 26),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(t('select_payment_method'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
            const SizedBox(height: 14),
            for (final entry in enabled)
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: Image.asset(_providerAssets[entry.key]!, width: 34, height: 34, errorBuilder: (_, _, _) => const Icon(Icons.payment_rounded)),
                title: Text(entry.key.replaceAll('_', ' ').toUpperCase(), style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                trailing: const Icon(Icons.chevron_right_rounded, color: Color(0xFF5A5A6E)),
                onTap: () => Navigator.pop(context, entry.key),
              ),
          ],
        ),
      ),
    );
    if (provider == null) return;
    await _checkout(packageCode, provider, isCoins, t);
  }

  Future<void> _checkout(String packageCode, String provider, bool isCoins, String Function(String, {Map<String, String>? args}) t) async {
    setState(() => _busy = true);
    final api = ref.read(apiServiceProvider);
    try {
      final checkout = await api.checkout(packageCode: packageCode, provider: provider);
      final orderId = (checkout['payment_order_id'] ?? '').toString();
      if (provider == 'google_play' || provider == 'app_store') {
        await _storePurchase(checkout, packageCode, provider, isCoins, t);
      } else {
        final url = (checkout['redirect_url'] ?? '').toString();
        if (url.isEmpty) throw ApiException(t('payment_failed'));
        if (!mounted) return;
        await context.push('/payment-webview?url=${Uri.encodeComponent(url)}');
        var paid = false;
        for (var attempt = 0; attempt < 6 && !paid; attempt++) {
          final order = await api.fetchOrder(orderId);
          final status = (order['status'] ?? '').toString();
          if (status == 'paid' || status == 'completed') paid = true;
          if (!paid) await Future<void>.delayed(const Duration(seconds: 2));
        }
        if (!paid) throw ApiException(t('payment_failed'));
      }
      await ref.read(sessionProvider.notifier).refreshUser();
      ref.invalidate(coinPackagesProvider);
      if (!mounted) return;
      AppSnack.show(context, t('payment_success'));
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _storePurchase(Map<String, dynamic> checkout, String packageCode, String provider, bool isCoins, String Function(String, {Map<String, String>? args}) t) async {
    final billing = ref.read(billingServiceProvider);
    if (!await billing.isAvailable()) throw ApiException(t('store_unavailable'));
    final productId = (checkout['product_id'] ?? packageCode).toString();
    final products = await billing.loadProducts({productId});
    final product = products[productId];
    if (product == null) throw ApiException(t('product_unavailable'));

    final completer = Completer<StorePurchaseEvent>();
    final subscription = billing.purchases.listen((event) {
      if (event.productId == productId && !event.pending && !completer.isCompleted) {
        completer.complete(event);
      }
    });
    await billing.buy(product, consumable: isCoins);
    final event = await completer.future.timeout(const Duration(minutes: 3));
    await subscription.cancel();
    if (!event.purchased) throw ApiException(event.error ?? t('payment_failed'));

    final api = ref.read(apiServiceProvider);
    if (provider == 'app_store') {
      await api.verifyAppStore(packageCode: packageCode, productId: productId, receiptData: event.serverData ?? '');
    } else {
      await api.verifyGooglePlay(packageCode: packageCode, productId: productId, purchaseToken: _purchaseToken(event));
    }
    if (event.purchaseId != null) await billing.complete(event.purchaseId!);
    if (mounted) Navigator.of(context).maybePop();
  }

  String _purchaseToken(StorePurchaseEvent event) {
    final data = event.serverData;
    if (data != null && data.isNotEmpty) {
      try {
        final decoded = jsonDecode(data);
        if (decoded is Map && decoded['purchaseToken'] != null) return decoded['purchaseToken'].toString();
      } catch (_) {}
      return data;
    }
    return event.purchaseId ?? '';
  }
}

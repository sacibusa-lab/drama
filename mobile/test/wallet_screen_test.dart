import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/core/billing.dart';
import 'package:viralstories/features/wallet/wallet_screen.dart';
import 'package:viralstories/models/user.dart';
import 'package:viralstories/models/wallet.dart';
import 'package:viralstories/services/api_service.dart';

class _FakeBilling implements BillingService {
  final StreamController<StorePurchaseEvent> controller = StreamController<StorePurchaseEvent>.broadcast();
  final List<String> bought = [];
  final List<String> completed = [];
  final Map<String, StoreProduct> products = {
    'coins_100': const StoreProduct(id: 'coins_100', title: '100 Coins', description: '', price: '\$4.99'),
  };

  @override
  Future<bool> isAvailable() async => true;

  @override
  Future<Map<String, StoreProduct>> loadProducts(Set<String> ids) async {
    return {
      for (final id in ids)
        if (products.containsKey(id)) id: products[id]!,
    };
  }

  @override
  Future<void> buy(StoreProduct product, {required bool consumable}) async {
    bought.add(product.id);
  }

  @override
  Stream<StorePurchaseEvent> get purchases => controller.stream;

  @override
  Future<void> complete(String purchaseId) async {
    completed.add(purchaseId);
  }

  void emitPurchased({required String productId, String purchaseId = 'purchase-1', String serverData = 'token-abc'}) {
    controller.add(StorePurchaseEvent(productId: productId, purchaseId: purchaseId, serverData: serverData, purchased: true));
  }
}

class _FakeApiService extends ApiService {
  _FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  final List<Map<String, dynamic>> checkouts = [];
  final List<Map<String, dynamic>> verifications = [];
  int fetchWalletCalls = 0;
  int balance = 50;

  AppUser get _user => AppUser(
        id: 54,
        uid: 'DR-KHNTWD',
        name: 'Viewer',
        username: 'Drama_33944',
        email: 'viewer@example.com',
        coins: balance,
        bonusCoins: 0,
        vip: false,
        referralCode: 'DR-KHNTWD',
        emailVerified: true,
      );

  @override
  Future<WalletSummary> fetchWallet() async {
    fetchWalletCalls++;
    return WalletSummary(
      user: _user,
      transactions: const [
        WalletTransactionItem(
          id: 'tx-1',
          type: 'coins',
          packageName: '100 Coins',
          coins: 100,
          amount: 4.99,
          currency: 'USD',
          gateway: 'google_play',
          status: 'paid',
        ),
      ],
    );
  }

  @override
  Future<List<CoinPackageItem>> fetchCoinPackages() async => const [
        CoinPackageItem(
          id: 1,
          code: 'coins_100',
          name: '100 Coins',
          coins: 100,
          bonusCoins: 10,
          totalCoins: 110,
          priceAmount: 4.99,
          priceCurrency: 'USD',
          bonusActive: true,
        ),
      ];

  @override
  Future<List<MembershipPackageItem>> fetchMembershipPackages() async => const [
        MembershipPackageItem(id: 2, code: 'vip_month', name: 'VIP Monthly', days: 30, amount: 9.99, effectiveAmount: 9.99, currency: 'USD'),
      ];

  @override
  Future<CheckoutSession> createCheckout({required String itemType, required int itemId, required String gateway}) async {
    checkouts.add({'item_type': itemType, 'item_id': itemId, 'gateway': gateway});
    return CheckoutSession(
      transactionId: 'tx-new',
      gateway: gateway,
      itemType: itemType,
      packageName: '100 Coins',
      coins: 110,
      amount: 4.99,
      currency: 'USD',
      status: 'pending',
      productId: 'coins_100',
      verifyUrl: 'http://localhost/api/v1/payments/google-play/verify',
    );
  }

  @override
  Future<void> verifyStorePurchase({required String gateway, required String transactionId, required String serverData, String? purchaseId}) async {
    verifications.add({
      'gateway': gateway,
      'transaction_id': transactionId,
      'server_data': serverData,
      'purchase_id': purchaseId,
    });
    balance += 110;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('wallet screen lists packages, transactions and completes a store purchase', (tester) async {
    final api = _FakeApiService();
    final billing = _FakeBilling();

    await tester.pumpWidget(ProviderScope(
      overrides: [
        apiServiceProvider.overrideWithValue(api),
        billingServiceProvider.overrideWithValue(billing),
      ],
      child: const MaterialApp(home: WalletScreen()),
    ));
    await tester.pumpAndSettle();

    expect(find.text('Coins balance'), findsOneWidget);
    expect(find.text('50'), findsOneWidget);
    expect(find.text('Coin packages'), findsOneWidget);
    expect(find.text('100 Coins'), findsWidgets);
    expect(find.text('+10 bonus coins'), findsOneWidget);
    expect(find.text('VIP memberships'), findsOneWidget);
    expect(find.text('VIP Monthly'), findsOneWidget);
    expect(find.text('Recent transactions'), findsOneWidget);
    expect(find.text('No transactions yet.'), findsNothing);

    await tester.tap(find.text('Buy').first);
    await tester.pumpAndSettle();

    expect(api.checkouts.single, {'item_type': 'coins', 'item_id': 1, 'gateway': 'google_play'});
    expect(billing.bought, ['coins_100']);

    billing.emitPurchased(productId: 'coins_100');
    await tester.pumpAndSettle();

    expect(api.verifications.single['gateway'], 'google_play');
    expect(api.verifications.single['transaction_id'], 'tx-new');
    expect(api.verifications.single['server_data'], 'token-abc');
    expect(api.verifications.single['purchase_id'], 'purchase-1');
    expect(billing.completed, ['purchase-1']);
    expect(api.fetchWalletCalls, greaterThanOrEqualTo(2));
    expect(find.text('160'), findsOneWidget);
  });
}

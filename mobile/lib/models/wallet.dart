import 'user.dart';

class CoinPackageItem {
  const CoinPackageItem({
    required this.id,
    required this.code,
    required this.name,
    required this.coins,
    required this.bonusCoins,
    required this.totalCoins,
    required this.priceAmount,
    required this.priceCurrency,
    required this.bonusActive,
  });

  final int id;
  final String code;
  final String name;
  final int coins;
  final int bonusCoins;
  final int totalCoins;
  final double priceAmount;
  final String priceCurrency;
  final bool bonusActive;

  factory CoinPackageItem.fromJson(Map<String, dynamic> json) => CoinPackageItem(
        id: (json['id'] as num).toInt(),
        code: json['code'] as String? ?? '',
        name: json['name'] as String? ?? '',
        coins: (json['coins'] as num?)?.toInt() ?? 0,
        bonusCoins: (json['bonus_coins'] as num?)?.toInt() ?? 0,
        totalCoins: (json['total_coins'] as num?)?.toInt() ?? ((json['coins'] as num?)?.toInt() ?? 0),
        priceAmount: (json['price_amount'] as num?)?.toDouble() ?? 0,
        priceCurrency: json['price_currency'] as String? ?? 'USD',
        bonusActive: json['bonus_active'] == true,
      );
}

class MembershipPackageItem {
  const MembershipPackageItem({
    required this.id,
    required this.code,
    required this.name,
    required this.days,
    this.description,
    required this.amount,
    this.promoAmount,
    required this.effectiveAmount,
    required this.currency,
  });

  final int id;
  final String code;
  final String name;
  final int days;
  final String? description;
  final double amount;
  final double? promoAmount;
  final double effectiveAmount;
  final String currency;

  bool get hasPromo => promoAmount != null && promoAmount! > 0 && promoAmount != amount;

  factory MembershipPackageItem.fromJson(Map<String, dynamic> json) => MembershipPackageItem(
        id: (json['id'] as num).toInt(),
        code: json['code'] as String? ?? '',
        name: json['name'] as String? ?? '',
        days: (json['days'] as num?)?.toInt() ?? 30,
        description: json['description'] as String?,
        amount: (json['amount'] as num?)?.toDouble() ?? 0,
        promoAmount: (json['promo_amount'] as num?)?.toDouble(),
        effectiveAmount: (json['effective_amount'] as num?)?.toDouble() ?? (json['amount'] as num?)?.toDouble() ?? 0,
        currency: json['currency'] as String? ?? 'USD',
      );
}

class WalletTransactionItem {
  const WalletTransactionItem({
    required this.id,
    required this.type,
    required this.packageName,
    required this.coins,
    required this.amount,
    required this.currency,
    required this.gateway,
    required this.status,
    this.paidAt,
    this.createdAt,
  });

  final String id;
  final String type;
  final String packageName;
  final int coins;
  final double amount;
  final String currency;
  final String gateway;
  final String status;
  final DateTime? paidAt;
  final DateTime? createdAt;

  factory WalletTransactionItem.fromJson(Map<String, dynamic> json) => WalletTransactionItem(
        id: json['id']?.toString() ?? '',
        type: json['type'] as String? ?? 'coins',
        packageName: json['package_name'] as String? ?? '',
        coins: (json['coins'] as num?)?.toInt() ?? 0,
        amount: (json['amount'] as num?)?.toDouble() ?? 0,
        currency: json['currency'] as String? ?? 'USD',
        gateway: json['gateway'] as String? ?? '',
        status: json['status'] as String? ?? 'pending',
        paidAt: json['paid_at'] == null ? null : DateTime.tryParse(json['paid_at'] as String),
        createdAt: json['created_at'] == null ? null : DateTime.tryParse(json['created_at'] as String),
      );
}

class WalletSummary {
  const WalletSummary({required this.user, required this.transactions});

  final AppUser user;
  final List<WalletTransactionItem> transactions;

  factory WalletSummary.fromJson(Map<String, dynamic> json) => WalletSummary(
        user: AppUser.fromJson(Map<String, dynamic>.from(json['user'] as Map)),
        transactions: (json['transactions'] as List? ?? const [])
            .map((e) => WalletTransactionItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
      );
}

class CheckoutSession {
  const CheckoutSession({
    required this.transactionId,
    required this.gateway,
    required this.itemType,
    required this.packageName,
    required this.coins,
    required this.amount,
    required this.currency,
    required this.status,
    this.productId,
    this.verifyUrl,
    this.paymentUrl,
  });

  final String transactionId;
  final String gateway;
  final String itemType;
  final String packageName;
  final int coins;
  final double amount;
  final String currency;
  final String status;
  final String? productId;
  final String? verifyUrl;
  final String? paymentUrl;

  bool get isStorePurchase => productId != null && productId!.isNotEmpty;

  factory CheckoutSession.fromJson(Map<String, dynamic> json) => CheckoutSession(
        transactionId: json['transaction_id'] as String? ?? '',
        gateway: json['gateway'] as String? ?? '',
        itemType: json['item_type'] as String? ?? 'coins',
        packageName: json['package_name'] as String? ?? '',
        coins: (json['coins'] as num?)?.toInt() ?? 0,
        amount: (json['amount'] as num?)?.toDouble() ?? 0,
        currency: json['currency'] as String? ?? 'USD',
        status: json['status'] as String? ?? 'pending',
        productId: json['product_id'] as String?,
        verifyUrl: json['verify_url'] as String?,
        paymentUrl: json['payment_url'] as String?,
      );
}

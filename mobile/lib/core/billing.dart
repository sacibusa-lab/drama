import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:in_app_purchase/in_app_purchase.dart';

class StoreProduct {
  const StoreProduct({required this.id, required this.title, required this.description, required this.price});

  final String id;
  final String title;
  final String description;
  final String price;
}

class StorePurchaseEvent {
  const StorePurchaseEvent({
    required this.productId,
    this.purchaseId,
    this.serverData,
    required this.purchased,
    this.pending = false,
    this.error,
  });

  final String productId;
  final String? purchaseId;
  final String? serverData;
  final bool purchased;
  final bool pending;
  final String? error;
}

abstract class BillingService {
  Future<bool> isAvailable();

  Future<Map<String, StoreProduct>> loadProducts(Set<String> ids);

  Future<void> buy(StoreProduct product, {required bool consumable});

  Stream<StorePurchaseEvent> get purchases;

  Future<void> complete(String purchaseId);
}

class InAppBillingService implements BillingService {
  InAppBillingService([InAppPurchase? iap]) : _iap = iap ?? InAppPurchase.instance;

  final InAppPurchase _iap;
  final Map<String, PurchaseDetails> _pendingDetails = {};

  @override
  Future<bool> isAvailable() async {
    try {
      return await _iap.isAvailable();
    } catch (error) {
      debugPrint('Billing unavailable: $error');
      return false;
    }
  }

  @override
  Future<Map<String, StoreProduct>> loadProducts(Set<String> ids) async {
    if (ids.isEmpty) return const {};
    final response = await _iap.queryProductDetails(ids);
    if (response.error != null) {
      debugPrint('Billing product query error: ${response.error}');
    }
    return {
      for (final product in response.productDetails)
        product.id: StoreProduct(
          id: product.id,
          title: product.title,
          description: product.description,
          price: product.price,
        ),
    };
  }

  @override
  Future<void> buy(StoreProduct product, {required bool consumable}) async {
    final response = await _iap.queryProductDetails({product.id});
    if (response.productDetails.isEmpty) {
      throw StateError('This product is not available in the store yet.');
    }
    final details = response.productDetails.first;
    final param = PurchaseParam(productDetails: details);
    if (consumable) {
      await _iap.buyConsumable(purchaseParam: param, autoConsume: false);
    } else {
      await _iap.buyNonConsumable(purchaseParam: param);
    }
  }

  @override
  Stream<StorePurchaseEvent> get purchases => _iap.purchaseStream.map((purchases) {
        if (purchases.isEmpty) {
          return const StorePurchaseEvent(productId: '', purchased: false, error: 'empty');
        }
        final purchase = purchases.first;
        _pendingDetails[purchase.purchaseID ?? purchase.productID] = purchase;
        return StorePurchaseEvent(
          productId: purchase.productID,
          purchaseId: purchase.purchaseID,
          serverData: purchase.verificationData.serverVerificationData,
          purchased: purchase.status == PurchaseStatus.purchased || purchase.status == PurchaseStatus.restored,
          pending: purchase.status == PurchaseStatus.pending,
          error: purchase.status == PurchaseStatus.error ? (purchase.error?.message ?? 'Purchase failed.') : null,
        );
      });

  @override
  Future<void> complete(String purchaseId) async {
    final details = _pendingDetails.remove(purchaseId);
    if (details != null && details.pendingCompletePurchase) {
      await _iap.completePurchase(details);
    }
  }
}

final billingServiceProvider = Provider<BillingService>((ref) => InAppBillingService());

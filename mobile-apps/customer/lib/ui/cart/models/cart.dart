import 'package:eshop_plus/ui/profile/transaction/models/paymentMethod.dart';
import 'package:eshop_plus/commons/product/models/product.dart';
import 'package:eshop_plus/commons/product/models/productVariant.dart';
import 'package:eshop_plus/ui/profile/promoCode/models/promoCode.dart';
import 'package:get/get.dart';

class CartSplitGroupItem {
  final int? productVariantId;
  final int? productId;
  final String name;
  final int quantity;
  final double lineTotal;
  final double depositAmount;
  final bool onlineOnly;
  final bool codAllowed;
  final bool requiresDeposit;

  CartSplitGroupItem({
    this.productVariantId,
    this.productId,
    required this.name,
    this.quantity = 1,
    this.lineTotal = 0.0,
    this.depositAmount = 0.0,
    this.onlineOnly = false,
    this.codAllowed = true,
    this.requiresDeposit = false,
  });

  factory CartSplitGroupItem.fromJson(Map<String, dynamic> json) {
    bool parseBool(dynamic v, {bool fallback = false}) {
      if (v == null) return fallback;
      if (v is bool) return v;
      if (v is num) return v != 0;
      return v.toString() == '1' || v.toString().toLowerCase() == 'true';
    }

    return CartSplitGroupItem(
      productVariantId: int.tryParse((json['product_variant_id'] ?? '').toString()),
      productId: int.tryParse((json['product_id'] ?? '').toString()),
      name: (json['name'] ?? '').toString(),
      quantity: int.tryParse((json['quantity'] ?? 1).toString()) ?? 1,
      lineTotal: double.tryParse((json['line_total'] ?? 0).toString()) ?? 0.0,
      depositAmount: double.tryParse((json['deposit_amount'] ?? 0).toString()) ?? 0.0,
      onlineOnly: parseBool(json['online_only']),
      codAllowed: parseBool(json['cod_allowed'], fallback: true),
      requiresDeposit: parseBool(json['requires_deposit']),
    );
  }
}

class CartSplitGroup {
  final int groupIndex;
  final String label;
  final String labelAr;
  final String labelEn;
  final List<CartSplitGroupItem> items;
  final List<int> productVariantIds;
  final int itemCount;
  final double subtotal;
  final List<String> allowedPaymentMethods;
  final String defaultPaymentMethod;
  final bool onlineOnly;
  final bool codAllowed;
  final bool requiresDeposit;
  final double depositAmount;
  final List<String> depositNotes;

  CartSplitGroup({
    required this.groupIndex,
    required this.label,
    required this.labelAr,
    required this.labelEn,
    required this.items,
    required this.productVariantIds,
    required this.itemCount,
    required this.subtotal,
    required this.allowedPaymentMethods,
    required this.defaultPaymentMethod,
    required this.onlineOnly,
    required this.codAllowed,
    required this.requiresDeposit,
    required this.depositAmount,
    required this.depositNotes,
  });

  factory CartSplitGroup.fromJson(Map<String, dynamic> json) {
    bool parseBool(dynamic v, {bool fallback = false}) {
      if (v == null) return fallback;
      if (v is bool) return v;
      if (v is num) return v != 0;
      return v.toString() == '1' || v.toString().toLowerCase() == 'true';
    }

    return CartSplitGroup(
      groupIndex: int.tryParse((json['group_index'] ?? 1).toString()) ?? 1,
      label: (json['label'] ?? '').toString(),
      labelAr: (json['label_ar'] ?? '').toString(),
      labelEn: (json['label_en'] ?? '').toString(),
      items: (json['items'] as List? ?? [])
          .whereType<Map>()
          .map((e) => CartSplitGroupItem.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
      productVariantIds: (json['product_variant_ids'] as List? ?? [])
          .map((e) => int.tryParse(e.toString()) ?? 0)
          .where((e) => e > 0)
          .toList(),
      itemCount: int.tryParse((json['item_count'] ?? 0).toString()) ?? 0,
      subtotal: double.tryParse((json['subtotal'] ?? 0).toString()) ?? 0.0,
      allowedPaymentMethods: (json['allowed_payment_methods'] as List? ?? [])
          .map((e) => e.toString().trim().toLowerCase())
          .where((e) => e.isNotEmpty)
          .toList(),
      defaultPaymentMethod: (json['default_payment_method'] ?? '').toString().trim().toLowerCase(),
      onlineOnly: parseBool(json['online_only']),
      codAllowed: parseBool(json['cod_allowed'], fallback: true),
      requiresDeposit: parseBool(json['requires_deposit']),
      depositAmount: double.tryParse((json['deposit_amount'] ?? 0).toString()) ?? 0.0,
      depositNotes: (json['deposit_notes'] as List? ?? [])
          .map((e) => e.toString())
          .where((e) => e.isNotEmpty)
          .toList(),
    );
  }
}

class CartAnalysis {
  final bool requiresSplit;
  final int splitCount;
  final String? splitReason;
  final String? splitNotice;
  final List<String> allowedPaymentMethods;
  final bool codAllowed;
  final bool onlineOnly;
  final bool requiresDeposit;
  final double totalDepositAmount;
  final List<String> depositNotes;
  final List<CartSplitGroup> groups;

  CartAnalysis({
    this.requiresSplit = false,
    this.splitCount = 1,
    this.splitReason,
    this.splitNotice,
    this.allowedPaymentMethods = const [],
    this.codAllowed = true,
    this.onlineOnly = false,
    this.requiresDeposit = false,
    this.totalDepositAmount = 0.0,
    this.depositNotes = const [],
    this.groups = const [],
  });

  factory CartAnalysis.fromJson(Map<String, dynamic> json) {
    bool parseBool(dynamic v, {bool fallback = false}) {
      if (v == null) return fallback;
      if (v is bool) return v;
      if (v is num) return v != 0;
      return v.toString() == '1' || v.toString().toLowerCase() == 'true';
    }

    return CartAnalysis(
      requiresSplit: parseBool(json['requires_split']),
      splitCount: int.tryParse((json['split_count'] ?? 1).toString()) ?? 1,
      splitReason: json['split_reason']?.toString(),
      splitNotice: json['split_notice']?.toString(),
      allowedPaymentMethods: (json['allowed_payment_methods'] as List? ?? [])
          .map((e) => e.toString().trim().toLowerCase())
          .where((e) => e.isNotEmpty)
          .toList(),
      codAllowed: parseBool(json['cod_allowed'], fallback: true),
      onlineOnly: parseBool(json['online_only']),
      requiresDeposit: parseBool(json['requires_deposit']),
      totalDepositAmount:
          double.tryParse((json['total_deposit_amount'] ?? 0).toString()) ?? 0.0,
      depositNotes: (json['deposit_notes'] as List? ?? [])
          .map((e) => e.toString())
          .where((e) => e.isNotEmpty)
          .toList(),
      groups: (json['groups'] as List? ?? [])
          .whereType<Map>()
          .map((e) => CartSplitGroup.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
    );
  }
}

class Cart {
  String? totalQuantity;
  double? subTotal;
  double? itemTotal;
  double? discount;

  double? deliveryCharge;
  double? taxPercentage;
  double? taxAmount;
  double? overallAmount;
  double? originalOverallAmount;
  double? totalArr;
  List<int>? variantId;
  List<CartProduct>? cartProducts;
  // List<CartProduct>? saveForLaterProducts;
  List<CartProduct>? outOfStockProducts;
  List<PromoCode>? promoCodes;
  CartAnalysis? cartAnalysis;
  List<ManualPaymentMethodModel>? manualPaymentMethods;
  Cart({
    this.totalQuantity,
    this.subTotal,
    this.itemTotal,
    this.discount,
    this.deliveryCharge,
    this.taxPercentage,
    this.taxAmount,
    this.overallAmount,
    this.originalOverallAmount,
    this.totalArr,
    this.variantId,
    this.promoCodes,
    this.cartProducts,
    this.outOfStockProducts,
    this.cartAnalysis,
    this.manualPaymentMethods,
  });

  Cart.fromJson(Map<String, dynamic> json) {
    totalQuantity = json['total_quantity'];
    subTotal = double.tryParse(
      (json['sub_total'] ?? 0).toString().isEmpty
          ? "0"
          : (json['sub_total'] ?? 0).toString(),
    );
    itemTotal = double.tryParse(
      (json['item_total'] ?? 0).toString().isEmpty
          ? "0"
          : (json['item_total'] ?? 0).toString(),
    );
    discount = double.tryParse(
      (json['discount'] ?? 0).toString().isEmpty
          ? "0"
          : (json['discount'] ?? 0).toString(),
    );
    deliveryCharge = double.tryParse(
      (json['delivery_charge'] ?? 0).toString().isEmpty
          ? "0"
          : (json['delivery_charge'] ?? 0).toString(),
    );

    taxPercentage = double.tryParse(
      (json['tax_percentage'] ?? 0).toString().isEmpty
          ? "0"
          : (json['tax_percentage'] ?? 0).toString(),
    );
    taxAmount = double.tryParse(
      (json['tax_amount'] ?? 0).toString().isEmpty
          ? "0"
          : (json['tax_amount'] ?? 0).toString(),
    );

    overallAmount =
        double.tryParse(
          (json['overall_amount'] ?? 0).toString().isEmpty
              ? "0"
              : (json['overall_amount'] ?? 0).toString(),
        ) ??
        0;
    originalOverallAmount =
        overallAmount; // we will use this param to restore the original overall amount when remove promo code
    totalArr = double.tryParse(
      (json['total_arr'] ?? 0).toString().isEmpty
          ? "0"
          : (json['total_arr'] ?? 0).toString(),
    );

    variantId = json['variant_id'] != null
        ? json['variant_id'].cast<int>()
        : [];
    cartProducts = <CartProduct>[];
    outOfStockProducts = <CartProduct>[];
    if (json['cart'] != null) {
      json['cart'].forEach((v) {
        if (v['is_saved_for_later'] == 1) {
        } else {
          cartProducts!.add(CartProduct.fromJson(v));
        }
      });
    }

    if (json['out_of_stock_data'] != null) {
      json['out_of_stock_data'].forEach((v) {
        outOfStockProducts!.add(CartProduct.fromJson(v));
      });
    }
    if (json['promo_codes'] != null) {
      promoCodes = <PromoCode>[];
      json['promo_codes'].forEach((v) {
        promoCodes!.add(PromoCode.fromJson(v));
      });
    }
    if (json['cart_analysis'] is Map) {
      cartAnalysis = CartAnalysis.fromJson(
        Map<String, dynamic>.from(json['cart_analysis']),
      );
    }
    if (json['manual_payment_methods'] is List) {
      manualPaymentMethods = (json['manual_payment_methods'] as List)
          .whereType<Map>()
          .map((e) => ManualPaymentMethodModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    }
  }

  updateProductDetails(int cartProductId, Product product) {
    if (cartProducts != null) {
      CartProduct? cartProduct = cartProducts!.firstWhereOrNull(
        (product) => product.id == cartProductId,
      );
      if (cartProduct != null) {
        cartProduct.productDetails![0] = product;
      }
    }
  }
}

class CartCheckoutState {
  PromoCode? promoCode;
  double? couponDiscount;
  List<CartProduct>? saveForLaterProducts;
  String? deliveryInstruction;
  PaymentModel? selectedPaymentMethod;
  bool useWalletBalance;
  double? walletAmount;
  String? emailAddress;
  String? stripePayId;
  Map<int, String?> attachments;
  String? shippingOption;
  String? depositGateway;
  String? manualReferenceNumber;
  String? manualReceiptPath;
  Map<int, String> splitPaymentMethods;
  Map<int, String> splitDepositGateways;
  Map<int, String> splitManualReferences;
  Map<int, String> splitManualReceipts;

  CartCheckoutState({
    this.promoCode,
    this.couponDiscount,
    this.saveForLaterProducts,
    this.deliveryInstruction,
    this.selectedPaymentMethod,
    this.useWalletBalance = false,
    this.walletAmount,
    this.emailAddress,
    this.stripePayId,
    Map<int, String?>? attachments,
    this.shippingOption,
    this.depositGateway,
    this.manualReferenceNumber,
    this.manualReceiptPath,
    Map<int, String>? splitPaymentMethods,
    Map<int, String>? splitDepositGateways,
    Map<int, String>? splitManualReferences,
    Map<int, String>? splitManualReceipts,
  }) : attachments = attachments ?? {},
       splitPaymentMethods = splitPaymentMethods ?? {},
       splitDepositGateways = splitDepositGateways ?? {},
       splitManualReferences = splitManualReferences ?? {},
       splitManualReceipts = splitManualReceipts ?? {};
}

class CartProduct {
  int? id;
  int? userId;
  int? storeId;
  int? productVariantId;
  int? productId;
  String? productIds;
  int? qty;
  int? isSavedForLater;
  String? productType;
  String? createdAt;
  String? updatedAt;
  int? cartId;
  String? cartProductType;
  int? isPricesInclusiveTax;
  String? name;
  String? type;
  String? productSlug;
  String? image;
  String? shortDescription;
  int? sellerId;
  int? minimumOrderQuantity;
  int? quantityStepSize;
  String? pickupLocation;
  String? weight;
  int? totalAllowedQuantity;
  double? price;
  double? specialPrice;
  String? taxPercentage;
  int? minimumFreeDeliveryOrderQty;
  String? productDeliveryCharge;
  bool? removeProductInProgress;

  String? netAmount;
  String? taxAmount;
  double? subTotal;
  List<ProductVariant>? productVariants;
  List<Product>? productDetails;
  String? errorMessage;
  CartProduct({
    this.id,
    this.userId,
    this.storeId,
    this.productVariantId,
    this.productIds,
    this.productId,
    this.qty,
    this.isSavedForLater,
    this.productType,
    this.createdAt,
    this.updatedAt,
    this.cartId,
    this.cartProductType,
    this.isPricesInclusiveTax,
    this.name,
    this.type,
    this.productSlug,
    this.image,
    this.shortDescription,
    this.sellerId,
    this.minimumOrderQuantity,
    this.quantityStepSize,
    this.pickupLocation,
    this.weight,
    this.totalAllowedQuantity,
    this.price,
    this.specialPrice,
    this.taxPercentage,
    this.minimumFreeDeliveryOrderQty,
    this.productDeliveryCharge,
    this.netAmount,
    this.taxAmount,
    this.subTotal,
    this.productVariants,
    this.productDetails,
    this.removeProductInProgress,
    this.errorMessage,
  });

  CartProduct.fromJson(Map<String, dynamic> json) {
    id = json['id'];
    userId = json['user_id'];
    storeId = json['store_id'];
    productVariantId = json['product_variant_id'];
    productIds = json['product_ids'];
    productId = json['product_id'];
    qty = json['qty'];
    isSavedForLater = json['is_saved_for_later'];
    productType = json['product_type'];
    createdAt = json['created_at'];
    updatedAt = json['updated_at'];
    cartId = json['cart_id'];
    cartProductType = json['cart_product_type'];
    isPricesInclusiveTax =
        int.tryParse(json['is_prices_inclusive_tax'].toString()) ?? 0;
    name = json['name'];
    type = json['type'];
    productSlug = json['product_slug'];
    image = json['image'];
    shortDescription = json['short_description'];
    sellerId = json['seller_id'];
    minimumOrderQuantity =
        int.tryParse(json['minimum_order_quantity'].toString()) ?? 1;
    quantityStepSize = int.tryParse(json['quantity_step_size'].toString()) ?? 1;
    pickupLocation = json['pickup_location']?.toString();
    weight = json['weight'].toString();
    totalAllowedQuantity =
        int.tryParse(json['total_allowed_quantity'].toString()) ?? 1;
    price = double.parse((json['price'] ?? 0.0).toString());
    specialPrice = double.parse((json['special_price'] ?? 0.0).toString());
    taxPercentage = json['tax_percentage'];
    minimumFreeDeliveryOrderQty =
        int.tryParse(json['minimum_free_delivery_order_qty'].toString()) ?? 1;
    productDeliveryCharge = json['product_delivery_charge'].toString();

    netAmount = json['net_amount'].toString();

    taxAmount = json['tax_amount'].toString();

    subTotal = double.parse((json['sub_total'] ?? 0.0).toString());

    if (json['product_variants'] != null && json['product_variants'] != '') {
      productVariants = <ProductVariant>[];
      json['product_variants'].forEach((v) {
        productVariants!.add(ProductVariant.fromJson(v));
      });
    }
    if (json['product_details'] != null) {
      productDetails = <Product>[];
      json['product_details'].forEach((v) {
        Product product = Product.fromJson(v);
        if (product.type == comboProductType ||
            (product.type != comboProductType &&
                product.variants != null &&
                product.variants!.isNotEmpty)) {
          productDetails!.add(product);
        }
      });
    }
    removeProductInProgress = false;
  }
}

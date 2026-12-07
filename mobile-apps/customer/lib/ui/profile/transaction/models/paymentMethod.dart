import 'package:eshop_plus/commons/models/systemSettings.dart';
import 'package:eshop_plus/core/constants/appConstants.dart';

class ManualPaymentMethodModel {
  final int id;
  final String code;
  final String name;
  final String? nameEn;
  final String? nameAr;
  final String? instructions;
  final String? instructionsEn;
  final String? instructionsAr;
  final String? iconUrl;
  final String? qrCodeUrl;
  final bool requiresReferenceNumber;
  final bool requiresReceiptUpload;
  final int sortOrder;

  const ManualPaymentMethodModel({
    required this.id,
    required this.code,
    required this.name,
    this.nameEn,
    this.nameAr,
    this.instructions,
    this.instructionsEn,
    this.instructionsAr,
    this.iconUrl,
    this.qrCodeUrl,
    this.requiresReferenceNumber = true,
    this.requiresReceiptUpload = true,
    this.sortOrder = 0,
  });

  factory ManualPaymentMethodModel.fromJson(Map<String, dynamic> json) {
    bool parseBool(dynamic v, {bool fallback = false}) {
      if (v == null) return fallback;
      return v == true || v == 1 || v.toString() == '1' || v.toString() == 'true';
    }

    final idVal = int.tryParse((json['id'] ?? 0).toString()) ?? 0;
    final rawCode = json['code']?.toString();
    return ManualPaymentMethodModel(
      id: idVal,
      code: (rawCode != null && rawCode.isNotEmpty) ? rawCode : 'manual_$idVal',
      name: (json['name'] ?? json['name_en'] ?? json['name_ar'] ?? 'Manual Payment').toString(),
      nameEn: json['name_en']?.toString(),
      nameAr: json['name_ar']?.toString(),
      instructions: json['instructions']?.toString(),
      instructionsEn: json['instructions_en']?.toString(),
      instructionsAr: json['instructions_ar']?.toString(),
      iconUrl: json['icon_url']?.toString(),
      qrCodeUrl: json['qr_code_url']?.toString(),
      requiresReferenceNumber: parseBool(json['requires_reference_number'], fallback: true),
      requiresReceiptUpload: parseBool(json['requires_receipt_upload'], fallback: true),
      sortOrder: int.tryParse((json['sort_order'] ?? 0).toString()) ?? 0,
    );
  }
}

class PaymentMethod {
  int? phonepeMethod;
  String? phonepeMode;
  String? phonepeMarchantId;
  String? phonepeSaltIndex;
  String? phonepeSaltKey;
  int? paypalMethod;
  String? paypalMode;
  String? paypalBusinessEmail;
  String? paypalClientId;
  String? currencyCode;
  int? razorpayMethod;
  String? razorpayMode;
  String? razorpayKeyId;
  String? razorpaySecretKey;
  String? razorpayWebhookSecretKey;
  int? midtransMethod;
  String? midtransPaymentMode;
  String? midtransClientKey;
  String? midtransServerKey;
  String? midtransMerchantId;
  int? paystackMethod;
  String? paystackKeyId;
  String? paystackSecretKey;
  int? stripeMethod;
  String? stripePaymentMode;
  String? stripePublishableKey;
  String? stripeSecretKey;
  String? stripeWebhookSecretKey;
  String? stripeCurrencyCode;
  int? flutterwaveMethod;
  String? flutterwavePublicKey;
  String? flutterwaveSecretKey;
  String? flutterwaveEncryptionKey;
  String? flutterwaveCurrencyCode;
  String? flutterwaveWebhookSecretKey;
  int? fatoorahMethod;
  String? myfatoorahToken;
  String? myfatoorahPaymentMode;
  String? myfatoorahLanguage;
  String? myfatoorahWebhookUrl;
  String? myfatoorahCountry;
  String? myfatoorahSuccessUrl;
  String? myfatoorahErrorUrl;
  String? myfatoorahSecretKey;

  int? tabbyMethod;
  String? tabbyMode;
  String? tabbyMerchantCode;
  String? tabbyPublicKey;
  String? tabbyCurrency;
  int? tamaraMethod;
  String? tamaraMode;
  String? tamaraMerchantCode;
  String? tamaraPublicKey;
  String? tamaraCurrency;

  String? notes;
  int? codMethod;
  int? directBankTransferMethod;
  String? accountName;
  String? accountNumber;
  String? bankName;
  String? bankCode;
  CurrencySetting? currencySetting;
  List<ManualPaymentMethodModel>? manualPaymentMethods;
  Map<String, dynamic>? cartAnalysisRaw;
  bool? isCodAllowed;

  PaymentMethod({
    this.phonepeMethod,
    this.phonepeMode,
    this.phonepeMarchantId,
    this.phonepeSaltIndex,
    this.phonepeSaltKey,
    this.paypalMethod,
    this.paypalMode,
    this.paypalBusinessEmail,
    this.paypalClientId,
    this.currencyCode,
    this.razorpayMethod,
    this.razorpayMode,
    this.razorpayKeyId,
    this.razorpaySecretKey,
    this.razorpayWebhookSecretKey,
    this.midtransMethod,
    this.midtransPaymentMode,
    this.midtransClientKey,
    this.midtransServerKey,
    this.midtransMerchantId,
    this.paystackMethod,
    this.paystackKeyId,
    this.paystackSecretKey,
    this.stripeMethod,
    this.stripePaymentMode,
    this.stripePublishableKey,
    this.stripeSecretKey,
    this.stripeWebhookSecretKey,
    this.stripeCurrencyCode,
    this.flutterwaveMethod,
    this.flutterwavePublicKey,
    this.flutterwaveSecretKey,
    this.flutterwaveEncryptionKey,
    this.flutterwaveCurrencyCode,
    this.flutterwaveWebhookSecretKey,
    this.fatoorahMethod,
    this.myfatoorahToken,
    this.myfatoorahPaymentMode,
    this.myfatoorahLanguage,
    this.myfatoorahWebhookUrl,
    this.myfatoorahCountry,
    this.myfatoorahSuccessUrl,
    this.myfatoorahErrorUrl,
    this.myfatoorahSecretKey,
    this.tabbyMethod,
    this.tabbyMode,
    this.tabbyMerchantCode,
    this.tabbyPublicKey,
    this.tabbyCurrency,
    this.tamaraMethod,
    this.tamaraMode,
    this.tamaraMerchantCode,
    this.tamaraPublicKey,
    this.tamaraCurrency,
    this.directBankTransferMethod,
    this.accountName,
    this.accountNumber,
    this.bankName,
    this.bankCode,
    this.notes,
    this.codMethod,
    this.currencySetting,
    this.manualPaymentMethods,
    this.cartAnalysisRaw,
    this.isCodAllowed,
  });

  static int? _parseFlag(dynamic value) {
    if (value == null) return null;
    if (value is int) return value;
    if (value is bool) return value ? 1 : 0;
    return int.tryParse(value.toString());
  }

  PaymentMethod.fromJson(Map<String, dynamic> json) {
    phonepeMethod = _parseFlag(json['phonepe_method']);
    phonepeMode = json['phonepe_mode']?.toString();
    phonepeMarchantId =
        (json['phonepe_marchant_id'] ?? json['phonepe_merchant_id'])?.toString();
    phonepeSaltIndex = json['phonepe_salt_index']?.toString();
    phonepeSaltKey = json['phonepe_salt_key']?.toString();
    paypalMethod = _parseFlag(json['paypal_method']);
    paypalMode = json['paypal_mode']?.toString();
    paypalBusinessEmail = json['paypal_business_email']?.toString();
    paypalClientId = json['paypal_client_id']?.toString();
    currencyCode = json['currency_code']?.toString();
    razorpayMethod = _parseFlag(json['razorpay_method']);
    razorpayMode = json['razorpay_mode']?.toString();
    razorpayKeyId = json['razorpay_key_id']?.toString();
    razorpaySecretKey = json['razorpay_secret_key']?.toString();
    razorpayWebhookSecretKey = json['razorpay_webhook_secret_key']?.toString();
    midtransMethod = _parseFlag(json['midtrans_method']);
    midtransPaymentMode = json['midtrans_payment_mode']?.toString();
    midtransClientKey = json['midtrans_client_key']?.toString();
    midtransServerKey = json['midtrans_server_key']?.toString();
    midtransMerchantId = json['midtrans_merchant_id']?.toString();
    paystackMethod = _parseFlag(json['paystack_method']);
    paystackKeyId = json['paystack_key_id']?.toString();
    paystackSecretKey = json['paystack_secret_key']?.toString();
    stripeMethod = _parseFlag(json['stripe_method']);
    stripePaymentMode = json['stripe_payment_mode']?.toString();
    stripePublishableKey = json['stripe_publishable_key']?.toString();
    stripeSecretKey = json['stripe_secret_key']?.toString();
    stripeWebhookSecretKey = json['stripe_webhook_secret_key']?.toString();
    stripeCurrencyCode = json['stripe_currency_code']?.toString();
    flutterwaveMethod = _parseFlag(json['flutterwave_method']);
    flutterwavePublicKey = json['flutterwave_public_key']?.toString();
    flutterwaveSecretKey = json['flutterwave_secret_key']?.toString();
    flutterwaveEncryptionKey = json['flutterwave_encryption_key']?.toString();
    flutterwaveCurrencyCode = json['flutterwave_currency_code']?.toString();
    flutterwaveWebhookSecretKey = json['flutterwave_webhook_secret_key']?.toString();
    fatoorahMethod = _parseFlag(json['fatoorah_method']);
    myfatoorahToken = json['myfatoorah_token']?.toString();
    myfatoorahPaymentMode = json['myfatoorah_payment_mode']?.toString();
    myfatoorahLanguage = json['myfatoorah_language']?.toString();
    myfatoorahWebhookUrl = json['myfatoorah__webhook_url']?.toString();
    myfatoorahCountry = json['myfatoorah_country']?.toString();
    myfatoorahSuccessUrl = json['myfatoorah__successUrl']?.toString();
    myfatoorahErrorUrl = json['myfatoorah__errorUrl']?.toString();
    myfatoorahSecretKey = json['myfatoorah__secret_key']?.toString();

    tabbyMethod = _parseFlag(json['tabby_method']);
    tabbyMode = json['tabby_mode']?.toString();
    tabbyMerchantCode = json['tabby_merchant_code']?.toString();
    tabbyPublicKey = json['tabby_public_key']?.toString();
    tabbyCurrency = json['tabby_currency']?.toString();

    tamaraMethod = _parseFlag(json['tamara_method']);
    tamaraMode = json['tamara_mode']?.toString();
    tamaraMerchantCode = json['tamara_merchant_code']?.toString();
    tamaraPublicKey = json['tamara_public_key']?.toString();
    tamaraCurrency = json['tamara_currency']?.toString();

    notes = json['notes']?.toString();
    codMethod = _parseFlag(json['cod_method']);
    directBankTransferMethod = _parseFlag(json['direct_bank_transfer_method']);
    accountName = json['account_name'] as String?;
    accountNumber = json['account_number'] as String?;
    bankName = json['bank_name'] as String?;
    bankCode = json['bank_code'] as String?;
    currencySetting = json['currency_setting'] != null
        ? CurrencySetting.fromJson(json['currency_setting'])
        : null;
    if (json['manual_payment_methods'] is List) {
      manualPaymentMethods = (json['manual_payment_methods'] as List)
          .whereType<Map>()
          .map((e) => ManualPaymentMethodModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    }
    if (json['cart_analysis'] is Map) {
      cartAnalysisRaw = Map<String, dynamic>.from(json['cart_analysis']);
    }
    if (json.containsKey('is_cod_allowed')) {
      isCodAllowed = _parseFlag(json['is_cod_allowed']) == 1;
    }
  }
}

class PaymentModel {
  bool? isSelected;
  final String? image;
  final String? name;
  final String? displayName;
  final String? subtitle;
  final bool isManual;
  final ManualPaymentMethodModel? manualMethod;

  String? phonepeMode;
  String? phonepeMarchantId;
  String? phonepeSaltIndex;
  String? phonepeSaltKey;

  String? paypalMode;
  String? paypalBusinessEmail;
  String? paypalClientId;
  String? currencyCode;

  String? razorpayMode;
  String? razorpayKeyId;
  String? razorpaySecretKey;
  String? razorpayWebhookSecretKey;

  String? paystackKeyId;
  String? paystackSecretKey;

  String? stripePaymentMode;
  String? stripePublishableKey;
  String? stripeSecretKey;
  String? stripeWebhookSecretKey;
  String? stripeCurrencyCode;

  String? tabbyMode;
  String? tabbyMerchantCode;
  String? tabbyPublicKey;
  String? tabbyCurrency;
  String? tamaraMode;
  String? tamaraMerchantCode;
  String? tamaraPublicKey;
  String? tamaraCurrency;

  String? accountName;
  String? accountNumber;
  String? bankName;
  String? bankCode;
  String? notes;

  PaymentModel({
    this.isSelected,
    this.name,
    this.image,
    this.displayName,
    this.subtitle,
    this.isManual = false,
    this.manualMethod,
    this.phonepeMode,
    this.phonepeMarchantId,
    this.phonepeSaltIndex,
    this.phonepeSaltKey,
    this.paypalMode,
    this.paypalBusinessEmail,
    this.paypalClientId,
    this.currencyCode,
    this.razorpayMode,
    this.razorpayKeyId,
    this.razorpaySecretKey,
    this.razorpayWebhookSecretKey,
    this.paystackKeyId,
    this.paystackSecretKey,
    this.stripePaymentMode,
    this.stripePublishableKey,
    this.stripeSecretKey,
    this.stripeWebhookSecretKey,
    this.stripeCurrencyCode,
    this.tabbyMode,
    this.tabbyMerchantCode,
    this.tabbyPublicKey,
    this.tabbyCurrency,
    this.tamaraMode,
    this.tamaraMerchantCode,
    this.tamaraPublicKey,
    this.tamaraCurrency,
    this.accountName,
    this.accountNumber,
    this.bankCode,
    this.bankName,
    this.notes,
  });

  String get canonicalCode {
    final raw = (name ?? '').toLowerCase();
    if (raw == cashOnDeliveryKey) return codKey;
    if (raw == bankTransferKey) return directBankTransferKey;
    return raw;
  }

  String get displayTitle =>
      displayName ??
      manualMethod?.name ??
      paymentGatewayDisplayNames[name ?? ''] ??
      paymentGatewayDisplayNames[canonicalCode] ??
      name ??
      '';

  bool get isOnlineGateway {
    return const [
      tabbyGatewayKey,
      tamaraGatewayKey,
      stripeKey,
      paypalKey,
      razorpayKey,
      paystackKey,
      phonepeKey,
    ].contains(canonicalCode);
  }

  PaymentModel copyWith({
    bool? isSelected,
    String? image,
    String? name,
    String? displayName,
    String? subtitle,
    bool? isManual,
    ManualPaymentMethodModel? manualMethod,
    String? phonepeMode,
    String? phonepeMarchantId,
    String? phonepeSaltIndex,
    String? phonepeSaltKey,
    String? paypalMode,
    String? paypalBusinessEmail,
    String? paypalClientId,
    String? currencyCode,
    String? razorpayMode,
    String? razorpayKeyId,
    String? razorpaySecretKey,
    String? razorpayWebhookSecretKey,
    String? paystackKeyId,
    String? paystackSecretKey,
    String? stripePaymentMode,
    String? stripePublishableKey,
    String? stripeSecretKey,
    String? stripeWebhookSecretKey,
    String? stripeCurrencyCode,
    String? tabbyMode,
    String? tabbyMerchantCode,
    String? tabbyPublicKey,
    String? tabbyCurrency,
    String? tamaraMode,
    String? tamaraMerchantCode,
    String? tamaraPublicKey,
    String? tamaraCurrency,
    String? accountName,
    String? accountNumber,
    String? bankName,
    String? bankCode,
    String? notes,
  }) {
    return PaymentModel(
      isSelected: isSelected ?? this.isSelected,
      image: image ?? this.image,
      name: name ?? this.name,
      displayName: displayName ?? this.displayName,
      subtitle: subtitle ?? this.subtitle,
      isManual: isManual ?? this.isManual,
      manualMethod: manualMethod ?? this.manualMethod,
      phonepeMode: phonepeMode ?? this.phonepeMode,
      phonepeMarchantId: phonepeMarchantId ?? this.phonepeMarchantId,
      phonepeSaltIndex: phonepeSaltIndex ?? this.phonepeSaltIndex,
      phonepeSaltKey: phonepeSaltKey ?? this.phonepeSaltKey,
      paypalMode: paypalMode ?? this.paypalMode,
      paypalBusinessEmail: paypalBusinessEmail ?? this.paypalBusinessEmail,
      paypalClientId: paypalClientId ?? this.paypalClientId,
      currencyCode: currencyCode ?? this.currencyCode,
      razorpayMode: razorpayMode ?? this.razorpayMode,
      razorpayKeyId: razorpayKeyId ?? this.razorpayKeyId,
      razorpaySecretKey: razorpaySecretKey ?? this.razorpaySecretKey,
      razorpayWebhookSecretKey:
          razorpayWebhookSecretKey ?? this.razorpayWebhookSecretKey,
      paystackKeyId: paystackKeyId ?? this.paystackKeyId,
      paystackSecretKey: paystackSecretKey ?? this.paystackSecretKey,
      stripePaymentMode: stripePaymentMode ?? this.stripePaymentMode,
      stripePublishableKey: stripePublishableKey ?? this.stripePublishableKey,
      stripeSecretKey: stripeSecretKey ?? this.stripeSecretKey,
      stripeWebhookSecretKey:
          stripeWebhookSecretKey ?? this.stripeWebhookSecretKey,
      stripeCurrencyCode: stripeCurrencyCode ?? this.stripeCurrencyCode,
      tabbyMode: tabbyMode ?? this.tabbyMode,
      tabbyMerchantCode: tabbyMerchantCode ?? this.tabbyMerchantCode,
      tabbyPublicKey: tabbyPublicKey ?? this.tabbyPublicKey,
      tabbyCurrency: tabbyCurrency ?? this.tabbyCurrency,
      tamaraMode: tamaraMode ?? this.tamaraMode,
      tamaraMerchantCode: tamaraMerchantCode ?? this.tamaraMerchantCode,
      tamaraPublicKey: tamaraPublicKey ?? this.tamaraPublicKey,
      tamaraCurrency: tamaraCurrency ?? this.tamaraCurrency,
      accountName: accountName ?? this.accountName,
      accountNumber: accountNumber ?? this.accountNumber,
      bankCode: bankCode ?? this.bankCode,
      bankName: bankName ?? this.bankName,
      notes: notes ?? this.notes,
    );
  }
}

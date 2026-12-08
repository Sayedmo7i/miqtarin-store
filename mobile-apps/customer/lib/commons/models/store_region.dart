class StoreRegion {
  final int id;
  final String nameAr;
  final String nameEn;
  final String countryCode;
  final String flagEmoji;
  final String currencyCode;
  final String currencySymbolAr;
  final String currencySymbolEn;
  final double exchangeRate;
  final String defaultLanguage;
  final bool isDigitalOnly;
  final String? descriptionAr;
  final String? descriptionEn;
  final int sortOrder;

  const StoreRegion({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    required this.countryCode,
    required this.flagEmoji,
    required this.currencyCode,
    required this.currencySymbolAr,
    required this.currencySymbolEn,
    required this.exchangeRate,
    this.defaultLanguage = 'ar',
    this.isDigitalOnly = false,
    this.descriptionAr,
    this.descriptionEn,
    this.sortOrder = 0,
  });

  String displayName(String locale) =>
      locale.toLowerCase().startsWith('ar') ? nameAr : nameEn;

  String currencySymbol(String locale) =>
      locale.toLowerCase().startsWith('ar') ? currencySymbolAr : currencySymbolEn;

  String? description(String locale) =>
      locale.toLowerCase().startsWith('ar') ? descriptionAr : descriptionEn;

  double convertPrice(double baseAmount, {double? priceOverride}) {
    if (priceOverride != null) {
      return double.parse(priceOverride.toStringAsFixed(2));
    }
    return double.parse((baseAmount * exchangeRate).toStringAsFixed(2));
  }

  String formatPrice(
    double baseAmount, {
    String locale = 'ar',
    double? priceOverride,
  }) {
    final amount = convertPrice(baseAmount, priceOverride: priceOverride);
    final formatted = amount.toStringAsFixed(2);
    final symbol = currencySymbol(locale);
    return locale.toLowerCase().startsWith('ar')
        ? '$formatted $symbol'
        : '$symbol $formatted';
  }

  factory StoreRegion.fromJson(Map<String, dynamic> json) {
    return StoreRegion(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nameAr: (json['name_ar'] as String?) ?? '',
      nameEn: (json['name_en'] as String?) ?? '',
      countryCode: ((json['country_code'] as String?) ?? 'EG').toUpperCase(),
      flagEmoji: (json['flag_emoji'] as String?) ?? '🌍',
      currencyCode: ((json['currency_code'] as String?) ?? 'EGP').toUpperCase(),
      currencySymbolAr: (json['currency_symbol_ar'] as String?) ?? 'ج.م',
      currencySymbolEn: (json['currency_symbol_en'] as String?) ?? 'EGP',
      exchangeRate: (json['exchange_rate'] as num?)?.toDouble() ?? 1.0,
      defaultLanguage: (json['default_language'] as String?) ?? 'ar',
      isDigitalOnly: json['is_digital_only'] == true ||
          json['is_digital_only'] == 1,
      descriptionAr: json['description_ar'] as String?,
      descriptionEn: json['description_en'] as String?,
      sortOrder: (json['sort_order'] as num?)?.toInt() ?? 0,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name_ar': nameAr,
      'name_en': nameEn,
      'country_code': countryCode,
      'flag_emoji': flagEmoji,
      'currency_code': currencyCode,
      'currency_symbol_ar': currencySymbolAr,
      'currency_symbol_en': currencySymbolEn,
      'exchange_rate': exchangeRate,
      'default_language': defaultLanguage,
      'is_digital_only': isDigitalOnly,
      'description_ar': descriptionAr,
      'description_en': descriptionEn,
      'sort_order': sortOrder,
    };
  }

  static const List<StoreRegion> defaultRegions = [
    StoreRegion(
      id: 1,
      nameAr: 'مصر',
      nameEn: 'Egypt',
      countryCode: 'EG',
      flagEmoji: '🇪🇬',
      currencyCode: 'EGP',
      currencySymbolAr: 'ج.م',
      currencySymbolEn: 'EGP',
      exchangeRate: 1.0,
      defaultLanguage: 'ar',
      isDigitalOnly: false,
      descriptionAr: 'توصيل سريع داخل مصر بالجنيه المصري',
      descriptionEn: 'Fast local delivery across Egypt in EGP',
      sortOrder: 1,
    ),
    StoreRegion(
      id: 2,
      nameAr: 'المملكة العربية السعودية',
      nameEn: 'Saudi Arabia',
      countryCode: 'SA',
      flagEmoji: '🇸🇦',
      currencyCode: 'SAR',
      currencySymbolAr: 'ر.س',
      currencySymbolEn: 'SAR',
      exchangeRate: 0.075,
      defaultLanguage: 'ar',
      isDigitalOnly: false,
      descriptionAr: 'توصيل لجميع مناطق المملكة بالريال السعودي',
      descriptionEn: 'Nationwide delivery across Saudi Arabia in SAR',
      sortOrder: 2,
    ),
    StoreRegion(
      id: 3,
      nameAr: 'متجر المنتجات الرقمية',
      nameEn: 'Digital Products Store',
      countryCode: 'DIGITAL',
      flagEmoji: '💻',
      currencyCode: 'USD',
      currencySymbolAr: '\$',
      currencySymbolEn: '\$',
      exchangeRate: 0.02,
      defaultLanguage: 'ar',
      isDigitalOnly: true,
      descriptionAr: 'منتجات رقمية فورية بدون حاجة لعنوان شحن',
      descriptionEn: 'Instant global digital delivery with no shipping needed',
      sortOrder: 3,
    ),
  ];

  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      other is StoreRegion &&
          runtimeType == other.runtimeType &&
          countryCode == other.countryCode;

  @override
  int get hashCode => countryCode.hashCode;
}

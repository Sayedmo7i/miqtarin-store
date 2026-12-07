class AiRecommendedProduct {
  final int id;
  final String name;
  final String slug;
  final String shortDescription;
  final double price;
  final double? specialPrice;
  final int discountPercent;
  final String currency;
  final String image;
  final String url;

  const AiRecommendedProduct({
    required this.id,
    required this.name,
    required this.slug,
    required this.shortDescription,
    required this.price,
    this.specialPrice,
    this.discountPercent = 0,
    this.currency = 'EGP',
    this.image = '',
    this.url = '',
  });

  bool get hasDiscount =>
      specialPrice != null && specialPrice! > 0 && specialPrice! < price;

  double get effectivePrice => hasDiscount ? specialPrice! : price;

  factory AiRecommendedProduct.fromJson(Map<String, dynamic> json) {
    final parsedPrice = _toDouble(json['price']);
    final parsedSpecial = json['special_price'] != null
        ? _toDouble(json['special_price'])
        : null;
    return AiRecommendedProduct(
      id: _toInt(json['id']),
      name: (json['name'] ?? '').toString(),
      slug: (json['slug'] ?? '').toString(),
      shortDescription: (json['short_description'] ?? '').toString(),
      price: parsedPrice,
      specialPrice: (parsedSpecial != null && parsedSpecial > 0)
          ? parsedSpecial
          : null,
      discountPercent: _toInt(json['discount_percent']),
      currency: (json['currency'] ?? 'EGP').toString(),
      image: (json['image'] ?? '').toString(),
      url: (json['url'] ?? '').toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'slug': slug,
      'short_description': shortDescription,
      'price': price,
      'special_price': specialPrice,
      'discount_percent': discountPercent,
      'currency': currency,
      'image': image,
      'url': url,
    };
  }

  static int _toInt(dynamic value) {
    if (value is int) return value;
    if (value is num) return value.toInt();
    return int.tryParse(value?.toString() ?? '') ?? 0;
  }

  static double _toDouble(dynamic value) {
    if (value is double) return value;
    if (value is num) return value.toDouble();
    return double.tryParse(value?.toString() ?? '') ?? 0.0;
  }
}

class AiChatMessage {
  final int? id;
  final String role;
  final String content;
  final String? intent;
  final String dialect;
  final List<AiRecommendedProduct> products;
  final bool blocked;
  final DateTime? createdAt;

  const AiChatMessage({
    this.id,
    required this.role,
    required this.content,
    this.intent,
    this.dialect = 'msa',
    this.products = const [],
    this.blocked = false,
    this.createdAt,
  });

  bool get isUser => role == 'user';

  factory AiChatMessage.fromJson(Map<String, dynamic> json) {
    final rawProducts = json['products'];
    final List<AiRecommendedProduct> parsedProducts = [];
    if (rawProducts is List) {
      for (final item in rawProducts) {
        if (item is Map<String, dynamic>) {
          parsedProducts.add(AiRecommendedProduct.fromJson(item));
        } else if (item is Map) {
          parsedProducts.add(
            AiRecommendedProduct.fromJson(Map<String, dynamic>.from(item)),
          );
        }
      }
    }

    return AiChatMessage(
      id: json['id'] is int
          ? json['id'] as int
          : int.tryParse(json['id']?.toString() ?? ''),
      role: (json['role'] ?? 'assistant').toString(),
      content: (json['content'] ?? '').toString(),
      intent: json['intent']?.toString(),
      dialect: (json['dialect'] ?? 'msa').toString(),
      products: parsedProducts,
      blocked: json['blocked'] == true || json['is_blocked'] == true,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'].toString())
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'role': role,
      'content': content,
      'intent': intent,
      'dialect': dialect,
      'products': products.map((e) => e.toJson()).toList(),
      'blocked': blocked,
      'created_at': createdAt?.toIso8601String(),
    };
  }
}

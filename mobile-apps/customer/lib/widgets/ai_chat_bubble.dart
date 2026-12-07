import 'package:cached_network_image/cached_network_image.dart';
import 'package:eshop_plus/commons/product/models/product.dart';
import 'package:eshop_plus/core/constants/appAssets.dart';
import 'package:eshop_plus/core/routes/routes.dart';
import 'package:eshop_plus/core/theme/colors.dart';
import 'package:eshop_plus/screens/ai_assistant/models/ai_chat_models.dart';
import 'package:eshop_plus/ui/explore/productDetails/productDetailsScreen.dart';
import 'package:eshop_plus/utils/utils.dart';
import 'package:flutter/material.dart';

class AiChatBubble extends StatelessWidget {
  final AiChatMessage message;
  final void Function(AiRecommendedProduct product)? onOrderNowTap;

  const AiChatBubble({
    super.key,
    required this.message,
    this.onOrderNowTap,
  });

  @override
  Widget build(BuildContext context) {
    final isUser = message.isUser;
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final assistantBg = message.blocked
        ? (isDark ? const Color(0xFF2D2212) : const Color(0xFFFFF8EB))
        : (isDark ? const Color(0xFF1A2220) : Colors.white);
    final assistantBorder = message.blocked
        ? pendingStatusColor.withValues(alpha: 0.45)
        : (isDark
            ? Colors.white.withValues(alpha: 0.1)
            : primaryColor.withValues(alpha: 0.14));

    return Align(
      alignment:
          isUser ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
      child: ConstrainedBox(
        constraints: BoxConstraints(
          maxWidth: MediaQuery.of(context).size.width * 0.86,
        ),
        child: Column(
          crossAxisAlignment:
              isUser ? CrossAxisAlignment.end : CrossAxisAlignment.start,
          children: [
            Container(
              padding: const EdgeInsetsDirectional.symmetric(
                horizontal: 14,
                vertical: 11,
              ),
              decoration: BoxDecoration(
                color: isUser ? primaryColor : assistantBg,
                borderRadius: BorderRadiusDirectional.only(
                  topStart: const Radius.circular(16),
                  topEnd: const Radius.circular(16),
                  bottomStart: Radius.circular(isUser ? 16 : 4),
                  bottomEnd: Radius.circular(isUser ? 4 : 16),
                ),
                border: isUser
                    ? null
                    : Border.all(color: assistantBorder, width: 1),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: isDark ? 0.22 : 0.05),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (!isUser) ...[
                    Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 18,
                          height: 18,
                          decoration: BoxDecoration(
                            color: message.blocked
                                ? pendingStatusColor.withValues(alpha: 0.16)
                                : emeraldColor.withValues(alpha: 0.16),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(
                            message.blocked
                                ? Icons.shield_outlined
                                : Icons.auto_awesome_rounded,
                            size: 11,
                            color: message.blocked
                                ? pendingStatusColor
                                : primaryColor,
                          ),
                        ),
                        const SizedBox(width: 6),
                        Text(
                          'مقترن الذكي',
                          style: theme.textTheme.labelSmall?.copyWith(
                            fontWeight: FontWeight.w700,
                            color: isDark ? goldColor : primaryColor,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                  ],
                  SelectableText(
                    message.content,
                    style: theme.textTheme.bodyMedium?.copyWith(
                      height: 1.55,
                      color: isUser
                          ? Colors.white
                          : (isDark ? Colors.white.withValues(alpha: 0.92) : secondaryColor),
                    ),
                  ),
                ],
              ),
            ),
            if (!isUser && message.products.isNotEmpty) ...[
              const SizedBox(height: 8),
              ...message.products.map(
                (product) => Padding(
                  padding: const EdgeInsetsDirectional.only(bottom: 8),
                  child: _AiProductCard(
                    product: product,
                    onTap: () {
                      if (onOrderNowTap != null) {
                        onOrderNowTap!(product);
                      } else {
                        _openProductDetails(context, product);
                      }
                    },
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  void _openProductDetails(
    BuildContext context,
    AiRecommendedProduct item,
  ) {
    final productModel = Product(
      id: item.id,
      name: item.name,
      slug: item.slug.isNotEmpty ? item.slug : null,
      image: item.image.isNotEmpty ? item.image : null,
      shortDescription: item.shortDescription,
      price: item.price.toString(),
      specialPrice: item.specialPrice?.toString(),
    );

    Utils.navigateToScreen(
      context,
      Routes.productDetailsScreen,
      arguments: {
        ...ProductDetailsScreen.buildArguments(
          product: productModel,
          productIds: item.id > 0 ? [item.id] : null,
          isComboProduct: false,
        ),
        if (item.slug.isNotEmpty) 'slug': item.slug,
      },
    );
  }
}

class _AiProductCard extends StatelessWidget {
  final AiRecommendedProduct product;
  final VoidCallback onTap;

  const _AiProductCard({
    required this.product,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF1F2825) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark
              ? Colors.white.withValues(alpha: 0.1)
              : primaryColor.withValues(alpha: 0.14),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      padding: const EdgeInsetsDirectional.all(10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(10),
            child: Container(
              width: 64,
              height: 64,
              color: isDark ? const Color(0xFF131917) : const Color(0xFFF3F6F4),
              child: product.image.isNotEmpty
                  ? CachedNetworkImage(
                      imageUrl: product.image,
                      fit: BoxFit.cover,
                      errorWidget: (_, __, ___) => Image.asset(
                        AppAssets.placeholder,
                        fit: BoxFit.cover,
                      ),
                    )
                  : Image.asset(
                      AppAssets.placeholder,
                      fit: BoxFit.cover,
                    ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  product.name,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: theme.textTheme.titleSmall?.copyWith(
                    fontWeight: FontWeight.w700,
                    height: 1.3,
                  ),
                ),
                const SizedBox(height: 4),
                Wrap(
                  spacing: 6,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Text(
                      '${product.effectivePrice.toStringAsFixed(product.effectivePrice % 1 == 0 ? 0 : 2)} ${product.currency}',
                      style: theme.textTheme.labelLarge?.copyWith(
                        color: isDark ? emeraldColor : primaryColor,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    if (product.hasDiscount)
                      Text(
                        '${product.price.toStringAsFixed(product.price % 1 == 0 ? 0 : 2)} ${product.currency}',
                        style: theme.textTheme.bodySmall?.copyWith(
                          decoration: TextDecoration.lineThrough,
                          color: greyColor,
                        ),
                      ),
                    if (product.discountPercent > 0)
                      Container(
                        padding: const EdgeInsetsDirectional.symmetric(
                          horizontal: 6,
                          vertical: 2,
                        ),
                        decoration: BoxDecoration(
                          color: goldColor.withValues(alpha: 0.25),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          '-${product.discountPercent}%',
                          style: theme.textTheme.labelSmall?.copyWith(
                            fontWeight: FontWeight.w700,
                            color: isDark ? goldColor : const Color(0xFF7C4D00),
                          ),
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          ConstrainedBox(
            constraints: const BoxConstraints(minHeight: 44),
            child: ElevatedButton(
              onPressed: onTap,
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsetsDirectional.symmetric(
                  horizontal: 12,
                  vertical: 10,
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
                elevation: 0,
              ),
              child: const Text(
                'اطلب الآن',
                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

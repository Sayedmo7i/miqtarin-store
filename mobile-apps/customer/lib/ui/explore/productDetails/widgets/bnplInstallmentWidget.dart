import 'package:eshop_plus/commons/blocs/settingsAndLanguagesCubit.dart';
import 'package:eshop_plus/commons/product/models/product.dart';
import 'package:eshop_plus/commons/widgets/customTextContainer.dart';
import 'package:eshop_plus/core/constants/themeConstants.dart';
import 'package:eshop_plus/core/localization/labelKeys.dart';
import 'package:eshop_plus/core/theme/colors.dart';
import 'package:eshop_plus/utils/utils.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class BnplInstallmentWidget extends StatelessWidget {
  final Product product;
  final double price;

  const BnplInstallmentWidget({
    super.key,
    required this.product,
    required this.price,
  });

  @override
  Widget build(BuildContext context) {
    final settingsCubit = context.read<SettingsAndLanguagesCubit>();
    final bnpl = settingsCubit.getSettings().bnplSettings;
    final showTabby =
        (bnpl?.tabbyEnabled ?? false) && product.supportsPaymentGateway('tabby');
    final showTamara =
        (bnpl?.tamaraEnabled ?? false) && product.supportsPaymentGateway('tamara');
    final hasOnlinePolicy = product.onlineOnly == true;
    final hasDepositPolicy =
        product.requiresDeposit == true && (product.depositAmount ?? 0) > 0;

    if (price <= 0 && !hasOnlinePolicy && !hasDepositPolicy) {
      return const SizedBox.shrink();
    }
    if (!showTabby && !showTamara && !hasOnlinePolicy && !hasDepositPolicy) {
      return const SizedBox.shrink();
    }

    final perInstallment = price > 0 ? price / 4.0 : 0.0;
    final formattedInstallment = Utils.priceWithCurrencySymbol(
      price: perInstallment,
      context: context,
    );

    return Container(
      width: double.infinity,
      color: Theme.of(context).colorScheme.onPrimary,
      padding: const EdgeInsetsDirectional.symmetric(
        horizontal: appContentHorizontalPadding,
        vertical: 10,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (price > 0 && showTabby)
            _buildProviderCard(
              context: context,
              badgeText: 'tabby',
              badgeBg: emeraldColor.withValues(alpha: 0.16),
              badgeFg: primaryColor,
              accentColor: emeraldColor,
              titleKey: payIn4InstallmentsKey,
              installmentText: formattedInstallment,
            ),
          if (price > 0 && showTabby && showTamara) const SizedBox(height: 8),
          if (price > 0 && showTamara)
            _buildProviderCard(
              context: context,
              badgeText: 'tamara',
              badgeBg: goldColor.withValues(alpha: 0.25),
              badgeFg: secondaryColor,
              accentColor: goldColor,
              titleKey: splitIn4PaymentsWithTamaraKey,
              installmentText: formattedInstallment,
            ),
          if (hasOnlinePolicy) ...[
            if (price > 0 && (showTabby || showTamara))
              const SizedBox(height: 8),
            _buildPolicyPill(
              context: context,
              icon: Icons.verified_user_outlined,
              color: primaryColor,
              text: settingsCubit.getTranslatedValue(
                labelKey: onlineOnlyProductNoteKey,
              ),
            ),
          ],
          if (hasDepositPolicy) ...[
            const SizedBox(height: 6),
            _buildPolicyPill(
              context: context,
              icon: Icons.payments_outlined,
              color: pendingStatusColor,
              text:
                  '${settingsCubit.getTranslatedValue(labelKey: depositRequiredNoticeKey)}: '
                  '${product.depositType == 'percentage' ? '${product.depositAmount!.toStringAsFixed(0)}%' : Utils.priceWithCurrencySymbol(price: product.depositAmount!, context: context)}',
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildProviderCard({
    required BuildContext context,
    required String badgeText,
    required Color badgeBg,
    required Color badgeFg,
    required Color accentColor,
    required String titleKey,
    required String installmentText,
  }) {
    return Container(
      padding: const EdgeInsetsDirectional.symmetric(
        horizontal: 12,
        vertical: 10,
      ),
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.primaryContainer,
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(color: accentColor.withValues(alpha: 0.45)),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsetsDirectional.symmetric(
              horizontal: 8,
              vertical: 4,
            ),
            decoration: BoxDecoration(
              color: badgeBg,
              borderRadius: BorderRadius.circular(6),
            ),
            child: Text(
              badgeText,
              style: Theme.of(context).textTheme.labelMedium?.copyWith(
                color: badgeFg,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                CustomTextContainer(
                  textKey: titleKey,
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  '4 × $installmentText',
                  style: Theme.of(context).textTheme.labelMedium?.copyWith(
                    color: Theme.of(context).colorScheme.primary,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPolicyPill({
    required BuildContext context,
    required IconData icon,
    required Color color,
    required String text,
  }) {
    return Container(
      padding: const EdgeInsetsDirectional.symmetric(
        horizontal: 10,
        vertical: 8,
      ),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Row(
        children: [
          Icon(icon, size: 16, color: color),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              text,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: color,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

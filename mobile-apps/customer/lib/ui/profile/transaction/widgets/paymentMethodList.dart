import 'dart:io';

import 'package:eshop_plus/commons/blocs/settingsAndLanguagesCubit.dart';
import 'package:eshop_plus/commons/widgets/customDefaultContainer.dart';
import 'package:eshop_plus/commons/widgets/customImageWidget.dart';
import 'package:eshop_plus/commons/widgets/customTextContainer.dart';
import 'package:eshop_plus/core/constants/appConstants.dart';
import 'package:eshop_plus/core/constants/themeConstants.dart';
import 'package:eshop_plus/core/localization/labelKeys.dart';
import 'package:eshop_plus/core/theme/colors.dart';
import 'package:eshop_plus/ui/cart/blocs/getUserCart.dart';
import 'package:eshop_plus/ui/profile/transaction/blocs/getPaymentMethodCubit.dart';
import 'package:eshop_plus/ui/profile/transaction/models/paymentMethod.dart';
import 'package:eshop_plus/utils/designConfig.dart';
import 'package:eshop_plus/utils/utils.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get/get.dart';
import 'package:image_picker/image_picker.dart';

class PaymentMethodList extends StatefulWidget {
  final List<PaymentModel> paymentMethods;
  final PaymentMethodCubit paymentMethodCubit;
  final Function(PaymentModel)? onPaymentMethodChanged;
  final double? orderAmount;

  const PaymentMethodList({
    super.key,
    required this.paymentMethods,
    required this.paymentMethodCubit,
    this.onPaymentMethodChanged,
    this.orderAmount,
  });

  @override
  _PaymentMethodListState createState() => _PaymentMethodListState();
}

class _PaymentMethodListState extends State<PaymentMethodList> {
  PaymentModel? _selectedPaymentMethod;
  final TextEditingController _referenceController = TextEditingController();
  final ImagePicker _imagePicker = ImagePicker();

  @override
  void initState() {
    super.initState();
    _selectedPaymentMethod = widget.paymentMethods.firstWhereOrNull(
      (element) => element.isSelected == true,
    );
    final existingRef = context
        .read<GetUserCartCubit>()
        .getCheckoutState()
        .manualReferenceNumber;
    if (existingRef != null && existingRef.isNotEmpty) {
      _referenceController.text = existingRef;
    }
  }

  @override
  void dispose() {
    _referenceController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    _selectedPaymentMethod = widget.paymentMethods.firstWhereOrNull(
      (element) => element.isSelected == true,
    );

    return CustomDefaultContainer(
      borderRadius: 8,
      child: Column(
        crossAxisAlignment: .start,
        children: <Widget>[
          CustomTextContainer(
            textKey: paymentMethodsKey,
            style: Theme.of(context).textTheme.titleMedium,
          ),
          DesignConfig.defaultHeightSizedBox,
          ListView.separated(
            separatorBuilder: (context, index) =>
                DesignConfig.smallHeightSizedBox,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: widget.paymentMethods.length,
            itemBuilder: (context, index) {
              final paymentMethod = widget.paymentMethods[index];
              return Column(
                crossAxisAlignment: .start,
                children: [
                  buildPaymentMethodItem(paymentMethod: paymentMethod),
                ],
              );
            },
          ),
          if (_selectedPaymentMethod != null &&
              (_selectedPaymentMethod!.name == tabbyGatewayKey ||
                  _selectedPaymentMethod!.name == tamaraGatewayKey) &&
              _selectedPaymentMethod!.isSelected == true)
            _buildBnplInstallmentCard(_selectedPaymentMethod!),
          if (_selectedPaymentMethod != null &&
              _selectedPaymentMethod!.isManual &&
              _selectedPaymentMethod!.manualMethod != null &&
              _selectedPaymentMethod!.isSelected == true)
            _buildManualPaymentSection(_selectedPaymentMethod!.manualMethod!),
          if (_selectedPaymentMethod != null &&
              _selectedPaymentMethod!.name == bankTransferKey &&
              _selectedPaymentMethod!.isSelected == true)
            Padding(
              padding: const .symmetric(vertical: 8.0),
              child: Column(
                crossAxisAlignment: .start,
                children: [
                  Container(
                    width: double.infinity,
                    padding: const .all(12),
                    decoration: BoxDecoration(
                      color: warningColor,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: CustomTextContainer(
                      textKey: bankTransferWarningKey,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Container(
                    width: double.infinity,
                    padding: const .all(12),
                    decoration: BoxDecoration(
                      color: infoColor,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Column(
                      crossAxisAlignment: .start,
                      children: [
                        CustomTextContainer(
                          textKey: accountDetailsKey,
                          style: Theme.of(context).textTheme.titleSmall
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 4),
                        buildListTile(
                          accountNameKey,
                          '${_selectedPaymentMethod!.accountName ?? ''}',
                        ),
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          children: <Widget>[
                            Expanded(
                              child: buildListTile(
                                accountNumberKey,
                                '${_selectedPaymentMethod!.accountNumber ?? ''}',
                              ),
                            ),
                            buildClipboard(
                              _selectedPaymentMethod!.accountNumber ?? '',
                            ),
                          ],
                        ),
                        buildListTile(
                          bankNameKey,
                          '${_selectedPaymentMethod!.bankName ?? ''}',
                        ),
                        Row(
                          children: <Widget>[
                            Flexible(
                              child: buildListTile(
                                bankCodeKey,
                                '${_selectedPaymentMethod!.bankCode ?? ''}',
                              ),
                            ),
                            buildClipboard(
                              _selectedPaymentMethod!.bankCode ?? '',
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  if (_selectedPaymentMethod!.notes != null) ...[
                    const SizedBox(height: 8),
                    Container(
                      width: double.infinity,
                      padding: const .all(12),
                      decoration: BoxDecoration(
                        color: Colors.lightBlue[100],
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Column(
                        crossAxisAlignment: .start,
                        children: [
                          CustomTextContainer(
                            textKey: extraDetailsKey,
                            style: Theme.of(context).textTheme.titleSmall
                                ?.copyWith(fontWeight: FontWeight.bold),
                          ),
                          const SizedBox(height: 4),
                          ..._parseHtmlString(_selectedPaymentMethod!.notes!),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildBnplInstallmentCard(PaymentModel method) {
    final total =
        widget.orderAmount ??
        context.read<GetUserCartCubit>().getCartDetail().overallAmount ??
        0.0;
    final perInstallment = total > 0 ? total / 4.0 : 0.0;
    final isTabby = method.name == tabbyGatewayKey;
    final accent = isTabby ? emeraldColor : goldColor;

    return Container(
      width: double.infinity,
      margin: const EdgeInsetsDirectional.only(top: 10),
      padding: const EdgeInsetsDirectional.all(12),
      decoration: BoxDecoration(
        color: accent.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(color: accent.withValues(alpha: 0.45)),
      ),
      child: Row(
        children: [
          Icon(
            Icons.calendar_view_week_rounded,
            color: isTabby ? primaryColor : Theme.of(context).colorScheme.primary,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                CustomTextContainer(
                  textKey: isTabby
                      ? splitIn4TabbySubtitleKey
                      : splitIn4TamaraSubtitleKey,
                  style: Theme.of(context).textTheme.titleSmall?.copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                ),
                if (perInstallment > 0) ...[
                  const SizedBox(height: 4),
                  Text(
                    '4 × ${Utils.priceWithCurrencySymbol(price: perInstallment, context: context)}',
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                      fontWeight: FontWeight.bold,
                      color: Theme.of(context).colorScheme.primary,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildManualPaymentSection(ManualPaymentMethodModel manual) {
    final cartCubit = context.read<GetUserCartCubit>();
    final checkout = cartCubit.getCheckoutState();
    final instructions = manual.instructions ?? manual.instructionsEn ?? manual.instructionsAr ?? '';

    return Container(
      width: double.infinity,
      margin: const EdgeInsetsDirectional.only(top: 12),
      padding: const EdgeInsetsDirectional.all(12),
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.surface,
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(
          color: Theme.of(context).colorScheme.primary.withValues(alpha: 0.25),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (instructions.trim().isNotEmpty) ...[
            CustomTextContainer(
              textKey: manualInstructionsKey,
              style: Theme.of(context).textTheme.titleSmall?.copyWith(
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              instructions,
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 10),
          ],
          if (manual.qrCodeUrl != null && manual.qrCodeUrl!.isNotEmpty) ...[
            CustomTextContainer(
              textKey: scanQrToPayKey,
              style: Theme.of(context).textTheme.titleSmall,
            ),
            const SizedBox(height: 8),
            Center(
              child: Container(
                padding: const EdgeInsetsDirectional.all(8),
                decoration: BoxDecoration(
                  color: whiteColor,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: greyColor.shade300),
                ),
                child: CustomImageWidget(
                  url: manual.qrCodeUrl!,
                  width: 150,
                  height: 150,
                  boxFit: BoxFit.contain,
                ),
              ),
            ),
            const SizedBox(height: 12),
          ],
          if (manual.requiresReferenceNumber) ...[
            CustomTextContainer(
              textKey: paymentReferenceNumberKey,
              style: Theme.of(context).textTheme.titleSmall,
            ),
            const SizedBox(height: 6),
            TextField(
              controller: _referenceController,
              onChanged: (val) => cartCubit.setManualReferenceNumber(val),
              decoration: InputDecoration(
                hintText: context
                    .read<SettingsAndLanguagesCubit>()
                    .getTranslatedValue(labelKey: enterPaymentReferenceKey),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(borderRadius),
                ),
                contentPadding: const EdgeInsetsDirectional.symmetric(
                  horizontal: 12,
                  vertical: 10,
                ),
              ),
            ),
            const SizedBox(height: 12),
          ],
          if (manual.requiresReceiptUpload) ...[
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () async {
                      final picked = await _imagePicker.pickImage(
                        source: ImageSource.gallery,
                        imageQuality: 85,
                      );
                      if (picked != null && mounted) {
                        cartCubit.setManualReceiptPath(picked.path);
                        setState(() {});
                      }
                    },
                    icon: const Icon(Icons.upload_file_outlined),
                    label: CustomTextContainer(
                      textKey: uploadPaymentReceiptKey,
                    ),
                  ),
                ),
              ],
            ),
            if (checkout.manualReceiptPath != null &&
                checkout.manualReceiptPath!.isNotEmpty) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(6),
                    child: Image.file(
                      File(checkout.manualReceiptPath!),
                      width: 48,
                      height: 48,
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) =>
                          const Icon(Icons.receipt_long_outlined),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: CustomTextContainer(
                      textKey: receiptUploadedKey,
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: successStatusColor,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close, size: 18),
                    onPressed: () {
                      cartCubit.setManualReceiptPath(null);
                      setState(() {});
                    },
                  ),
                ],
              ),
            ],
          ],
        ],
      ),
    );
  }

  IconButton buildClipboard(String value) {
    return IconButton(
      visualDensity: const VisualDensity(horizontal: -4, vertical: -4),
      iconSize: 16,
      onPressed: () {
        Clipboard.setData(ClipboardData(text: value));
      },
      icon: Icon(Icons.copy),
    );
  }

  buildListTile(String title, String value) {
    return Row(
      crossAxisAlignment: .start,
      children: <Widget>[
        CustomTextContainer(
          textKey: title,
          style: Theme.of(
            context,
          ).textTheme.bodyMedium!.copyWith(fontWeight: FontWeight.bold),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: CustomTextContainer(
            textKey: value,
            style: Theme.of(context).textTheme.bodyMedium,
            maxLines: null,
            overflow: TextOverflow.visible,
          ),
        ),
      ],
    );
  }

  Widget _buildLeadingOrTrailingBadge(PaymentModel paymentMethod) {
    if (paymentMethod.name == tabbyGatewayKey) {
      return Container(
        padding: const EdgeInsetsDirectional.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(
          color: emeraldColor.withValues(alpha: 0.16),
          borderRadius: BorderRadius.circular(6),
          border: Border.all(color: emeraldColor.withValues(alpha: 0.6)),
        ),
        child: Text(
          'tabby',
          style: TextStyle(
            fontWeight: FontWeight.bold,
            color: primaryColor,
            fontSize: 12,
          ),
        ),
      );
    }
    if (paymentMethod.name == tamaraGatewayKey) {
      return Container(
        padding: const EdgeInsetsDirectional.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(
          color: goldColor.withValues(alpha: 0.25),
          borderRadius: BorderRadius.circular(6),
          border: Border.all(color: goldColor),
        ),
        child: Text(
          'tamara',
          style: TextStyle(
            fontWeight: FontWeight.bold,
            color: secondaryColor,
            fontSize: 12,
          ),
        ),
      );
    }
    if (paymentMethod.isManual) {
      final url = paymentMethod.image ?? '';
      if (url.startsWith('http')) {
        return CustomImageWidget(
          url: url,
          width: 32,
          height: 24,
          boxFit: BoxFit.contain,
        );
      }
      return Icon(
        Icons.account_balance_wallet_outlined,
        color: Theme.of(context).colorScheme.primary,
      );
    }
    if ((paymentMethod.image ?? '').isNotEmpty) {
      return Utils.setSvgImage(paymentMethod.image!);
    }
    return Icon(
      Icons.payment_outlined,
      color: Theme.of(context).colorScheme.primary,
    );
  }

  Widget buildPaymentMethodItem({required PaymentModel paymentMethod}) {
    return Material(
      child: ListTile(
        visualDensity: const VisualDensity(horizontal: -4, vertical: -2),
        tileColor: Theme.of(context).colorScheme.primaryContainer,
        contentPadding: const EdgeInsetsDirectional.symmetric(horizontal: 8),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(borderRadius),
          side: BorderSide(
            color: Theme.of(context).inputDecorationTheme.iconColor!,
          ),
        ),
        title: CustomTextContainer(
          textKey: paymentMethod.displayTitle,
        ),
        subtitle: paymentMethod.subtitle != null
            ? CustomTextContainer(
                textKey: paymentMethod.subtitle!,
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: Theme.of(context)
                      .colorScheme
                      .secondary
                      .withValues(alpha: 0.72),
                ),
              )
            : null,
        leading: RadioGroup<String?>(
          groupValue: _selectedPaymentMethod != null
              ? _selectedPaymentMethod!.name
              : null,
          onChanged: (value) {
            changeSelection(paymentMethod);
          },
          child: Column(
            children: <Widget>[Radio<String?>(value: paymentMethod.name)],
          ),
        ),
        trailing: _buildLeadingOrTrailingBadge(paymentMethod),
        onTap: () {
          changeSelection(paymentMethod);
        },
      ),
    );
  }

  changeSelection(PaymentModel paymentMethod) {
    if (context.read<GetUserCartCubit>().getCheckoutState().useWalletBalance ==
        true) {
      context.read<GetUserCartCubit>().useWalletBalance(false, 0);
    }
    setState(() {
      _selectedPaymentMethod = paymentMethod;
    });
    widget.paymentMethodCubit.setPaymentMethod(paymentMethod);
    widget.onPaymentMethodChanged?.call(paymentMethod);
  }

  // Helper to parse simple HTML tags from notes (very basic)
  List<Widget> _parseHtmlString(String html) {
    final lines = html
        .replaceAll('<br>', '\n')
        .split(RegExp(r'<\/p>|<li>|<ul>|<\/ul>|<\/li>|<p>|<a [^>]+>|<\/a>'));
    return lines
        .map((line) => line.trim())
        .where((line) => line.isNotEmpty)
        .map(
          (line) => Padding(
            padding: const .only(bottom: 2.0),
            child: Text(line, style: const TextStyle(fontSize: 14)),
          ),
        )
        .toList();
  }
}

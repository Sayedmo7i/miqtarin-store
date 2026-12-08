import 'dart:io';

import 'package:eshop_plus/commons/blocs/settingsAndLanguagesCubit.dart';
import 'package:eshop_plus/commons/blocs/userDetailsCubit.dart';
import 'package:eshop_plus/commons/widgets/customCircularProgressIndicator.dart';
import 'package:eshop_plus/commons/widgets/customImageWidget.dart';
import 'package:eshop_plus/commons/widgets/customTextContainer.dart';
import 'package:eshop_plus/commons/widgets/error_screen.dart';
import 'package:eshop_plus/core/constants/appConstants.dart';
import 'package:eshop_plus/core/constants/themeConstants.dart';
import 'package:eshop_plus/core/localization/labelKeys.dart';
import 'package:eshop_plus/core/theme/colors.dart';
import 'package:eshop_plus/ui/cart/blocs/getUserCart.dart';
import 'package:eshop_plus/ui/cart/models/cart.dart';
import 'package:eshop_plus/ui/cart/models/deliverabilityResponse.dart';
import 'package:eshop_plus/ui/profile/transaction/blocs/getPaymentMethodCubit.dart';
import 'package:eshop_plus/ui/profile/transaction/models/paymentMethod.dart';
import 'package:eshop_plus/ui/profile/transaction/widgets/paymentMethodList.dart';
import 'package:eshop_plus/utils/designConfig.dart';
import 'package:eshop_plus/utils/utils.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get/get.dart';
import 'package:image_picker/image_picker.dart';
import 'package:razorpay_flutter/razorpay_flutter.dart';

class SelectPaymentScreen extends StatefulWidget {
  final PaymentModel? selectedPaymentMethod;
  final PaymentMethodCubit paymentMethodCubit;
  final UserDetailsCubit userDetailsCubit;
  final DeliverabilityResponse? deliverabilityData;
  const SelectPaymentScreen({
    Key? key,
    required this.selectedPaymentMethod,
    required this.paymentMethodCubit,
    required this.userDetailsCubit,
    this.deliverabilityData,
  }) : super(key: key);

  @override
  _SelectPaymentScreenState createState() => _SelectPaymentScreenState();
}

class _SelectPaymentScreenState extends State<SelectPaymentScreen> {
  late Razorpay _razorpay;
  bool _isWalletPayment = false;
  bool _isCodSelected = false;
  final ImagePicker _imagePicker = ImagePicker();
  final Map<int, TextEditingController> _splitRefControllers = {};

  @override
  void initState() {
    super.initState();

    Future.delayed(Duration.zero, () {
      if (mounted) {
        final checkout = context.read<GetUserCartCubit>().getCheckoutState();
        _isWalletPayment = checkout.useWalletBalance;
        _isCodSelected =
            checkout.selectedPaymentMethod?.canonicalCode == codKey;
        setState(() {});
      }
    });
    _razorpay = Razorpay();
    _razorpay.on(Razorpay.EVENT_PAYMENT_SUCCESS, _handlePaymentSuccess);
    _razorpay.on(Razorpay.EVENT_PAYMENT_ERROR, _handlePaymentError);
    _razorpay.on(Razorpay.EVENT_EXTERNAL_WALLET, _handleExternalWallet);
  }

  @override
  void dispose() {
    for (final c in _splitRefControllers.values) {
      c.dispose();
    }
    super.dispose();
  }

  TextEditingController _refControllerForGroup(int groupIndex, String? initial) {
    return _splitRefControllers.putIfAbsent(
      groupIndex,
      () => TextEditingController(text: initial ?? ''),
    );
  }

  CartAnalysis? _resolveCartAnalysis(
    Cart cart,
    PaymentMethodFetchSuccess? paymentState,
  ) {
    if (cart.cartAnalysis != null) return cart.cartAnalysis;
    final raw = paymentState?.paymentSettings?.cartAnalysisRaw;
    if (raw != null && raw.isNotEmpty) {
      return CartAnalysis.fromJson(raw);
    }
    return null;
  }

  List<PaymentModel> _filterMethodsForCodes(
    List<PaymentModel> all,
    List<String> allowedCodes, {
    bool codAllowed = true,
  }) {
    final normalizedAllowed =
        allowedCodes.map((e) => e.trim().toLowerCase()).toSet();
    final filtered = all.where((m) {
      final code = m.canonicalCode;
      if (!codAllowed && code == codKey) return false;
      if (normalizedAllowed.isNotEmpty && !normalizedAllowed.contains(code)) {
        return false;
      }
      return true;
    }).toList();
    return filtered;
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: () async {
        context.read<UserDetailsCubit>().fetchUserDetails(
          params: Utils.getParamsForVerifyUser(context),
        );
        context.read<PaymentMethodCubit>().fetchPaymentMethods();
      },
      child: BlocConsumer<UserDetailsCubit, UserDetailsState>(
        bloc: widget.userDetailsCubit,
        listener: (context, state) {},
        builder: (context, state) {
          final cartCubit = context.read<GetUserCartCubit>();
          final cart = cartCubit.getCartDetail();
          final checkout = cartCubit.getCheckoutState();

          return ListView(
            children: [
              if (state is UserDetailsFetchInProgress)
                CustomCircularProgressIndicator(
                  indicatorColor: Theme.of(context).colorScheme.primary,
                )
              else
                Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(8),
                    color: Theme.of(context).colorScheme.primaryContainer,
                  ),
                  margin: const EdgeInsetsDirectional.symmetric(
                    vertical: 12,
                    horizontal: appContentHorizontalPadding,
                  ),
                  padding: const EdgeInsetsDirectional.symmetric(
                    vertical: appContentHorizontalPadding,
                    horizontal: 8,
                  ),
                  child: Column(
                    crossAxisAlignment: .start,
                    children: <Widget>[
                      CustomTextContainer(
                        textKey: walletBalanceKey,
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      DesignConfig.defaultHeightSizedBox,
                      BlocListener<GetUserCartCubit, GetUserCartState>(
                        listener: (context, state) {
                          if (state is GetUserCartFetchSuccess) {
                            _isWalletPayment = context
                                .read<GetUserCartCubit>()
                                .getCheckoutState()
                                .useWalletBalance;
                          }
                        },
                        child: Material(
                          child: ListTile(
                            visualDensity: const VisualDensity(
                              horizontal: -4,
                              vertical: -2,
                            ),
                            tileColor: Theme.of(
                              context,
                            ).colorScheme.primaryContainer,
                            contentPadding:
                                const EdgeInsetsDirectional.symmetric(
                                  horizontal: 16,
                                ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(borderRadius),
                              side: BorderSide(
                                color: Theme.of(
                                  context,
                                ).inputDecorationTheme.iconColor!,
                              ),
                            ),
                            title: CustomTextContainer(
                              textKey:
                                  '${context.read<SettingsAndLanguagesCubit>().getTranslatedValue(labelKey: availableBalanceKey)} : ${Utils.priceWithCurrencySymbol(price: context.read<UserDetailsCubit>().getuserDetails().balance ?? 0, context: context)}',
                            ),
                            leading: Container(
                              width: 18.0,
                              height: 18.0,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                border: Border.all(
                                  color: _isWalletPayment
                                      ? Theme.of(context).colorScheme.primary
                                      : Theme.of(context).colorScheme.secondary,
                                  width: 2,
                                ),
                              ),
                              padding: const EdgeInsetsDirectional.all(2.0),
                              child: _isWalletPayment
                                  ? Container(
                                      decoration: BoxDecoration(
                                        color: Theme.of(
                                          context,
                                        ).colorScheme.primary,
                                        shape: BoxShape.circle,
                                      ),
                                    )
                                  : const SizedBox(),
                            ),
                            onTap: changeSelection,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              BlocBuilder<PaymentMethodCubit, PaymentMethodState>(
                bloc: context.read<PaymentMethodCubit>(),
                builder: (context, paymentState) {
                  if (paymentState is PaymentMethodFetchSuccess) {
                    if (paymentState.paymentMethods.isEmpty) {
                      return Center(
                        child: CustomTextContainer(
                          textKey: paymentMethodsAreNotAvailableKey,
                        ),
                      );
                    }

                    final analysis = _resolveCartAnalysis(cart, paymentState);

                    if (analysis != null &&
                        analysis.requiresSplit &&
                        analysis.groups.isNotEmpty) {
                      return _buildSplitCheckoutSection(
                        context,
                        analysis,
                        paymentState.paymentMethods,
                        checkout,
                      );
                    }

                    final filteredMethods = analysis != null
                        ? _filterMethodsForCodes(
                            paymentState.paymentMethods,
                            analysis.allowedPaymentMethods,
                            codAllowed:
                                analysis.codAllowed && !analysis.onlineOnly,
                          )
                        : paymentState.paymentMethods;

                    final effectiveMethods = filteredMethods.isNotEmpty
                        ? filteredMethods
                        : paymentState.paymentMethods;

                    final currentSelected = checkout.selectedPaymentMethod;
                    if (currentSelected != null &&
                        effectiveMethods.every(
                          (m) => m.name != currentSelected.name,
                        ) &&
                        !checkout.useWalletBalance &&
                        effectiveMethods.isNotEmpty) {
                      WidgetsBinding.instance.addPostFrameCallback((_) {
                        if (mounted) {
                          widget.paymentMethodCubit.setPaymentMethod(
                            effectiveMethods.first,
                          );
                          cartCubit.changePaymantMethod(effectiveMethods.first);
                        }
                      });
                    }

                    final isCodSelected =
                        checkout.selectedPaymentMethod?.canonicalCode == codKey;
                    final showDepositSelector =
                        isCodSelected &&
                        analysis != null &&
                        analysis.requiresDeposit &&
                        analysis.totalDepositAmount > 0;

                    return Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (analysis != null && analysis.onlineOnly)
                          _buildInfoNoticeBanner(
                            icon: Icons.verified_user_outlined,
                            color: primaryColor,
                            textKey: onlineOnlyProductNoteKey,
                          ),
                        Padding(
                          padding: const EdgeInsetsDirectional.symmetric(
                            vertical: 8,
                            horizontal: 8,
                          ),
                          child: PaymentMethodList(
                            paymentMethods: effectiveMethods,
                            paymentMethodCubit: context
                                .read<PaymentMethodCubit>(),
                            orderAmount: cart.overallAmount,
                            onPaymentMethodChanged: _onPaymentMethodChanged,
                          ),
                        ),
                        if (showDepositSelector)
                          _buildCodDepositCard(
                            context: context,
                            depositAmount: analysis.totalDepositAmount,
                            totalAmount: cart.overallAmount ?? 0.0,
                            notes: analysis.depositNotes,
                            allMethods: paymentState.paymentMethods,
                            selectedGateway: checkout.depositGateway,
                            onGatewaySelected: (gw) {
                              cartCubit.setDepositGateway(gw);
                              setState(() {});
                            },
                          ),
                      ],
                    );
                  }
                  if (paymentState is PaymentMethodFetchFailure) {
                    return ErrorScreen(
                      text: paymentState.errorMessage,
                      onPressed: () {
                        context
                            .read<PaymentMethodCubit>()
                            .fetchPaymentMethods();
                      },
                    );
                  }

                  return const SizedBox.shrink();
                },
              ),
              // COD Pricing Summary Widget
              if (widget.deliverabilityData != null &&
                  context
                      .read<SettingsAndLanguagesCubit>()
                      .isStandardShippingEnabled())
                _buildPricingSummary(),
            ],
          );
        },
      ),
    );
  }

  Widget _buildInfoNoticeBanner({
    required IconData icon,
    required Color color,
    required String textKey,
    String? bodyText,
  }) {
    return Container(
      margin: const EdgeInsetsDirectional.symmetric(
        horizontal: appContentHorizontalPadding,
        vertical: 6,
      ),
      padding: const EdgeInsetsDirectional.all(12),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(color: color.withValues(alpha: 0.35)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                CustomTextContainer(
                  textKey: textKey,
                  style: Theme.of(context).textTheme.titleSmall?.copyWith(
                    color: color,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                if (bodyText != null && bodyText.trim().isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(
                    bodyText,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCodDepositCard({
    required BuildContext context,
    required double depositAmount,
    required double totalAmount,
    required List<String> notes,
    required List<PaymentModel> allMethods,
    required String? selectedGateway,
    required ValueChanged<String> onGatewaySelected,
    bool compactMargin = false,
  }) {
    final onlineMethods = allMethods.where((m) => m.isOnlineGateway).toList();
    final remaining = (totalAmount - depositAmount) > 0
        ? totalAmount - depositAmount
        : 0.0;

    return Container(
      margin: EdgeInsetsDirectional.symmetric(
        horizontal: compactMargin ? 0 : appContentHorizontalPadding,
        vertical: 8,
      ),
      padding: const EdgeInsetsDirectional.all(12),
      decoration: BoxDecoration(
        color: goldColor.withValues(alpha: 0.16),
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(color: goldColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.payments_outlined, color: secondaryColor, size: 20),
              const SizedBox(width: 8),
              Expanded(
                child: CustomTextContainer(
                  textKey: depositRequiredNoticeKey,
                  style: Theme.of(context).textTheme.titleSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              CustomTextContainer(
                textKey: selectDepositGatewayKey,
                style: Theme.of(context).textTheme.bodySmall,
              ),
              Text(
                Utils.priceWithCurrencySymbol(
                  price: depositAmount,
                  context: context,
                ),
                style: Theme.of(context).textTheme.titleSmall?.copyWith(
                  color: primaryColor,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              CustomTextContainer(
                textKey: remainingOnDeliveryKey,
                style: Theme.of(context).textTheme.bodySmall,
              ),
              Text(
                Utils.priceWithCurrencySymbol(
                  price: remaining,
                  context: context,
                ),
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          if (notes.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              notes.join(' • '),
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ],
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: onlineMethods.map((gateway) {
              final code = gateway.canonicalCode;
              final isSelected = selectedGateway == code;
              return ChoiceChip(
                label: Text(
                  context
                      .read<SettingsAndLanguagesCubit>()
                      .getTranslatedValue(labelKey: gateway.displayTitle),
                ),
                selected: isSelected,
                selectedColor: primaryColor.withValues(alpha: 0.18),
                onSelected: (_) => onGatewaySelected(code),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  Widget _buildSplitCheckoutSection(
    BuildContext context,
    CartAnalysis analysis,
    List<PaymentModel> allMethods,
    CartCheckoutState checkout,
  ) {
    final cartCubit = context.read<GetUserCartCubit>();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildInfoNoticeBanner(
          icon: Icons.call_split_rounded,
          color: infoColor,
          textKey: cartSplitNoticeTitleKey,
          bodyText: analysis.splitNotice,
        ),
        ...analysis.groups.map((group) {
          final allowedForGroup = _filterMethodsForCodes(
            allMethods,
            group.allowedPaymentMethods,
            codAllowed: group.codAllowed && !group.onlineOnly,
          );
          final methods =
              allowedForGroup.isNotEmpty ? allowedForGroup : allMethods;

          String? selectedCode = checkout.splitPaymentMethods[group.groupIndex];
          if ((selectedCode == null || selectedCode.isEmpty) &&
              methods.isNotEmpty) {
            selectedCode = methods.any(
              (m) => m.canonicalCode == group.defaultPaymentMethod,
            )
                ? group.defaultPaymentMethod
                : methods.first.canonicalCode;
            checkout.splitPaymentMethods[group.groupIndex] = selectedCode;
          }

          final selectedModel = methods.firstWhereOrNull(
            (m) => m.canonicalCode == selectedCode,
          );

          return Container(
            margin: const EdgeInsetsDirectional.symmetric(
              horizontal: appContentHorizontalPadding,
              vertical: 6,
            ),
            padding: const EdgeInsetsDirectional.all(12),
            decoration: BoxDecoration(
              color: Theme.of(context).colorScheme.primaryContainer,
              borderRadius: BorderRadius.circular(borderRadius),
              border: Border.all(
                color: Theme.of(
                  context,
                ).colorScheme.primary.withValues(alpha: 0.2),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsetsDirectional.symmetric(
                        horizontal: 8,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: primaryColor.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        '#${group.groupIndex}',
                        style: TextStyle(
                          color: primaryColor,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        group.label.isNotEmpty
                            ? group.label
                            : context
                                .read<SettingsAndLanguagesCubit>()
                                .getTranslatedValue(
                                  labelKey: shipmentPaymentMethodKey,
                                ),
                        style: Theme.of(context).textTheme.titleSmall?.copyWith(
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    Text(
                      Utils.priceWithCurrencySymbol(
                        price: group.subtotal,
                        context: context,
                      ),
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                        color: primaryColor,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                ...group.items.map(
                  (item) => Padding(
                    padding: const EdgeInsetsDirectional.only(bottom: 4),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            '${item.name} × ${item.quantity}',
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                        ),
                        Text(
                          Utils.priceWithCurrencySymbol(
                            price: item.lineTotal,
                            context: context,
                          ),
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      ],
                    ),
                  ),
                ),
                const Divider(height: 16),
                CustomTextContainer(
                  textKey: shipmentPaymentMethodKey,
                  style: Theme.of(context).textTheme.labelLarge,
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: methods.map((m) {
                    final code = m.canonicalCode;
                    final isSelected = selectedCode == code;
                    return ChoiceChip(
                      label: Text(
                        context
                            .read<SettingsAndLanguagesCubit>()
                            .getTranslatedValue(labelKey: m.displayTitle),
                      ),
                      selected: isSelected,
                      selectedColor: primaryColor.withValues(alpha: 0.18),
                      onSelected: (_) {
                        cartCubit.setSplitPaymentMethod(group.groupIndex, code);
                        setState(() {});
                      },
                    );
                  }).toList(),
                ),
                if (selectedCode == codKey &&
                    group.requiresDeposit &&
                    group.depositAmount > 0)
                  _buildCodDepositCard(
                    context: context,
                    depositAmount: group.depositAmount,
                    totalAmount: group.subtotal,
                    notes: group.depositNotes,
                    allMethods: allMethods,
                    selectedGateway:
                        checkout.splitDepositGateways[group.groupIndex],
                    onGatewaySelected: (gw) {
                      cartCubit.setSplitDepositGateway(group.groupIndex, gw);
                      setState(() {});
                    },
                    compactMargin: true,
                  ),
                if (selectedModel != null &&
                    selectedModel.isManual &&
                    selectedModel.manualMethod != null)
                  _buildSplitManualProofSection(
                    group.groupIndex,
                    selectedModel.manualMethod!,
                    checkout,
                  ),
              ],
            ),
          );
        }),
      ],
    );
  }

  Widget _buildSplitManualProofSection(
    int groupIndex,
    ManualPaymentMethodModel manual,
    CartCheckoutState checkout,
  ) {
    final cartCubit = context.read<GetUserCartCubit>();
    final instructions =
        manual.instructions ?? manual.instructionsEn ?? manual.instructionsAr ?? '';
    final refController = _refControllerForGroup(
      groupIndex,
      checkout.splitManualReferences[groupIndex],
    );
    final receiptPath = checkout.splitManualReceipts[groupIndex];

    return Container(
      width: double.infinity,
      margin: const EdgeInsetsDirectional.only(top: 10),
      padding: const EdgeInsetsDirectional.all(10),
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.surface,
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(color: primaryColor.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (instructions.trim().isNotEmpty) ...[
            Text(instructions, style: Theme.of(context).textTheme.bodySmall),
            const SizedBox(height: 8),
          ],
          if (manual.qrCodeUrl != null && manual.qrCodeUrl!.isNotEmpty) ...[
            Center(
              child: CustomImageWidget(
                url: manual.qrCodeUrl!,
                width: 120,
                height: 120,
                boxFit: BoxFit.contain,
              ),
            ),
            const SizedBox(height: 8),
          ],
          if (manual.requiresReferenceNumber) ...[
            TextField(
              controller: refController,
              onChanged: (v) => cartCubit.setSplitManualReference(groupIndex, v),
              decoration: InputDecoration(
                labelText: context
                    .read<SettingsAndLanguagesCubit>()
                    .getTranslatedValue(labelKey: paymentReferenceNumberKey),
                hintText: context
                    .read<SettingsAndLanguagesCubit>()
                    .getTranslatedValue(labelKey: enterPaymentReferenceKey),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(borderRadius),
                ),
                contentPadding: const EdgeInsetsDirectional.symmetric(
                  horizontal: 10,
                  vertical: 8,
                ),
              ),
            ),
            const SizedBox(height: 8),
          ],
          if (manual.requiresReceiptUpload) ...[
            OutlinedButton.icon(
              onPressed: () async {
                final picked = await _imagePicker.pickImage(
                  source: ImageSource.gallery,
                  imageQuality: 85,
                );
                if (picked != null && mounted) {
                  cartCubit.setSplitManualReceipt(groupIndex, picked.path);
                  setState(() {});
                }
              },
              icon: const Icon(Icons.upload_file_outlined),
              label: CustomTextContainer(textKey: uploadPaymentReceiptKey),
            ),
            if (receiptPath != null && receiptPath.isNotEmpty) ...[
              const SizedBox(height: 6),
              Row(
                children: [
                  Image.file(
                    File(receiptPath),
                    width: 40,
                    height: 40,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) =>
                        const Icon(Icons.receipt_long_outlined),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: CustomTextContainer(
                      textKey: receiptUploadedKey,
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: successStatusColor,
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ],
      ),
    );
  }

  void _onPaymentMethodChanged(PaymentModel paymentMethod) {
    final isCod = paymentMethod.canonicalCode == codKey;
    setState(() {
      _isCodSelected = isCod;
    });

    // Update cart with COD or non-COD values based on selection
    if (widget.deliverabilityData != null &&
        context
            .read<SettingsAndLanguagesCubit>()
            .isStandardShippingEnabled()) {
      final cart = context.read<GetUserCartCubit>().getCartDetail();

      if (isCod) {
        if (widget.deliverabilityData!.deliveryChargeWithCod != null) {
          cart.deliveryCharge =
              widget.deliverabilityData!.deliveryChargeWithCod;
        }
        if (widget.deliverabilityData!.finalTotalWithCod != null) {
          cart.overallAmount = widget.deliverabilityData!.finalTotalWithCod;
          cart.originalOverallAmount =
              widget.deliverabilityData!.finalTotalWithCod;
        }
      } else {
        if (widget.deliverabilityData!.deliveryChargeWithoutCod != null) {
          cart.deliveryCharge =
              widget.deliverabilityData!.deliveryChargeWithoutCod;
        }
        if (widget.deliverabilityData!.finalTotalWithoutCod != null) {
          cart.overallAmount = widget.deliverabilityData!.finalTotalWithoutCod;
          cart.originalOverallAmount =
              widget.deliverabilityData!.finalTotalWithoutCod;
        }
      }
    }

    // Update selected payment method in cart
    context.read<GetUserCartCubit>().changePaymantMethod(paymentMethod);
  }

  Widget _buildPricingSummary() {
    final deliverabilityData = widget.deliverabilityData!;
    final deliveryCharge = _isCodSelected
        ? deliverabilityData.deliveryChargeWithCod
        : deliverabilityData.deliveryChargeWithoutCod;
    final finalTotal = _isCodSelected
        ? deliverabilityData.finalTotalWithCod
        : deliverabilityData.finalTotalWithoutCod;
    final codExtraCharge = deliverabilityData.codExtraCharge;

    return Container(
      margin: const EdgeInsetsDirectional.symmetric(
        vertical: 12,
        horizontal: appContentHorizontalPadding,
      ),
      padding: const EdgeInsetsDirectional.all(12),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(8),
        color: Theme.of(context).colorScheme.primaryContainer,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          CustomTextContainer(
            textKey: orderSummaryKey,
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const Divider(height: 16, thickness: 0.5),

          // Cart Subtotal
          _buildPriceRow(
            itemTotalKey,
            Utils.priceWithCurrencySymbol(
              price: deliverabilityData.cartSubtotal ?? 0,
              context: context,
            ),
          ),

          // Delivery Charge
          _buildPriceRow(
            deliveryChargesKey,
            '+${Utils.priceWithCurrencySymbol(price: deliveryCharge ?? 0, context: context)}',
          ),

          // // COD Extra Charge (only show when COD is selected)
          // if (_isCodSelected &&
          //     codExtraCharge != null &&
          //     codExtraCharge > 0) ...[
          //   _buildPriceRow(
          //     context.read<SettingsAndLanguagesCubit>().getTranslatedValue(
          //       labelKey: codExtraChargeKey,
          //     ),
          //     '+${Utils.priceWithCurrencySymbol(price: codExtraCharge, context: context)}',
          //     valueColor: warningColor,
          //   ),
          // ],
          const Divider(height: 16, thickness: 0.5),

          // Final Total
          _buildPriceRow(
            totalAmountKey,
            Utils.priceWithCurrencySymbol(
              price: finalTotal ?? 0,
              context: context,
            ),
            isBold: true,
          ),

          // COD Extra Charge Note
          if (_isCodSelected && codExtraCharge != null && codExtraCharge > 0)
            Container(
              margin: const EdgeInsetsDirectional.only(top: 12),
              padding: const EdgeInsetsDirectional.all(10),
              decoration: BoxDecoration(
                color: blueColor.withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(6),
                border: Border.all(color: blueColor.withValues(alpha: 0.5)),
              ),
              child: Row(
                children: [
                  Icon(Icons.info_outline, color: blueColor, size: 18),
                  const SizedBox(width: 8),
                  Expanded(
                    child: CustomTextContainer(
                      textKey:
                          '${context.read<SettingsAndLanguagesCubit>().getTranslatedValue(labelKey: codExtraChargeKey)}: ${Utils.priceWithCurrencySymbol(price: codExtraCharge, context: context)}',
                      style: Theme.of(
                        context,
                      ).textTheme.bodySmall?.copyWith(color: blueColor),
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildPriceRow(
    String label,
    String value, {
    bool isBold = false,
    Color? valueColor,
  }) {
    return Padding(
      padding: const EdgeInsetsDirectional.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          CustomTextContainer(
            textKey: label,
            style: isBold
                ? Theme.of(context).textTheme.titleSmall
                : Theme.of(context).textTheme.bodyMedium?.copyWith(
                    color: Theme.of(
                      context,
                    ).colorScheme.secondary.withValues(alpha: 0.8),
                  ),
          ),
          Text(
            value,
            style: isBold
                ? Theme.of(context).textTheme.titleSmall
                : Theme.of(context).textTheme.bodyMedium?.copyWith(
                    color:
                        valueColor ??
                        Theme.of(
                          context,
                        ).colorScheme.secondary.withValues(alpha: 0.8),
                  ),
          ),
        ],
      ),
    );
  }

  changeSelection() {
    if (context.read<UserDetailsCubit>().getuserDetails().balance! >=
        context.read<GetUserCartCubit>().getCartDetail().overallAmount!) {
      setState(() {
        _isWalletPayment = true;
        _isCodSelected = false;
        Cart cart = context.read<GetUserCartCubit>().getCartDetail();
        if (widget.deliverabilityData != null) {
          cart.deliveryCharge =
              widget.deliverabilityData?.deliveryChargeWithoutCod;
        }
        if (widget.deliverabilityData != null) {
          cart.overallAmount = widget.deliverabilityData?.finalTotalWithoutCod;
          cart.originalOverallAmount =
              widget.deliverabilityData?.finalTotalWithoutCod;
        }
        context.read<GetUserCartCubit>().useWalletBalance(
          _isWalletPayment,
          context.read<UserDetailsCubit>().getuserDetails().balance ?? 0,
        );
        if (_isWalletPayment) {
          if (context.read<GetUserCartCubit>().state
                  is GetUserCartFetchSuccess &&
              context.read<GetUserCartCubit>().getCheckoutState().selectedPaymentMethod == null) {
            if (context.read<PaymentMethodCubit>().state
                is PaymentMethodFetchSuccess) {
              (context.read<PaymentMethodCubit>().state
                      as PaymentMethodFetchSuccess)
                  .paymentMethods
                  .forEach((element) => element.isSelected = false);
            }
          }
        } else {
          // if user deselected wallet payment method then select first payment method
          if (context.read<PaymentMethodCubit>().state
              is PaymentMethodFetchSuccess) {
            context.read<GetUserCartCubit>().changePaymantMethod(
              (context.read<PaymentMethodCubit>().state
                      as PaymentMethodFetchSuccess)
                  .paymentMethods
                  .first,
            );
            (context.read<PaymentMethodCubit>().state
                        as PaymentMethodFetchSuccess)
                    .paymentMethods
                    .first
                    .isSelected =
                true;
          }
        }
        setState(() {});
      });
    } else {
      Utils.showSnackBar(
        message: insufficientWalletBalanceKey,
        context: context,
      );
    }
  }

  void _handlePaymentSuccess(PaymentSuccessResponse response) async {
    Utils.showSnackBar(message: transactionSuccessfulKey, context: context);
    Navigator.pop(context, response);
  }

  void _handlePaymentError(PaymentFailureResponse response) {
    Utils.showSnackBar(message: defaultErrorMessageKey, context: context);
    Navigator.pop(context, response);
  }

  void _handleExternalWallet(ExternalWalletResponse response) {}
}

import 'package:eshop_plus/core/constants/appAssets.dart';
import 'package:eshop_plus/core/constants/themeConstants.dart';
import 'package:eshop_plus/core/routes/routes.dart';
import 'package:eshop_plus/commons/blocs/settingsAndLanguagesCubit.dart';
import 'package:eshop_plus/ui/profile/orders/models/order.dart';
import 'package:eshop_plus/ui/mainScreen.dart';
import 'package:eshop_plus/commons/widgets/customRoundedButton.dart';
import 'package:eshop_plus/commons/widgets/customTextButton.dart';
import 'package:eshop_plus/commons/widgets/customTextContainer.dart';
import 'package:eshop_plus/utils/designConfig.dart';
import 'package:eshop_plus/core/localization/labelKeys.dart';
import 'package:eshop_plus/utils/utils.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get/get.dart';
import 'package:lottie/lottie.dart';

class OrderConfirmScreen extends StatefulWidget {
  final String orderId;
  final int storeId;
  final bool isSplitOrder;
  final String? splitGroupId;
  final String? splitNotice;
  final List<int> orderIds;

  const OrderConfirmScreen({
    Key? key,
    required this.orderId,
    required this.storeId,
    this.isSplitOrder = false,
    this.splitGroupId,
    this.splitNotice,
    this.orderIds = const [],
  }) : super(key: key);

  static Widget getRouteInstance() {
    final args = (Get.arguments as Map<String, dynamic>?) ?? {};
    final rawIds = args['orderIds'];
    final parsedIds = rawIds is List
        ? rawIds
            .map((e) => int.tryParse(e.toString()))
            .whereType<int>()
            .toList()
        : <int>[];
    return OrderConfirmScreen(
      orderId: (args['orderId'] ?? (parsedIds.isNotEmpty ? parsedIds.first : ''))
          .toString(),
      storeId: (args['storeId'] as int?) ?? 1,
      isSplitOrder: args['isSplitOrder'] == true || parsedIds.length > 1,
      splitGroupId: args['splitGroupId']?.toString(),
      splitNotice: args['splitNotice']?.toString(),
      orderIds: parsedIds,
    );
  }

  @override
  State<OrderConfirmScreen> createState() => _OrderConfirmScreenState();
}

class _OrderConfirmScreenState extends State<OrderConfirmScreen> {
  @override
  initState() {
    super.initState();
  }

  int get _primaryOrderId =>
      widget.orderIds.isNotEmpty
          ? widget.orderIds.first
          : (int.tryParse(widget.orderId) ?? 0);

  @override
  Widget build(BuildContext context) {
    final langs = context.read<SettingsAndLanguagesCubit>();
    final hasMultipleOrders =
        widget.isSplitOrder || widget.orderIds.length > 1;
    final idsDisplay = widget.orderIds.isNotEmpty
        ? widget.orderIds.map((id) => '#$id').join(', ')
        : widget.orderId;

    return PopScope(
      canPop: false,
      child: Scaffold(
        body: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsetsDirectional.all(
              appContentHorizontalPadding,
            ),
            child: Column(
              mainAxisAlignment: .center,
              children: <Widget>[
                Lottie.asset(
                  AppAssets.orderConfirmationAnimation,
                  width: 200,
                  height: 200,
                  repeat: false,
                ),
                const SizedBox(height: 24),
                CustomTextContainer(
                  textKey: hasMultipleOrders
                      ? splitOrdersCreatedKey
                      : orderConfirmedKey,
                  style: Theme.of(context).textTheme.titleLarge!.copyWith(
                    color: Theme.of(context).colorScheme.primary,
                  ),
                ),
                DesignConfig.smallHeightSizedBox,
                CustomTextContainer(
                  textKey:
                      (widget.splitNotice != null &&
                              widget.splitNotice!.trim().isNotEmpty)
                          ? widget.splitNotice!
                          : yourOrderWillDeliveredSoonKey,
                  style: Theme.of(context).textTheme.bodyLarge,
                  textAlign: .center,
                ),
                DesignConfig.defaultHeightSizedBox,
                if (widget.splitGroupId != null &&
                    widget.splitGroupId!.trim().isNotEmpty) ...[
                  CustomTextContainer(
                    textKey:
                        '${langs.getTranslatedValue(labelKey: splitGroupIdKey)} : ${widget.splitGroupId}',
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 6),
                ],
                CustomTextContainer(
                  textKey:
                      '${langs.getTranslatedValue(labelKey: orderIDKey)} : $idsDisplay',
                  style: Theme.of(context).textTheme.bodyLarge,
                  textAlign: .center,
                ),
                const SizedBox(height: 24),
                CustomRoundedButton(
                  widthPercentage: 1.0,
                  buttonTitle: trackYourOrderKey,
                  showBorder: false,
                  onTap: () => Utils.navigateToScreen(
                    context,
                    Routes.orderDetailsScreen,
                    arguments: {
                      'order': Order(id: _primaryOrderId),
                      'orderId': _primaryOrderId,
                      'storeId': widget.storeId,
                    },
                    replacePrevious: true,
                  ),
                ),
                DesignConfig.defaultHeightSizedBox,
                CustomTextButton(
                  buttonTextKey: backToHomeKey,
                  textStyle: Theme.of(context).textTheme.bodyLarge,
                  onTapButton: () {
                    mainScreenKey?.currentState!.refreshProducts();
                    mainScreenKey?.currentState?.changeCurrentIndex(0);
                    Get.until(
                      (route) => route.settings.name == Routes.mainScreen,
                    );
                  },
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

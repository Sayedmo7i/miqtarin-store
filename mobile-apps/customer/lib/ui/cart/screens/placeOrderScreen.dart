// ignore_for_file: use_build_context_synchronously

import 'dart:convert';

import 'package:dio/dio.dart' as dio;
import 'package:eshop_plus/commons/blocs/deliveryLocationCubit.dart';
import 'package:eshop_plus/commons/widgets/safeAreaWithBottomPadding.dart';
import 'package:eshop_plus/core/constants/hiveConstants.dart';
import 'package:eshop_plus/core/routes/routes.dart';
import 'package:eshop_plus/core/theme/colors.dart';
import 'package:eshop_plus/ui/cart/models/deliverabilityResponse.dart';

import 'package:eshop_plus/ui/profile/address/blocs/deleteAddressCubit.dart';
import 'package:eshop_plus/ui/profile/address/blocs/getAddressCubit.dart';
import 'package:eshop_plus/ui/cart/blocs/checkCartProductDelCubit.dart';
import 'package:eshop_plus/ui/cart/blocs/clearCartCubit.dart';
import 'package:eshop_plus/ui/cart/blocs/getUserCart.dart';
import 'package:eshop_plus/ui/cart/blocs/placeOrderCubit.dart';
import 'package:eshop_plus/ui/profile/orders/blocs/deleteOrderCubit.dart';
import 'package:eshop_plus/ui/profile/orders/blocs/updateOrderCubit.dart';
import 'package:eshop_plus/commons/blocs/settingsAndLanguagesCubit.dart';
import 'package:eshop_plus/ui/profile/transaction/blocs/addTransactionCubit.dart';
import 'package:eshop_plus/ui/profile/transaction/blocs/getPaymentMethodCubit.dart';
import 'package:eshop_plus/commons/blocs/userDetailsCubit.dart';
import 'package:eshop_plus/ui/profile/address/models/address.dart';
import 'package:eshop_plus/ui/cart/models/cart.dart';
import 'package:eshop_plus/ui/profile/transaction/models/paymentMethod.dart';
import 'package:eshop_plus/commons/product/models/product.dart';
import 'package:eshop_plus/ui/cart/repositories/cartRepository.dart';
import 'package:eshop_plus/ui/profile/transaction/repositories/transactionRepository.dart';
import 'package:eshop_plus/ui/cart/screens/selectPaymentScreen.dart';
import 'package:eshop_plus/ui/cart/widgets/customStepper.dart';
import 'package:eshop_plus/ui/cart/widgets/finalCartScreen.dart';
import 'package:eshop_plus/ui/profile/address/screens/myAddressScreen.dart';
import 'package:eshop_plus/commons/widgets/customAppbar.dart';
import 'package:eshop_plus/commons/widgets/customBottomButtonContainer.dart';
import 'package:eshop_plus/commons/widgets/customCircularProgressIndicator.dart';
import 'package:eshop_plus/commons/widgets/customDefaultContainer.dart';
import 'package:eshop_plus/commons/widgets/customRoundedButton.dart';
import 'package:eshop_plus/commons/widgets/customTextContainer.dart';
import 'package:eshop_plus/commons/widgets/customTextFieldContainer.dart';
import 'package:eshop_plus/commons/widgets/error_screen.dart';
import 'package:eshop_plus/commons/widgets/filterContainerForBottomSheet.dart';
import 'package:eshop_plus/ui/profile/transaction/widgets/stripeService.dart';

import 'package:eshop_plus/core/api/apiEndPoints.dart';
import 'package:eshop_plus/core/constants/appConstants.dart';
import 'package:eshop_plus/utils/designConfig.dart';
import 'package:eshop_plus/core/localization/labelKeys.dart';
import 'package:eshop_plus/utils/utils.dart';
import 'package:eshop_plus/utils/validator.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get/get.dart';
import 'package:hive/hive.dart';
import 'package:razorpay_flutter/razorpay_flutter.dart';

class PlaceOrderScreen extends StatefulWidget {
  final bool showAddressSelection;
  final int storeId;
  final CheckCartProductDeliverabilityCubit checkCartProductDeliverabilityCubit;
  const PlaceOrderScreen({
    Key? key,
    required this.showAddressSelection,
    required this.storeId,
    required this.checkCartProductDeliverabilityCubit,
  }) : super(key: key);
  static Widget getRouteInstance() => MultiBlocProvider(
    providers: [
      // we have taken provider of userdetailcubit separatrely here, so that calling user API wont recall all APIs of app
      BlocProvider(create: (context) => UserDetailsCubit()),
      BlocProvider(create: (context) => PlaceOrderCubit()),
      BlocProvider(create: (context) => ClearCartCubit()),
      BlocProvider(create: (context) => UpdateOrderCubit()),
      BlocProvider(create: (context) => AddTransactionCubit()),
      BlocProvider(create: (context) => DeleteOrderCubit()),
      BlocProvider(create: (context) => CheckCartProductDeliverabilityCubit()),
      BlocProvider(create: (context) => PaymentMethodCubit()),
    ],
    child: PlaceOrderScreen(
      showAddressSelection: Get.arguments['showAddressSelection'],
      storeId: Get.arguments['storeId'],
      checkCartProductDeliverabilityCubit:
          Get.arguments['checkCartProductDeliverabilityCubit'],
    ),
  );
  @override
  _PlaceOrderScreenState createState() => _PlaceOrderScreenState();
}

class _PlaceOrderScreenState extends State<PlaceOrderScreen> {
  int _currentStep = 1;
  int _stepLength = 3;
  bool _isLoading = false;
  String currentOrderID = '';
  PaymentModel? _selectedPaymentMethod;
  Address? _selectedAddress;
  Razorpay? _razorpay;
  bool _canPop = false;
  DeliverabilityResponse? deliverabilityResponse;
  bool isStandardShippingEnabled = false;
  PlaceOrderSuccess? _lastPlaceOrderSuccess;

  CartAnalysis? _resolveCartAnalysis(Cart cart) {
    if (cart.cartAnalysis != null) return cart.cartAnalysis;
    final paymentState = context.read<PaymentMethodCubit>().state;
    if (paymentState is PaymentMethodFetchSuccess) {
      final raw = paymentState.paymentSettings?.cartAnalysisRaw;
      if (raw != null && raw.isNotEmpty) {
        return CartAnalysis.fromJson(raw);
      }
    }
    return null;
  }

  @override
  initState() {
    super.initState();
    Future.delayed(Duration.zero, () {
      isStandardShippingEnabled = context
          .read<SettingsAndLanguagesCubit>()
          .isStandardShippingEnabled();
      context.read<UserDetailsCubit>().fetchUserDetails(
        params: Utils.getParamsForVerifyUser(context),
      );
      if (context.read<PaymentMethodCubit>().state
          is PaymentMethodFetchSuccess) {
        PaymentMethodFetchSuccess state =
            context.read<PaymentMethodCubit>().state
                as PaymentMethodFetchSuccess;
        setPaymentMethods(state);
      } else {
        context.read<PaymentMethodCubit>().fetchPaymentMethods();
      }

      //if the product type is digital or the user has one default address selected then we will skip this step
      if (context
              .read<GetUserCartCubit>()
              .getCartDetail()
              .cartProducts![0]
              .type ==
          digitalProductType) {
        setState(() {
          _currentStep = 2;
        });
      } else if ((context
                  .read<DeliveryLocationCubit>()
                  .currentSelectedAddress !=
              null) &&
          !widget.showAddressSelection) {
        _selectedAddress = context
            .read<DeliveryLocationCubit>()
            .currentSelectedAddress;

        setState(() {
          _currentStep = 2;
        });
      }
      CheckCartProductDeliverabilityState state =
          widget.checkCartProductDeliverabilityCubit.state;
      if (state is CheckCartProductDeliverabilitySuccess &&
          state.deliverabilityData != null) {
        deliverabilityResponse = state.deliverabilityData;
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return MultiBlocListener(
      listeners: [
        BlocListener<DeleteOrderCubit, DeleteOrderState>(
          listener: (context, state) async {
            if (state is DeleteOrderFailure) {
              Utils.showSnackBar(message: state.errorMessage, context: context);
            }
            if (state is DeleteOrderSuccess) {}
          },
        ),
        BlocListener<AddTransactionCubit, AddTransactionState>(
          listener: (context, state) {
            if (state is AddTransactionSuccess) {
              context.read<ClearCartCubit>().clearCart(context);

              Utils.navigateToScreen(
                context,
                Routes.orderConfirmedScreen,
                arguments: {
                  'orderId': state.orderId,
                  'storeId': widget.storeId,
                },
                replacePrevious: true,
              );
            }
            if (state is AddTransactionFailure) {
              Utils.showSnackBar(message: state.errorMessage, context: context);
            }
          },
        ),
        BlocListener<PaymentMethodCubit, PaymentMethodState>(
          listener: (context, state) {
            if (state is PaymentMethodFetchSuccess) {
              setPaymentMethods(state);
            }
          },
        ),
      ],
      child: BlocConsumer<PlaceOrderCubit, PlaceOrderState>(
        listener: (context, state) {
          // if payable amount is 0 then not necessary to redirect to payment screen
          if (state is PlaceOrderSuccess) {
            setState(() {
              _isLoading = false;
            });
            _lastPlaceOrderSuccess = state;
            currentOrderID = state.orderId.toString();
            final hasExternalCheckout =
                state.checkoutUrls.isNotEmpty ||
                (state.redirectUrl != null && state.redirectUrl!.isNotEmpty);
            if (!hasExternalCheckout &&
                !state.isSplitOrder &&
                context
                        .read<GetUserCartCubit>()
                        .getCartDetail()
                        .overallAmount ==
                    0) {
              doOnSuccess();
            } else {
              initiatePaymentMethod(
                state.orderId,
                state.finalTotal,
                placeOrderState: state,
              );
            }
          }
          if (state is PlaceOrderFailure) {
            setState(() {
              _isLoading = false;
            });
            Utils.showSnackBar(
              context: context,
              message: state.errorMessage,
              duration: const Duration(seconds: 5),
              backgroundColor: Theme.of(context).colorScheme.error,
            );
          }
        },
        builder: (context, state) {
          return BlocBuilder<
            CheckCartProductDeliverabilityCubit,
            CheckCartProductDeliverabilityState
          >(
            builder: (context, checkstate) {
              return Stack(
                clipBehavior: Clip.hardEdge,
                children: [
                  PopScope(
                    canPop: _canPop,
                    onPopInvokedWithResult: (didPop, result) async {
                      if (didPop) return;

                      callFunctionOnBackPress();
                    },
                    child: BlocBuilder<GetUserCartCubit, GetUserCartState>(
                      builder: (context, state) {
                        return Scaffold(
                          appBar: CustomAppbar(
                            titleKey: _currentStep == 1
                                ? selectAddressKey
                                : _currentStep == 2
                                ? selectPaymentKey
                                : cartKey,
                            onBackButtonTap: callFunctionOnBackPress,
                          ),
                          body: buildBody(),
                          bottomNavigationBar: buildNavigationButtons(),
                        );
                      },
                    ),
                  ),
                  if (state is PlaceOrderInProgress ||
                      checkstate is CheckCartProductDeliverabilityInProgress)
                    Container(
                      color: blackColor.withValues(alpha: 0.4),
                      child: CustomCircularProgressIndicator(
                        indicatorColor: Theme.of(context).colorScheme.primary,
                      ),
                    ),
                ],
              );
            },
          );
        },
      ),
    );
  }

  setPaymentMethods(PaymentMethodFetchSuccess state) {
    final cart = context.read<GetUserCartCubit>().getCartDetail();
    final cartProducts = cart.cartProducts;
    if (cartProducts != null &&
        cartProducts.isNotEmpty &&
        cartProducts[0].type == digitalProductType) {
      state.paymentMethods.removeWhere(
        (element) => element.canonicalCode == codKey,
      );
    }

    // Remove COD when cart policy or any non-split product disallows COD
    final isCodDisallowedBySettings =
        state.paymentSettings?.isCodAllowed == false;
    final hasProductDisallowingCod = cartProducts != null &&
        cartProducts.any(
          (element) =>
              element.productDetails != null &&
              element.productDetails!.isNotEmpty &&
              element.productDetails!.first.codAllowed == 0,
        );
    final analysis = _resolveCartAnalysis(cart);
    if ((isCodDisallowedBySettings || hasProductDisallowingCod) &&
        (analysis == null || !analysis.requiresSplit)) {
      state.paymentMethods.removeWhere(
        (element) => element.canonicalCode == codKey,
      );
    }
    _selectedPaymentMethod = state.paymentMethods.firstWhereOrNull(
      (element) => element.isSelected == true,
    );
    context.read<GetUserCartCubit>().changePaymantMethod(
      _selectedPaymentMethod,
    );
    if (state.paymentMethods.isEmpty) {
      _selectedPaymentMethod = null;
    }
  }

  callFunctionOnBackPress() {
    if (_currentStep > 1) {
      if (context.read<GetUserCartCubit>().getCartDetail().cartProducts !=
              null &&
          context
                  .read<GetUserCartCubit>()
                  .getCartDetail()
                  .cartProducts![0]
                  .type ==
              digitalProductType &&
          _currentStep == 2) {
        _canPop = true;
        Navigator.of(context).pop();
        return;
      }
      if (_currentStep == 2 &&
          context.read<DeliveryLocationCubit>().currentSelectedAddress !=
              null) {
        _canPop = true;
        Navigator.of(context).pop();
        return;
      } else {
        _canPop = false;
        setState(() {
          _currentStep--;
        });
      }
    } else {
      _canPop = true;
      Navigator.of(context).pop();
      return;
    }
  }

  Widget buildNavigationButtons() {
    return BlocBuilder<GetAddressCubit, GetAddressState>(
      builder: (context, state) {
        return BlocListener<
          CheckCartProductDeliverabilityCubit,
          CheckCartProductDeliverabilityState
        >(
          listener: (context, state) {
            if (state is CheckCartProductDeliverabilitySuccess) {
              context.read<GetUserCartCubit>().resetErrorMessages();
              if (isStandardShippingEnabled &&
                  state.deliverabilityData != null) {
                Utils.updateCartWithDeliverabilityData(
                  context.read<GetUserCartCubit>().getCartDetail(),
                  state.deliverabilityData!,
                );
              }
              if (_currentStep == 1)
                setState(() {
                  _currentStep = 2;
                });
            }
            if (state is CheckCartProductDeliverabilityFailure) {
              if (state.errorData != null) {
                context.read<GetUserCartCubit>().setErrorMessage(
                  state.errorData!,
                );
              }

              Utils.showSnackBar(
                context: context,
                duration: const Duration(seconds: 5),
                backgroundColor: Theme.of(context).colorScheme.error,
                message: state.errorMessage,
              );
              if (Get.currentRoute == Routes.placeOrderScreen)
                Navigator.of(context).pop(true);
            }
          },
          child: BlocBuilder<PlaceOrderCubit, PlaceOrderState>(
            builder: (context, state) {
              if (_currentStep == 1 &&
                  context.read<GetAddressCubit>().getAddressList().isEmpty) {
                return const SizedBox.shrink();
              }
              return CustomBottomButtonContainer(
                child: CustomRoundedButton(
                  widthPercentage: 0.5,
                  buttonTitle: _currentStep == 1
                      ? deliverToThisAddressKey
                      : _currentStep == 2
                      ? continueKey
                      : placeOrderKey,
                  showBorder: false,
                  onTap: () async {
                    if (_currentStep == 1) {
                      if (_selectedAddress != null ||
                          context
                                  .read<DeliveryLocationCubit>()
                                  .currentSelectedAddress !=
                              null) {
                        if (_selectedAddress != null &&
                            _selectedAddress !=
                                context
                                    .read<DeliveryLocationCubit>()
                                    .currentSelectedAddress) {
                          // Step 1: Update the Cart with the New Address

                          // Step 2: Change Selected Address in Cart Locally
                          context.read<DeliveryLocationCubit>().selectAddress(
                            _selectedAddress!,
                          );

                          // // Step 3: Get All User Addresses
                          // List<Address> addresses =
                          //     context.read<GetAddressCubit>().getAddressList();

                          // // Step 4: Check if Selected Address is Already the Default
                          // Address? currentDefault =
                          //     addresses.firstWhereOrNull((e) => e.isDefault == 1);

                          // if (currentDefault == null ||
                          //     currentDefault.id != _selectedAddress!.id) {
                          //   // If selected address is NOT the default, update it
                          //   final updatedAddresses = addresses.map((address) {
                          //     if (address.id == _selectedAddress!.id) {
                          //       return address.copyWith(isDefault: 1);
                          //     } else {
                          //       return address.copyWith(isDefault: 0);
                          //     }
                          //   }).toList();

                          //   // Step 5: Emit Updated Address List
                          //   context
                          //       .read<GetAddressCubit>()
                          //       .emitSuccessState(updatedAddresses);

                          //   // Step 6: Call API to Make the Selected Address Default
                          // await context
                          //     .read<AddNewAddressCubit>()
                          //     .addAddress(params: {
                          //   ApiURL.idApiKey: _selectedAddress!.id!,
                          //   ApiURL.isDefaultAddressApiKey: 1,
                          // });
                          context.read<GetUserCartCubit>().updateCart(
                            context: context,
                            oldCart: context
                                .read<GetUserCartCubit>()
                                .getCartDetail(),
                            checkDeliverability: !isStandardShippingEnabled,
                            params: {
                              ApiURL.storeIdApiKey: widget.storeId,
                              ApiURL.addressIdApiKey: _selectedAddress!.id!,
                            },
                          );
                        } else {
                          // Address unchanged — update cart with current address
                          // (needed for first-time users whose cart has no address yet)
                          final currentAddress =
                              _selectedAddress ??
                              context
                                  .read<DeliveryLocationCubit>()
                                  .currentSelectedAddress!;
                          context.read<GetUserCartCubit>().updateCart(
                            context: context,
                            oldCart: context
                                .read<GetUserCartCubit>()
                                .getCartDetail(),
                            checkDeliverability: !isStandardShippingEnabled,
                            params: {
                              ApiURL.storeIdApiKey: widget.storeId,
                              ApiURL.addressIdApiKey: currentAddress.id!,
                            },
                          );
                        }
                        // // Close the dialog or move to the next step
                        // Navigator.of(context).pop();
                      } else {
                        // Show error message if no address is selected
                        Utils.showSnackBar(
                          context: context,
                          message: selectAddressWarningKey,
                        );
                        return;
                      }
                    } else if (_currentStep == 2) {
                      final cartCubit = context.read<GetUserCartCubit>();
                      final cart = cartCubit.getCartDetail();
                      final checkout = cartCubit.getCheckoutState();
                      final analysis = _resolveCartAnalysis(cart);
                      final paymentState = context
                          .read<PaymentMethodCubit>()
                          .state;
                      final allMethods = paymentState is PaymentMethodFetchSuccess
                          ? paymentState.paymentMethods
                          : <PaymentModel>[];

                      if (analysis != null &&
                          analysis.requiresSplit &&
                          analysis.groups.isNotEmpty) {
                        for (final group in analysis.groups) {
                          final methodCode =
                              (checkout.splitPaymentMethods[group.groupIndex] ??
                                      group.defaultPaymentMethod)
                                  .toLowerCase();
                          if (methodCode.isEmpty) {
                            Utils.showSnackBar(
                              message: selectPaymentMethodOrWalletBalanceKey,
                              context: context,
                            );
                            return;
                          }
                          if (methodCode == codKey &&
                              group.requiresDeposit &&
                              group.depositAmount > 0 &&
                              (checkout.splitDepositGateways[group.groupIndex] ??
                                      '')
                                  .isEmpty) {
                            Utils.showSnackBar(
                              message: pleaseSelectDepositGatewayKey,
                              context: context,
                            );
                            return;
                          }
                          final matched = allMethods.firstWhereOrNull(
                            (m) => m.canonicalCode == methodCode,
                          );
                          if (matched != null &&
                              matched.isManual &&
                              matched.manualMethod != null) {
                            final manual = matched.manualMethod!;
                            if (manual.requiresReferenceNumber &&
                                (checkout.splitManualReferences[
                                            group.groupIndex] ??
                                        '')
                                    .trim()
                                    .isEmpty) {
                              Utils.showSnackBar(
                                message: pleaseEnterReferenceNumberKey,
                                context: context,
                              );
                              return;
                            }
                            if (manual.requiresReceiptUpload &&
                                (checkout.splitManualReceipts[
                                            group.groupIndex] ??
                                        '')
                                    .isEmpty) {
                              Utils.showSnackBar(
                                message: pleaseUploadPaymentReceiptKey,
                                context: context,
                              );
                              return;
                            }
                          }
                        }
                        setState(() {
                          _currentStep = 3;
                        });
                      } else if (checkout.selectedPaymentMethod != null ||
                          (checkout.selectedPaymentMethod == null &&
                              checkout.useWalletBalance == true)) {
                        final selected = checkout.selectedPaymentMethod;
                        if (selected != null) {
                          _selectedPaymentMethod = selected;
                          if (selected.canonicalCode == codKey &&
                              analysis != null &&
                              analysis.requiresDeposit &&
                              analysis.totalDepositAmount > 0 &&
                              !checkout.useWalletBalance &&
                              (checkout.depositGateway ?? '').isEmpty) {
                            Utils.showSnackBar(
                              message: pleaseSelectDepositGatewayKey,
                              context: context,
                            );
                            return;
                          }
                          if (selected.isManual &&
                              selected.manualMethod != null) {
                            final manual = selected.manualMethod!;
                            if (manual.requiresReferenceNumber &&
                                (checkout.manualReferenceNumber ?? '')
                                    .trim()
                                    .isEmpty) {
                              Utils.showSnackBar(
                                message: pleaseEnterReferenceNumberKey,
                                context: context,
                              );
                              return;
                            }
                            if (manual.requiresReceiptUpload &&
                                (checkout.manualReceiptPath ?? '').isEmpty) {
                              Utils.showSnackBar(
                                message: pleaseUploadPaymentReceiptKey,
                                context: context,
                              );
                              return;
                            }
                          }
                        }
                        setState(() {
                          _currentStep = 3;
                        });
                      } else {
                        Utils.showSnackBar(
                          message: selectPaymentMethodOrWalletBalanceKey,
                          context: context,
                        );
                      }
                    } else {
                      if (_isLoading) return;
                      Cart cart = context
                          .read<GetUserCartCubit>()
                          .getCartDetail();
                      CartCheckoutState checkout = context
                          .read<GetUserCartCubit>()
                          .getCheckoutState();
                      _selectedPaymentMethod = checkout.selectedPaymentMethod;
                      final analysis = _resolveCartAnalysis(cart);
                      Map<String, dynamic> orderPayload = {};
                      if (!checkForAttachments(cart)) {
                        Utils.showSnackBar(
                          message: productAttachmentWarningKey,
                          context: context,
                        );
                        return;
                      } else {
                        orderPayload = await prepareOrderPayload(cart);
                      }

                      if (cart.cartProducts![0].type == digitalProductType &&
                          checkout.emailAddress == null) {
                        openBottomShhetForDigitalProduct();

                        return;
                      }

                      String primaryMethod = checkout.selectedPaymentMethod == null
                          ? ''
                          : checkout.selectedPaymentMethod!.canonicalCode;
                      if (analysis != null &&
                          analysis.requiresSplit &&
                          analysis.groups.isNotEmpty) {
                        final firstGroup = analysis.groups.first;
                        primaryMethod =
                            (checkout.splitPaymentMethods[
                                        firstGroup.groupIndex] ??
                                    firstGroup.defaultPaymentMethod)
                                .toLowerCase();
                      }

                      Map<String, dynamic> params = {
                        ApiURL.storeIdApiKey: widget.storeId,
                        ApiURL.deliveryChargeApiKey: cart.deliveryCharge,
                        if (checkout.promoCode != null)
                          ApiURL.promoCodeIdApiKey: checkout.promoCode!.id,
                        ApiURL.paymentMethodApiKey: primaryMethod,
                        ApiURL.isWalletUsedApiKey:
                            checkout.useWalletBalance == true ? 1 : 0,
                        ApiURL.walletBalanceUsedApiKey:
                            checkout.useWalletBalance == true
                            ? checkout.walletAmount
                            : 0,
                        ApiURL.orderNoteApiKey:
                            checkout.deliveryInstruction ?? '',
                        ApiURL.orderPaymentCurrencyCodeApiKey: context
                            .read<SettingsAndLanguagesCubit>()
                            .getSettings()
                            .systemSettings!
                            .currencySetting!
                            .code,
                        ApiURL.discountApiKey: cart.discount,
                        ApiURL.shippingOptionApiKey: checkout.shippingOption,
                      };

                      if (checkout.selectedPaymentMethod?.isManual == true &&
                          checkout.selectedPaymentMethod?.manualMethod !=
                              null) {
                        params[ApiURL.manualPaymentMethodIdApiKey] =
                            checkout.selectedPaymentMethod!.manualMethod!.id;
                        if ((checkout.manualReferenceNumber ?? '')
                            .trim()
                            .isNotEmpty) {
                          params[ApiURL.paymentReferenceNumberApiKey] =
                              checkout.manualReferenceNumber!.trim();
                        }
                      }
                      if ((checkout.depositGateway ?? '').isNotEmpty) {
                        params[ApiURL.depositGatewayApiKey] =
                            checkout.depositGateway!;
                      }

                      if (analysis != null &&
                          analysis.requiresSplit &&
                          analysis.groups.isNotEmpty) {
                        final splitMethodsMap = <String, String>{};
                        for (final g in analysis.groups) {
                          splitMethodsMap[g.groupIndex.toString()] =
                              (checkout.splitPaymentMethods[g.groupIndex] ??
                                      g.defaultPaymentMethod)
                                  .toLowerCase();
                        }
                        params[ApiURL.splitPaymentMethodsApiKey] = jsonEncode(
                          splitMethodsMap,
                        );
                        if (checkout.splitDepositGateways.isNotEmpty) {
                          params[ApiURL.splitDepositGatewaysApiKey] =
                              jsonEncode(
                                checkout.splitDepositGateways.map(
                                  (k, v) => MapEntry(k.toString(), v),
                                ),
                              );
                        }
                        if (checkout.splitManualReferences.isNotEmpty) {
                          params[ApiURL.splitPaymentReferencesApiKey] =
                              jsonEncode(
                                checkout.splitManualReferences.map(
                                  (k, v) => MapEntry(k.toString(), v),
                                ),
                              );
                        }
                      }

                      //below code will add attachments & receipts to the order payload
                      if (orderPayload.isNotEmpty) {
                        params.addEntries(orderPayload.entries);
                      }
                      if (cart.cartProducts![0].type == digitalProductType) {
                        params.addAll({
                          ApiURL.emailApiKey: checkout.emailAddress,
                        });
                      } else {
                        params.addAll({
                          ApiURL.addressIdApiKey: context
                              .read<DeliveryLocationCubit>()
                              .currentSelectedAddress!
                              .id,
                        });
                      }
                      if (checkout.selectedPaymentMethod != null) {
                        if (checkout.selectedPaymentMethod!.canonicalCode ==
                                codKey &&
                            !(analysis?.requiresDeposit ?? false)) {
                          params.addAll({
                            ApiURL.statusApiKey: receivedStatusType,
                          });
                        } else {
                          params.addAll({
                            ApiURL.statusApiKey: awaitingStatusType,
                          });
                        }
                      } else if (checkout.useWalletBalance == true) {
                        params.addAll({
                          ApiURL.statusApiKey: receivedStatusType,
                        });
                      }

                      final affiliateReferenceJson = getAffiliateReferenceMap(
                        cart,
                      );
                      if (affiliateReferenceJson.isNotEmpty) {
                        params.addAll({
                          ApiURL.affiliateReferencesApiKey:
                              affiliateReferenceJson,
                        });
                      }

                      context.read<PlaceOrderCubit>().placeOrder(
                        params: params,
                      );
                    }
                  },
                ),
              );
            },
          ),
        );
      },
    );
  }

  Map<String, String> getAffiliateReferenceMap(Cart cart) {
    final affiliateBox = Hive.box(affiliateReferencesBoxKey);
    Map<String, String> affiliateReferences = {};
    for (CartProduct cartProduct in cart.cartProducts ?? []) {
      final variantId = cartProduct.productVariantId?.toString();
      if (variantId != null) {
        final reference = affiliateBox.get(variantId);
        if (reference != null && reference.toString().isNotEmpty) {
          affiliateReferences[variantId] = reference;
        }
      }
    }
    return affiliateReferences;
  }

  bool checkForAttachments(Cart cart) {
    final checkout = context.read<GetUserCartCubit>().getCheckoutState();
    for (var product in cart.cartProducts!) {
      if (product.productDetails![0].isAttachmentRequired == 1) {
        int id = product.cartProductType == comboType
            ? product.id!
            : product.productVariantId!;
        if (!checkout.attachments.containsKey(id)) {
          return false;
        }
      }
    }
    return true;
  }

  Future<Map<String, dynamic>> prepareOrderPayload(Cart cart) async {
    final checkout = context.read<GetUserCartCubit>().getCheckoutState();
    Map<String, dynamic> orderPayload = {};

    for (var product in cart.cartProducts!) {
      if (product.productDetails![0].isAttachmentRequired == 1) {
        int id = product.cartProductType == comboType
            ? product.id!
            : product.productVariantId!;
        if (checkout.attachments.containsKey(id)) {
          orderPayload["order_attachment[$id]"] =
              await dio.MultipartFile.fromFile(checkout.attachments[id]!);
        } else {
          Utils.showSnackBar(
            message: productAttachmentWarningKey,
            context: context,
          );
          break;
        }
      }
    }

    if ((checkout.manualReceiptPath ?? '').isNotEmpty) {
      orderPayload[ApiURL.paymentReceiptApiKey] =
          await dio.MultipartFile.fromFile(checkout.manualReceiptPath!);
    }

    for (final entry in checkout.splitManualReceipts.entries) {
      if (entry.value.isNotEmpty) {
        orderPayload['split_payment_receipts[${entry.key}]'] =
            await dio.MultipartFile.fromFile(entry.value);
      }
    }

    return orderPayload;
  }

  buildBody() {
    if (context.read<GetUserCartCubit>().getCartDetail().cartProducts != null &&
        context
            .read<GetUserCartCubit>()
            .getCartDetail()
            .cartProducts!
            .isNotEmpty) {
      return Column(
        children: [
          CustomDefaultContainer(
            child: CustomStepper(
              totalSteps: _stepLength,
              width: MediaQuery.of(context).size.width,
              curStep: _currentStep,
              startIndex:
                  context
                          .read<GetUserCartCubit>()
                          .getCartDetail()
                          .cartProducts![0]
                          .type ==
                      digitalProductType
                  ? 2
                  : 1,
              stepCompleteColor: Theme.of(context).colorScheme.primary,
              currentStepColor: Theme.of(context).colorScheme.primary,
              inactiveColor: Theme.of(context).colorScheme.secondary,
              lineWidth: 2.0,
            ),
          ),
          const SizedBox(height: 12),
          Expanded(
            child: _currentStep == 1
                ? BlocProvider(
                    create: (context) => DeleteAddressCubit(),
                    child: MyAddressScreen(
                      isFromCartScreen: true,
                      onInstAdded: onInstructionAdded,
                      onAddressSelection: (address) {
                        _selectedAddress = address;
                      },
                    ),
                  )
                : _currentStep == 2
                ? BlocBuilder<PaymentMethodCubit, PaymentMethodState>(
                    builder: (context, state) {
                      if (state is PaymentMethodFetchSuccess) {
                        return SelectPaymentScreen(
                          selectedPaymentMethod: _selectedPaymentMethod,
                          paymentMethodCubit: context
                              .read<PaymentMethodCubit>(),
                          userDetailsCubit: context.read<UserDetailsCubit>(),
                          deliverabilityData: deliverabilityResponse,
                        );
                      }
                      if (state is PaymentMethodFetchFailure) {
                        return ErrorScreen(
                          text: state.errorMessage,
                          onPressed: () {
                            context
                                .read<PaymentMethodCubit>()
                                .fetchPaymentMethods();
                          },
                        );
                      }
                      if (state is PaymentMethodFetchInProgress) {
                        return CustomCircularProgressIndicator(
                          indicatorColor: Theme.of(context).colorScheme.primary,
                        );
                      }
                      return const SizedBox.shrink();
                    },
                  )
                : FinalCartScreen(
                    onInstAdded: onInstructionAdded,
                    placeOrderState: context.read<PlaceOrderCubit>().state,
                    storeId: widget.storeId,
                  ),
          ),
        ],
      );
    }
    return const SizedBox.shrink();
  }

  onInstructionAdded(int index) {
    setState(() {
      _currentStep = index;
    });
  }

  initiatePaymentMethod(
    int orderID,
    double finalTotal, {
    PlaceOrderSuccess? placeOrderState,
  }) async {
    dynamic response;
    final checkout = context.read<GetUserCartCubit>().getCheckoutState();
    final paymentState = context.read<PaymentMethodCubit>().state;
    final allMethods = paymentState is PaymentMethodFetchSuccess
        ? paymentState.paymentMethods
        : <PaymentModel>[];

    currentOrderID = orderID.toString();

    if (_isLoading) return;
    setState(() {
      _isLoading = true;
    });

    if (placeOrderState != null && placeOrderState.checkoutUrls.isNotEmpty) {
      for (final entry in placeOrderState.checkoutUrls.entries) {
        final groupIdx = int.tryParse(entry.key) ?? -1;
        final splitMethod =
            (checkout.splitPaymentMethods[groupIdx] ??
                    checkout.splitDepositGateways[groupIdx] ??
                    '')
                .toLowerCase();
        final isTamara =
            splitMethod == tamaraGatewayKey ||
            entry.value.toLowerCase().contains('tamara');
        final paid = await Get.toNamed(
          isTamara ? Routes.paymentTamaraScreen : Routes.paymentTabbyScreen,
          arguments: {'checkoutUrl': entry.value, 'orderId': orderID.toString()},
        );
        if (paid != true) {
          deleteOrder(orderIds: placeOrderState.orderIds);
          Utils.showSnackBar(
            message: bnplCheckoutCancelledKey,
            context: context,
          );
          return;
        }
      }
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
      doOnSuccess();
      return;
    }

    if (placeOrderState?.redirectUrl != null &&
        placeOrderState!.redirectUrl!.isNotEmpty) {
      final gw =
          (checkout.depositGateway ??
                  _selectedPaymentMethod?.canonicalCode ??
                  placeOrderState.paymentMethod ??
                  '')
              .toLowerCase();
      final isTamara =
          gw == tamaraGatewayKey ||
          placeOrderState.redirectUrl!.toLowerCase().contains('tamara');
      final paid = await Get.toNamed(
        isTamara ? Routes.paymentTamaraScreen : Routes.paymentTabbyScreen,
        arguments: {
          'checkoutUrl': placeOrderState.redirectUrl!,
          'orderId': orderID.toString(),
        },
      );
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
      if (paid == true) {
        doOnSuccess();
      } else {
        deleteOrder(orderIds: placeOrderState.orderIds);
        Utils.showSnackBar(
          message: bnplCheckoutCancelledKey,
          context: context,
        );
      }
      return;
    }

    if (placeOrderState?.isSplitOrder == true) {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
      doOnSuccess();
      return;
    }

    if (_selectedPaymentMethod == null) {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
      if (checkout.useWalletBalance == true) {
        doOnSuccess();
      } else {
        Utils.showSnackBar(message: selectPaymentMethodKey, context: context);
      }
      return;
    }

    PaymentModel gatewayModel = _selectedPaymentMethod!;
    double chargeAmount = finalTotal;
    if (_selectedPaymentMethod!.canonicalCode == codKey &&
        (placeOrderState?.depositAmount ?? 0) > 0 &&
        (checkout.depositGateway ?? '').isNotEmpty) {
      gatewayModel =
          allMethods.firstWhereOrNull(
            (m) => m.canonicalCode == checkout.depositGateway,
          ) ??
          _selectedPaymentMethod!;
      chargeAmount = placeOrderState!.depositAmount;
    }

    final gatewayCode = gatewayModel.canonicalCode;
    if (gatewayCode == codKey ||
        gatewayCode == directBankTransferKey ||
        gatewayModel.isManual) {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
      doOnSuccess();
      return;
    }

    if (gatewayCode == razorpayKey) {
      doPaymentWithRazorpay(orderID, chargeAmount, paymentModel: gatewayModel);
      return;
    }
    if (gatewayCode == stripeKey) {
      response = await TransactionRepository().doPaymentWithStripe(
        price: chargeAmount,
        currencyCode: gatewayModel.stripeCurrencyCode ?? '',
        paymentFor: 'order',
        context: context,
        orderId: orderID.toString(),
      );
    }
    if (gatewayCode == paystackKey) {
      response = await TransactionRepository().doPaymentWithPayStack(
        price: chargeAmount,
        orderID: orderID.toString(),
        context: context,
        paystackId: gatewayModel.paystackKeyId ?? '',
      );
    }
    if (gatewayCode == paypalKey) {
      response = await TransactionRepository().doPaymentWithPaypal(
        price: chargeAmount,
        orderID: orderID.toString(),
        type: 'order',
        context: context,
      );
    }
    if (gatewayCode == phonepeKey) {
      response = await TransactionRepository().doPaymentWithPhonePe(
        context: context,
        price: chargeAmount,
        environment: (gatewayModel.phonepeMode ?? 'sandbox').toUpperCase(),
        appId: gatewayModel.phonepeSaltKey,
        merchantId: gatewayModel.phonepeMarchantId ?? '',
        transactionType: defaultTransactionType,
        orderID: orderID.toString(),
        callAddTransactionApi: true,
        type: 'cart',
      );
    }

    if (response == null) {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
      return;
    }

    Utils.showSnackBar(
      message: response[ApiURL.messageKey],
      context: context,
    );
    if (response[ApiURL.errorKey] == false) {
      doOnSuccess();
    } else if (response[ApiURL.errorKey] == true) {
      deleteOrder();
    }
    if (mounted) {
      setState(() {
        _isLoading = false;
      });
    }
  }

  doPaymentWithRazorpay(
    int orderId,
    double finalTotal, {
    PaymentModel? paymentModel,
  }) async {
    String userContactNumber = context.read<UserDetailsCubit>().getUserMobile();
    String userEmail = context.read<UserDetailsCubit>().getUserEmail();
    final rzpModel = paymentModel ?? _selectedPaymentMethod;

    try {
      var response = await TransactionRepository().createRazorpayOrder(
        orderID: orderId.toString(),
        amount: finalTotal * 100,
      );
      if (response[ApiURL.errorKey] == false) {
        var razorpayOptions = {
          'key': rzpModel!.razorpayKeyId!,
          'amount': (finalTotal * 100).round().toString(),
          'name': context.read<UserDetailsCubit>().getUserName(),
          'order_id': response[ApiURL.dataKey]['id'],
          'notes': {'order_id': orderId},
          'prefill': {'contact': userContactNumber, 'email': userEmail},
        };
        _razorpay = Razorpay();
        _razorpay!.on(Razorpay.EVENT_PAYMENT_SUCCESS, _handlePaymentSuccess);
        _razorpay!.on(Razorpay.EVENT_PAYMENT_ERROR, _handlePaymentError);
        _razorpay!.on(Razorpay.EVENT_EXTERNAL_WALLET, _handleExternalWallet);
        _razorpay!.open(razorpayOptions);
      }
    } catch (e) {
      Utils.showSnackBar(message: e.toString(), context: context);
    }
  }

  doPaymentWithStripe(
    int orderID,
    double finalTotal, {
    PaymentModel? paymentModel,
  }) async {
    final stripeModel = paymentModel ?? _selectedPaymentMethod;
    try {
      var response = await StripeService.payWithPaymentSheet(
        amount: (finalTotal.round() * 100).toString(),
        currency: stripeModel!.stripeCurrencyCode!,
        from: 'order',
        awaitedOrderId: orderID.toString(),
        context: context,
      );
      if (response.message == successTxnStatus) {
        doOnSuccess();
      } else if (response.status == pendingStatus ||
          response.status == capturedStatus) {
        doOnSuccess();
      } else {
        deleteOrder();
      }
    } catch (e) {
      return {'error': true, 'message': e.toString(), 'status': false};
    }
  }

  updateOrder(String orderID, String status) async {}

  void _handlePaymentSuccess(PaymentSuccessResponse response) async {
    doOnSuccess();
  }

  void _handlePaymentError(PaymentFailureResponse response) {
    setState(() {
      _isLoading = false;
    });
    Utils.showSnackBar(message: response.error.toString(), context: context);
    deleteOrder();
  }

  void _handleExternalWallet(ExternalWalletResponse response) {}

  doOnSuccess() async {
    await CartRepository().clearCart().then(
      (value) => context.read<GetUserCartCubit>().resetCart(context),
    );
    widget.checkCartProductDeliverabilityCubit.resetState();
    Utils.navigateToScreen(
      context,
      Routes.orderConfirmedScreen,
      arguments: {
        'orderId': currentOrderID,
        'storeId': widget.storeId,
        'isSplitOrder': _lastPlaceOrderSuccess?.isSplitOrder ?? false,
        'splitGroupId': _lastPlaceOrderSuccess?.splitGroupId,
        'splitNotice': _lastPlaceOrderSuccess?.splitNotice,
        'orderIds': _lastPlaceOrderSuccess?.orderIds ?? const <int>[],
      },
      replacePrevious: true,
    );
  }

  void deleteOrder({List<int>? orderIds}) {
    if (mounted) {
      setState(() {
        _isLoading = false;
      });
    }
    final idsToDelete = (orderIds != null && orderIds.isNotEmpty)
        ? orderIds.map((e) => e.toString()).toList()
        : (currentOrderID.isNotEmpty ? [currentOrderID] : <String>[]);
    for (final id in idsToDelete) {
      context.read<DeleteOrderCubit>().deleteOrder(
        orderId: id,
        context: context,
      );
    }
    currentOrderID = '';
  }

  void openBottomShhetForDigitalProduct() {
    final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
    TextEditingController _emailAddressController = TextEditingController();
    Utils.openModalBottomSheet(
      context,
      FilterContainerForBottomSheet(
        title: enterEmailKey,
        borderedButtonTitle: '',
        primaryButtonTitle: submitKey,
        borderedButtonOnTap: () {},
        primaryButtonOnTap: () {
          if (_formKey.currentState!.validate()) {
            context.read<GetUserCartCubit>().addEmailAddress(
              _emailAddressController.text.trim(),
            );
            Future.delayed(const Duration(milliseconds: 500), () {
              Navigator.of(context).pop();
            });
          }
        },
        content: Padding(
          padding: .only(bottom: MediaQuery.of(context).viewInsets.bottom),
          child: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: .start,
              children: <Widget>[
                CustomTextContainer(
                  textKey: enterEmailDescKey,
                  style: Theme.of(context).textTheme.bodySmall!.copyWith(
                    color: Theme.of(
                      context,
                    ).colorScheme.secondary.withValues(alpha: 0.67),
                  ),
                ),
                DesignConfig.defaultHeightSizedBox,
                Form(
                  key: _formKey,
                  child: CustomTextFieldContainer(
                    hintTextKey: enterEmailKey,
                    autofocus: true,
                    keyboardType: TextInputType.emailAddress,
                    textEditingController: _emailAddressController,
                    validator: (value) =>
                        Validator.validateEmail(context, value),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
      isScrollControlled: true,
      staticContent: true,
    );
  }
}

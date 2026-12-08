import 'package:eshop_plus/core/constants/appAssets.dart';
import 'package:eshop_plus/core/constants/appConstants.dart';
import 'package:eshop_plus/ui/profile/transaction/models/paymentMethod.dart';
import 'package:eshop_plus/ui/profile/transaction/repositories/transactionRepository.dart';
import 'package:eshop_plus/ui/profile/transaction/widgets/stripeService.dart';
import 'package:eshop_plus/core/localization/labelKeys.dart';

import 'package:flutter_bloc/flutter_bloc.dart';

abstract class PaymentMethodState {}

class PaymentMethodInitial extends PaymentMethodState {}

class PaymentMethodFetchInProgress extends PaymentMethodState {}

class PaymentMethodFetchSuccess extends PaymentMethodState {
  final List<PaymentModel> paymentMethods;
  final PaymentMethod? paymentSettings;

  PaymentMethodFetchSuccess(this.paymentMethods, {this.paymentSettings});
}

class PaymentMethodFetchFailure extends PaymentMethodState {
  final String errorMessage;

  PaymentMethodFetchFailure(this.errorMessage);
}

class PaymentMethodCubit extends Cubit<PaymentMethodState> {
  final TransactionRepository _transactionRepository = TransactionRepository();

  PaymentMethodCubit() : super(PaymentMethodInitial());

  void fetchPaymentMethods() {
    emit(PaymentMethodFetchInProgress());

    _transactionRepository.fetchPaymentMethods().then((value) async {
      List<PaymentModel> paymentMethodList = [];

      if (value.tabbyMethod == 1) {
        paymentMethodList.add(
          PaymentModel(
            isSelected: false,
            name: tabbyGatewayKey,
            image: '',
            displayName: tabbyTitleKey,
            subtitle: splitIn4TabbySubtitleKey,
            tabbyMode: value.tabbyMode,
            tabbyMerchantCode: value.tabbyMerchantCode,
            tabbyPublicKey: value.tabbyPublicKey,
            tabbyCurrency: value.tabbyCurrency,
          ),
        );
      }
      if (value.tamaraMethod == 1) {
        paymentMethodList.add(
          PaymentModel(
            isSelected: false,
            name: tamaraGatewayKey,
            image: '',
            displayName: tamaraTitleKey,
            subtitle: splitIn4TamaraSubtitleKey,
            tamaraMode: value.tamaraMode,
            tamaraMerchantCode: value.tamaraMerchantCode,
            tamaraPublicKey: value.tamaraPublicKey,
            tamaraCurrency: value.tamaraCurrency,
          ),
        );
      }
      if (value.paypalMethod == 1) {
        paymentMethodList.addAll([
          PaymentModel(
            isSelected: false,
            name: paypalKey,
            image: AppAssets.paypal,
            paypalMode: value.paypalMode,
            paypalBusinessEmail: value.paypalBusinessEmail,
            paypalClientId: value.paypalClientId,
          )
        ]);
      }
      if (value.phonepeMethod == 1) {
        paymentMethodList.addAll([
          PaymentModel(
            isSelected: false,
            name: phonepeKey,
            image: AppAssets.phonepe,
            phonepeMode: value.phonepeMode,
            phonepeMarchantId: value.phonepeMarchantId,
            phonepeSaltIndex: value.phonepeSaltIndex,
            phonepeSaltKey: value.phonepeSaltKey,
          )
        ]);
      }
      if (value.razorpayMethod == 1) {
        paymentMethodList.addAll([
          PaymentModel(
            isSelected: false,
            name: razorpayKey,
            image: AppAssets.razorpay,
            razorpayMode: value.razorpayMode,
            razorpayKeyId: value.razorpayKeyId,
            razorpaySecretKey: value.razorpaySecretKey,
            razorpayWebhookSecretKey: value.razorpayWebhookSecretKey,
          )
        ]);
      }
      if (value.paystackMethod == 1) {
        paymentMethodList.addAll([
          PaymentModel(
            isSelected: false,
            name: paystackKey,
            image: AppAssets.paystack,
            paystackKeyId: value.paystackKeyId,
            paystackSecretKey: value.paystackSecretKey,
          )
        ]);
      }
      if (value.stripeMethod == 1) {
        paymentMethodList.addAll([
          PaymentModel(
            isSelected: false,
            name: stripeKey,
            image: AppAssets.stripe,
            stripePaymentMode: value.stripePaymentMode ?? 'test',
            stripePublishableKey: value.stripePublishableKey,
            stripeSecretKey: value.stripeSecretKey,
            stripeWebhookSecretKey: value.stripeWebhookSecretKey,
            stripeCurrencyCode: value.stripeCurrencyCode,
          )
        ]);
        StripeService.secret = value.stripeSecretKey;
        await StripeService.init(
          value.stripePublishableKey,
          value.stripePaymentMode ?? 'test',
        );
      }
      if (value.directBankTransferMethod == 1) {
        paymentMethodList.addAll([
          PaymentModel(
              isSelected: false,
              name: bankTransferKey,
              image: AppAssets.bankTransfer,
              accountName: value.accountName,
              accountNumber: value.accountNumber,
              bankName: value.bankName,
              bankCode: value.bankCode,
              notes: value.notes)
        ]);
      }
      if (value.manualPaymentMethods != null &&
          value.manualPaymentMethods!.isNotEmpty) {
        for (final manual in value.manualPaymentMethods!) {
          paymentMethodList.add(
            PaymentModel(
              isSelected: false,
              name: manual.code,
              image: manual.iconUrl ?? '',
              displayName: manual.name,
              isManual: true,
              manualMethod: manual,
            ),
          );
        }
      }
      if (value.codMethod == 1 && value.isCodAllowed != false) {
        paymentMethodList.addAll([
          PaymentModel(
            isSelected: false,
            name: cashOnDeliveryKey,
            image: AppAssets.codPayment,
          )
        ]);
      }
      if (paymentMethodList.isNotEmpty) {
        paymentMethodList[0].isSelected = true;
        emit(PaymentMethodFetchSuccess(
          paymentMethodList,
          paymentSettings: value,
        ));
      } else {
        emit(PaymentMethodFetchFailure(dataNotAvailableKey));
      }
    }).catchError((e) {
      emit(PaymentMethodFetchFailure(e.toString()));
    });
  }

  setPaymentMethod(PaymentModel paymentMethod) {
    if (state is! PaymentMethodFetchSuccess) return;
    final current = state as PaymentMethodFetchSuccess;
    List<PaymentModel> paymentMethodList = List.from(current.paymentMethods);

    ///[Set defaultStore to 0 for all stores]
    for (var i = 0; i < paymentMethodList.length; i++) {
      paymentMethodList[i] = paymentMethodList[i].copyWith(isSelected: false);
    }

    //[Find the new default store index]
    final newDefaultStoreIdIndex = paymentMethodList
        .indexWhere((element) => element.name == paymentMethod.name);

    if (newDefaultStoreIdIndex != -1) {
      paymentMethodList[newDefaultStoreIdIndex] =
          paymentMethodList[newDefaultStoreIdIndex].copyWith(isSelected: true);
      emit(PaymentMethodFetchSuccess(
        paymentMethodList,
        paymentSettings: current.paymentSettings,
      ));
    }
  }

  List<PaymentModel> getPaymentMethodList() {
    if (state is PaymentMethodFetchSuccess) {
      return (state as PaymentMethodFetchSuccess).paymentMethods;
    }
    return [];
  }
}

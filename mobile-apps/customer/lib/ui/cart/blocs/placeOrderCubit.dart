import 'package:eshop_plus/ui/cart/repositories/cartRepository.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

abstract class PlaceOrderState {}

class PlaceOrderInitial extends PlaceOrderState {}

class PlaceOrderInProgress extends PlaceOrderState {}

class PlaceOrderSuccess extends PlaceOrderState {
  final int orderId;
  final double finalTotal;
  final double walletBalance;
  final String? redirectUrl;
  final Map<String, String> checkoutUrls;
  final bool isSplitOrder;
  final String? splitGroupId;
  final String? splitNotice;
  final List<int> orderIds;
  final String? paymentMethod;
  final double depositAmount;
  final double remainingCodAmount;

  PlaceOrderSuccess({
    required this.orderId,
    required this.finalTotal,
    required this.walletBalance,
    this.redirectUrl,
    this.checkoutUrls = const {},
    this.isSplitOrder = false,
    this.splitGroupId,
    this.splitNotice,
    this.orderIds = const [],
    this.paymentMethod,
    this.depositAmount = 0.0,
    this.remainingCodAmount = 0.0,
  });
}

class PlaceOrderFailure extends PlaceOrderState {
  final String errorMessage;

  PlaceOrderFailure(this.errorMessage);
}

class PlaceOrderCubit extends Cubit<PlaceOrderState> {
  final CartRepository _cartRepository = CartRepository();

  PlaceOrderCubit() : super(PlaceOrderInitial());

  void placeOrder({required Map<String, dynamic> params}) {
    emit(PlaceOrderInProgress());

    _cartRepository
        .placeOrder(params: params)
        .then(
          (value) => emit(
            PlaceOrderSuccess(
              orderId: value.orderId,
              finalTotal: value.finalTotal,
              walletBalance: value.walletBalance,
              redirectUrl: value.redirectUrl,
              checkoutUrls: value.checkoutUrls,
              isSplitOrder: value.isSplitOrder,
              splitGroupId: value.splitGroupId,
              splitNotice: value.splitNotice,
              orderIds: value.orderIds,
              paymentMethod: value.paymentMethod,
              depositAmount: value.depositAmount,
              remainingCodAmount: value.remainingCodAmount,
            ),
          ),
        )
        .catchError((e) {
          emit(PlaceOrderFailure(e.toString()));
        });
  }

  resetState() {
    emit(PlaceOrderInitial());
  }
}

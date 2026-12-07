import 'package:eshop_plus/commons/widgets/customAppbar.dart';
import 'package:eshop_plus/commons/widgets/customCircularProgressIndicator.dart';
import 'package:eshop_plus/core/localization/labelKeys.dart';
import 'package:flutter/material.dart';
import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:get/get.dart';

class PaymentTamaraScreen extends StatefulWidget {
  final String checkoutUrl;
  final String? orderId;

  const PaymentTamaraScreen({
    super.key,
    required this.checkoutUrl,
    this.orderId,
  });

  static Widget getRouteInstance() {
    final arguments = (Get.arguments as Map<String, dynamic>?) ?? {};
    return PaymentTamaraScreen(
      checkoutUrl: (arguments['checkoutUrl'] ?? arguments['url'] ?? '').toString(),
      orderId: arguments['orderId']?.toString(),
    );
  }

  @override
  State<PaymentTamaraScreen> createState() => _PaymentTamaraScreenState();
}

class _PaymentTamaraScreenState extends State<PaymentTamaraScreen> {
  double _progress = 0.0;
  bool _completed = false;

  void _handleUrl(String? rawUrl) {
    if (_completed || rawUrl == null || rawUrl.isEmpty) return;
    final lower = rawUrl.toLowerCase();
    if (lower.contains('response=order_success')) {
      _completed = true;
      if (mounted) Navigator.of(context).pop(true);
    } else if (lower.contains('response=order_cancelled') ||
        lower.contains('response=order_failed')) {
      _completed = true;
      if (mounted) Navigator.of(context).pop(false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && !_completed) {
          _completed = true;
          Navigator.of(context).pop(false);
        }
      },
      child: Scaffold(
        appBar: CustomAppbar(
          titleKey: tamaraTitleKey,
          onBackButtonTap: () {
            if (!_completed) {
              _completed = true;
              Navigator.of(context).pop(false);
            }
          },
        ),
        body: Stack(
          children: [
            if (widget.checkoutUrl.isNotEmpty)
              InAppWebView(
                initialUrlRequest: URLRequest(
                  url: WebUri(widget.checkoutUrl),
                ),
                initialSettings: InAppWebViewSettings(
                  javaScriptEnabled: true,
                  useShouldOverrideUrlLoading: true,
                  mediaPlaybackRequiresUserGesture: false,
                ),
                onProgressChanged: (controller, progress) {
                  if (mounted) {
                    setState(() {
                      _progress = progress / 100.0;
                    });
                  }
                },
                onLoadStart: (controller, url) => _handleUrl(url?.toString()),
                onLoadStop: (controller, url) => _handleUrl(url?.toString()),
                shouldOverrideUrlLoading: (controller, navigationAction) async {
                  final target = navigationAction.request.url?.toString();
                  _handleUrl(target);
                  if (_completed) {
                    return NavigationActionPolicy.CANCEL;
                  }
                  return NavigationActionPolicy.ALLOW;
                },
              ),
            if (_progress < 1.0)
              LinearProgressIndicator(
                value: _progress > 0 ? _progress : null,
                color: Theme.of(context).colorScheme.primary,
              ),
            if (widget.checkoutUrl.isEmpty)
              Center(
                child: CustomCircularProgressIndicator(
                  indicatorColor: Theme.of(context).colorScheme.primary,
                ),
              ),
          ],
        ),
      ),
    );
  }
}

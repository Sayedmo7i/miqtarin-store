import 'package:eshop_plus/commons/blocs/settingsAndLanguagesCubit.dart';
import 'package:eshop_plus/commons/widgets/customAppbar.dart';
import 'package:eshop_plus/commons/widgets/customCircularProgressIndicator.dart';
import 'package:eshop_plus/commons/widgets/error_screen.dart';
import 'package:eshop_plus/commons/widgets/safeAreaWithBottomPadding.dart';
import 'package:eshop_plus/core/api/apiEndPoints.dart';
import 'package:eshop_plus/core/api/apiService.dart';
import 'package:eshop_plus/core/constants/themeConstants.dart';
import 'package:eshop_plus/core/localization/labelKeys.dart';
import 'package:eshop_plus/core/theme/colors.dart';
import 'package:eshop_plus/utils/designConfig.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get/get.dart';

class BostaTrackingScreen extends StatefulWidget {
  final int orderId;
  final String? trackingNumber;

  const BostaTrackingScreen({
    super.key,
    required this.orderId,
    this.trackingNumber,
  });

  static Widget getRouteInstance() {
    final Map<dynamic, dynamic> arguments =
        (Get.arguments as Map<dynamic, dynamic>?) ?? {};
    final dynamic rawOrderId = arguments['orderId'];
    final int orderId = rawOrderId is int
        ? rawOrderId
        : int.tryParse(rawOrderId?.toString() ?? '0') ?? 0;

    return BostaTrackingScreen(
      orderId: orderId,
      trackingNumber: arguments['trackingNumber']?.toString(),
    );
  }

  @override
  State<BostaTrackingScreen> createState() => _BostaTrackingScreenState();
}

class _BostaTrackingScreenState extends State<BostaTrackingScreen> {
  bool _isLoading = true;
  bool _isRefreshing = false;
  String? _errorMessage;
  Map<String, dynamic>? _trackingData;

  @override
  void initState() {
    super.initState();
    _fetchTracking();
  }

  Future<void> _fetchTracking({bool refresh = false}) async {
    if (mounted) {
      setState(() {
        if (refresh && _trackingData != null) {
          _isRefreshing = true;
        } else {
          _isLoading = true;
          _errorMessage = null;
        }
      });
    }

    try {
      final queryParams = <String, dynamic>{
        'order_id': widget.orderId,
        if (widget.trackingNumber != null &&
            widget.trackingNumber!.trim().isNotEmpty)
          'tracking_number': widget.trackingNumber!.trim(),
        if (refresh) 'refresh': 1,
      };

      final response = await Api.get(
        url: ApiURL.trackBostaOrder,
        useAuthToken: true,
        queryParameters: queryParams,
      );

      final dynamic rawData = response[ApiURL.dataKey];
      if (rawData is Map<String, dynamic>) {
        if (mounted) {
          setState(() {
            _trackingData = rawData;
            _errorMessage = null;
          });
        }
      } else {
        if (mounted) {
          setState(() {
            _errorMessage = defaultErrorMessageKey;
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = e.toString();
        });
      }
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _isRefreshing = false;
        });
      }
    }
  }

  String _label(BuildContext context, String key, String fallback) {
    final value = context
        .read<SettingsAndLanguagesCubit>()
        .getTranslatedValue(labelKey: key);
    if (value.isEmpty || value == key) {
      return fallback;
    }
    return value;
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'picked_up':
        return receivedStatusColor;
      case 'in_transit':
        return processedStatusColor;
      case 'delivered':
        return deliveredStatusColor;
      case 'returned':
      case 'cancelled':
        return cancelledStatusColor;
      default:
        return pendingStatusColor;
    }
  }

  IconData _statusIcon(String status) {
    switch (status) {
      case 'picked_up':
        return Icons.inventory_2_outlined;
      case 'in_transit':
        return Icons.local_shipping_outlined;
      case 'delivered':
        return Icons.check_circle_outline_rounded;
      case 'returned':
      case 'cancelled':
        return Icons.assignment_return_outlined;
      default:
        return Icons.schedule_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    final disableAnimations = MediaQuery.of(context).disableAnimations;
    final animDuration =
        disableAnimations ? Duration.zero : const Duration(milliseconds: 280);

    return Scaffold(
      appBar: CustomAppbar(
        titleKey: bostaLiveTrackingKey,
        trailingWidget: IconButton(
          onPressed: _isRefreshing ? null : () => _fetchTracking(refresh: true),
          tooltip: _label(context, refreshTrackingKey, 'Refresh Status'),
          icon: _isRefreshing
              ? SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    color: primaryColor,
                  ),
                )
              : Icon(
                  Icons.refresh_rounded,
                  color: Theme.of(context).colorScheme.secondary,
                ),
        ),
      ),
      body: SafeAreaWithBottomPadding(
        child: AnimatedSwitcher(
          duration: animDuration,
          child: _buildBody(context),
        ),
      ),
    );
  }

  Widget _buildBody(BuildContext context) {
    if (_isLoading) {
      return Center(
        key: const ValueKey('loading'),
        child: CustomCircularProgressIndicator(
          indicatorColor: Theme.of(context).colorScheme.primary,
        ),
      );
    }

    if (_errorMessage != null && _trackingData == null) {
      return ErrorScreen(
        key: const ValueKey('error'),
        text: _errorMessage!,
        onPressed: () => _fetchTracking(refresh: true),
      );
    }

    final data = _trackingData ?? <String, dynamic>{};
    final String status = (data['status'] ?? 'pending').toString();
    final String statusLabel = (data['status_label'] ?? status).toString();
    final String trackingNumber =
        (data['tracking_number'] ?? widget.trackingNumber ?? '—').toString();
    final String currentCity = (data['current_city'] ?? '—').toString();
    final String eta = (data['estimated_delivery_date'] ?? '—').toString();
    final double codAmount =
        double.tryParse((data['cod_amount'] ?? 0).toString()) ?? 0.0;
    final bool codCollected = data['cod_collected'] == true;
    final List<dynamic> events =
        (data['events'] is List) ? (data['events'] as List) : <dynamic>[];

    final badgeColor = _statusColor(status);

    return RefreshIndicator(
      key: const ValueKey('content'),
      color: primaryColor,
      onRefresh: () => _fetchTracking(refresh: true),
      child: ListView(
        padding: const EdgeInsetsDirectional.all(appContentHorizontalPadding),
        children: [
          _buildSummaryCard(
            context: context,
            trackingNumber: trackingNumber,
            status: status,
            statusLabel: statusLabel,
            badgeColor: badgeColor,
            currentCity: currentCity,
            eta: eta,
            codAmount: codAmount,
            codCollected: codCollected,
          ),
          DesignConfig.defaultHeightSizedBox,
          _buildTimelineCard(context, events),
        ],
      ),
    );
  }

  Widget _buildSummaryCard({
    required BuildContext context,
    required String trackingNumber,
    required String status,
    required String statusLabel,
    required Color badgeColor,
    required String currentCity,
    required String eta,
    required double codAmount,
    required bool codCollected,
  }) {
    return Container(
      padding: const EdgeInsetsDirectional.all(16),
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.primaryContainer,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: primaryColor.withValues(alpha: 0.14),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _label(context, trackingIdKey, 'Tracking Number'),
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: Theme.of(context)
                                .colorScheme
                                .secondary
                                .withValues(alpha: 0.7),
                          ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      trackingNumber,
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsetsDirectional.symmetric(
                  horizontal: 12,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: badgeColor.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(999),
                  border: Border.all(color: badgeColor.withValues(alpha: 0.35)),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(_statusIcon(status), size: 16, color: badgeColor),
                    const SizedBox(width: 6),
                    Text(
                      statusLabel,
                      style: Theme.of(context).textTheme.labelMedium?.copyWith(
                            color: badgeColor,
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const Divider(height: 24),
          Row(
            children: [
              Expanded(
                child: _buildMetaTile(
                  context,
                  _label(context, currentCityKey, 'Current City'),
                  currentCity.isEmpty ? '—' : currentCity,
                ),
              ),
              Expanded(
                child: _buildMetaTile(
                  context,
                  _label(context, estimatedDeliveryKey, 'Estimated Delivery'),
                  eta.isEmpty ? '—' : eta,
                ),
              ),
            ],
          ),
          if (codAmount > 0) ...[
            const SizedBox(height: 12),
            Container(
              width: double.infinity,
              padding: const EdgeInsetsDirectional.symmetric(
                horizontal: 12,
                vertical: 10,
              ),
              decoration: BoxDecoration(
                color: (codCollected ? emeraldColor : warningColor)
                    .withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'COD: ${codAmount.toStringAsFixed(2)} EGP',
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  Text(
                    codCollected
                        ? _label(context, codCollectedKey, 'Collected')
                        : _label(
                            context,
                            codDueOnDeliveryKey,
                            'Due on Delivery',
                          ),
                    style: Theme.of(context).textTheme.labelMedium?.copyWith(
                          color: codCollected
                              ? successStatusColor
                              : pendingStatusColor,
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildMetaTile(BuildContext context, String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: Theme.of(context)
                    .colorScheme
                    .secondary
                    .withValues(alpha: 0.65),
              ),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                fontWeight: FontWeight.w600,
              ),
        ),
      ],
    );
  }

  Widget _buildTimelineCard(BuildContext context, List<dynamic> events) {
    return Container(
      padding: const EdgeInsetsDirectional.all(16),
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.primaryContainer,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: primaryColor.withValues(alpha: 0.14),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            _label(context, shipmentTimelineKey, 'Shipment Timeline'),
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.w700,
                ),
          ),
          const Divider(height: 24),
          if (events.isEmpty)
            Text(
              _label(
                context,
                noTrackingEventsYetKey,
                'Your shipment has been registered and is awaiting courier scan.',
              ),
              style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                    color: Theme.of(context)
                        .colorScheme
                        .secondary
                        .withValues(alpha: 0.75),
                  ),
            )
          else
            Column(
              children: List.generate(events.length, (index) {
                final raw = events[index];
                final event = raw is Map
                    ? Map<String, dynamic>.from(raw)
                    : <String, dynamic>{};
                final isFirst = index == 0;
                final isLast = index == events.length - 1;
                final title = (event['status_label'] ??
                        event['status'] ??
                        'Status Update')
                    .toString();
                final city = (event['city'] ?? '').toString();
                final timestamp = (event['timestamp'] ?? '').toString();

                return IntrinsicHeight(
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SizedBox(
                        width: 24,
                        child: Column(
                          children: [
                            Container(
                              width: 12,
                              height: 12,
                              margin: const EdgeInsetsDirectional.only(top: 4),
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: isFirst ? emeraldColor : primaryColor,
                                border: Border.all(
                                  color: Theme.of(context)
                                      .colorScheme
                                      .primaryContainer,
                                  width: 2,
                                ),
                              ),
                            ),
                            if (!isLast)
                              Expanded(
                                child: Container(
                                  width: 2,
                                  margin: const EdgeInsetsDirectional.symmetric(
                                    vertical: 4,
                                  ),
                                  color: primaryColor.withValues(alpha: 0.22),
                                ),
                              ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Padding(
                          padding: EdgeInsetsDirectional.only(
                            bottom: isLast ? 0 : 16,
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                title,
                                style: Theme.of(context)
                                    .textTheme
                                    .bodyMedium
                                    ?.copyWith(
                                      fontWeight: isFirst
                                          ? FontWeight.w700
                                          : FontWeight.w600,
                                    ),
                              ),
                              if (city.isNotEmpty || timestamp.isNotEmpty)
                                Padding(
                                  padding: const EdgeInsetsDirectional.only(
                                    top: 2,
                                  ),
                                  child: Text(
                                    [
                                      if (city.isNotEmpty) city,
                                      if (timestamp.isNotEmpty) timestamp,
                                    ].join(' · '),
                                    style: Theme.of(context)
                                        .textTheme
                                        .bodySmall
                                        ?.copyWith(
                                          color: Theme.of(context)
                                              .colorScheme
                                              .secondary
                                              .withValues(alpha: 0.7),
                                        ),
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                );
              }),
            ),
        ],
      ),
    );
  }
}

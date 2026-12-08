import 'package:eshop_plus/commons/models/store_region.dart';
import 'package:eshop_plus/core/theme/colors.dart';
import 'package:eshop_plus/services/region_service.dart';
import 'package:eshop_plus/ui/auth/repositories/authRepository.dart';
import 'package:flutter/material.dart';

class RegionSelectorBottomSheet extends StatefulWidget {
  final RegionService service;
  final bool isFirstLaunch;
  final bool fetchOnOpen;
  final ValueChanged<StoreRegion>? onRegionSelected;

  const RegionSelectorBottomSheet({
    super.key,
    required this.service,
    this.isFirstLaunch = false,
    this.fetchOnOpen = true,
    this.onRegionSelected,
  });

  static Future<StoreRegion?> show(
    BuildContext context, {
    RegionService? service,
    bool isFirstLaunch = false,
    bool fetchOnOpen = true,
    ValueChanged<StoreRegion>? onRegionSelected,
  }) {
    final resolvedService = service ?? RegionService.instance;
    return showModalBottomSheet<StoreRegion>(
      context: context,
      isScrollControlled: true,
      isDismissible: !isFirstLaunch,
      enableDrag: !isFirstLaunch,
      backgroundColor: Colors.transparent,
      builder: (sheetContext) => RegionSelectorBottomSheet(
        service: resolvedService,
        isFirstLaunch: isFirstLaunch,
        fetchOnOpen: fetchOnOpen,
        onRegionSelected: onRegionSelected,
      ),
    );
  }

  @override
  State<RegionSelectorBottomSheet> createState() =>
      _RegionSelectorBottomSheetState();
}

class _RegionSelectorBottomSheetState extends State<RegionSelectorBottomSheet> {
  late List<StoreRegion> _regions;
  String? _selectingCode;
  bool _loadingRegions = false;

  @override
  void initState() {
    super.initState();
    _regions = widget.service.availableRegions;
    if (widget.fetchOnOpen) {
      _refreshRegions();
    }
  }

  Future<void> _refreshRegions() async {
    setState(() => _loadingRegions = true);
    String? token;
    try {
      token = AuthRepository.getToken();
    } catch (_) {
      token = null;
    }
    final latest = await widget.service.fetchRegions(authToken: token);
    if (!mounted) return;
    setState(() {
      _regions = latest;
      _loadingRegions = false;
    });
  }

  Future<void> _handleSelect(StoreRegion region) async {
    if (_selectingCode != null) return;
    setState(() => _selectingCode = region.countryCode);

    String? token;
    try {
      token = AuthRepository.getToken();
    } catch (_) {
      token = null;
    }

    final saved = await widget.service.selectRegion(
      region.countryCode,
      authToken: token,
    );

    if (!mounted) return;
    widget.onRegionSelected?.call(saved);
    Navigator.of(context).pop(saved);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final detectedLocale = Localizations.maybeLocaleOf(context)?.languageCode;
    final isArabic =
        (detectedLocale != null &&
            detectedLocale.toLowerCase().startsWith('ar')) ||
        Directionality.of(context) == TextDirection.rtl;
    final locale = isArabic ? 'ar' : 'en';
    final activeCode = widget.service.currentRegionCode;

    final surfaceColor = isDark ? const Color(0xFF111827) : whiteColor;
    final cardSurface = isDark ? const Color(0xFF1F2937) : const Color(0xFFF8FAFC);
    final mutedText = isDark ? const Color(0xFF9CA3AF) : const Color(0xFF6B7280);
    final titleColor = isDark ? const Color(0xFFF9FAFB) : secondaryColor;

    return SafeArea(
      top: false,
      child: Container(
        decoration: BoxDecoration(
          color: surfaceColor,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        ),
        padding: const EdgeInsetsDirectional.fromSTEB(20, 12, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: mutedText.withValues(alpha: 0.35),
                  borderRadius: BorderRadius.circular(999),
                ),
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: primaryColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    Icons.public_rounded,
                    color: primaryColor,
                    size: 24,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isArabic
                            ? 'اختر دولتك أو المتجر'
                            : 'Choose Your Country or Store',
                        style: theme.textTheme.titleMedium?.copyWith(
                          color: titleColor,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        isArabic
                            ? 'لعرض المنتجات والعملة وخيارات الشحن المناسبة'
                            : 'See matching products, local currency & shipping',
                        style: theme.textTheme.bodySmall?.copyWith(
                          color: mutedText,
                        ),
                      ),
                    ],
                  ),
                ),
                if (!widget.isFirstLaunch)
                  IconButton(
                    onPressed: () => Navigator.of(context).pop(),
                    icon: Icon(Icons.close_rounded, color: mutedText),
                    tooltip: isArabic ? 'إغلاق' : 'Close',
                  ),
              ],
            ),
            if (_loadingRegions) ...[
              const SizedBox(height: 12),
              LinearProgressIndicator(
                minHeight: 2,
                color: primaryColor,
                backgroundColor: primaryColor.withValues(alpha: 0.12),
              ),
            ],
            const SizedBox(height: 16),
            ..._regions.map((region) {
              final isSelected = activeCode == region.countryCode;
              final isBusy = _selectingCode == region.countryCode;
              final desc = region.description(locale);

              return Padding(
                padding: const EdgeInsetsDirectional.only(bottom: 10),
                child: Material(
                  color: isSelected
                      ? primaryColor.withValues(alpha: isDark ? 0.22 : 0.08)
                      : cardSurface,
                  borderRadius: BorderRadius.circular(16),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(16),
                    onTap: _selectingCode == null
                        ? () => _handleSelect(region)
                        : null,
                    child: Container(
                      constraints: const BoxConstraints(minHeight: 72),
                      padding: const EdgeInsetsDirectional.symmetric(
                        horizontal: 14,
                        vertical: 12,
                      ),
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(
                          color: isSelected
                              ? primaryColor
                              : mutedText.withValues(alpha: 0.2),
                          width: isSelected ? 1.6 : 1,
                        ),
                      ),
                      child: Row(
                        children: [
                          Text(
                            region.flagEmoji,
                            style: const TextStyle(fontSize: 30),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Row(
                                  children: [
                                    Flexible(
                                      child: Text(
                                        region.displayName(locale),
                                        style: theme.textTheme.titleSmall
                                            ?.copyWith(
                                          color: titleColor,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ),
                                    if (region.isDigitalOnly) ...[
                                      const SizedBox(width: 8),
                                      Container(
                                        padding: const EdgeInsetsDirectional
                                            .symmetric(
                                          horizontal: 8,
                                          vertical: 2,
                                        ),
                                        decoration: BoxDecoration(
                                          color: goldColor.withValues(
                                            alpha: 0.28,
                                          ),
                                          borderRadius:
                                              BorderRadius.circular(999),
                                        ),
                                        child: Text(
                                          isArabic ? 'بدون شحن' : 'No Shipping',
                                          style: TextStyle(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                            color: isDark
                                                ? goldColor
                                                : const Color(0xFF78350F),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                                if (desc != null && desc.isNotEmpty) ...[
                                  const SizedBox(height: 3),
                                  Text(
                                    desc,
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: theme.textTheme.bodySmall?.copyWith(
                                      color: mutedText,
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Container(
                                padding: const EdgeInsetsDirectional.symmetric(
                                  horizontal: 8,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: primaryColor.withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  '${region.currencyCode} · ${region.currencySymbol(locale)}',
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                    color: isDark ? emeraldColor : primaryColor,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 6),
                              if (isBusy)
                                SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: primaryColor,
                                  ),
                                )
                              else if (isSelected)
                                Icon(
                                  Icons.check_circle_rounded,
                                  color: emeraldColor,
                                  size: 20,
                                ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              );
            }),
            const SizedBox(height: 4),
            Text(
              isArabic
                  ? 'يمكنك تغيير الدولة في أي وقت من الإعدادات.'
                  : 'You can change your country anytime from settings.',
              textAlign: TextAlign.center,
              style: theme.textTheme.bodySmall?.copyWith(color: mutedText),
            ),
          ],
        ),
      ),
    );
  }
}

/// Compact pill button showing active store region and opening the bottom sheet.
class RegionSwitcherChip extends StatelessWidget {
  final RegionService? service;
  final ValueChanged<StoreRegion>? onRegionSelected;

  const RegionSwitcherChip({
    super.key,
    this.service,
    this.onRegionSelected,
  });

  @override
  Widget build(BuildContext context) {
    final resolvedService = service ?? RegionService.instance;
    final locale = Localizations.localeOf(context).languageCode;

    return ValueListenableBuilder<StoreRegion?>(
      valueListenable: resolvedService.currentRegionNotifier,
      builder: (context, region, _) {
        final display = region ?? StoreRegion.defaultRegions.first;
        return InkWell(
          borderRadius: BorderRadius.circular(999),
          onTap: () => RegionSelectorBottomSheet.show(
            context,
            service: resolvedService,
            onRegionSelected: onRegionSelected,
          ),
          child: Container(
            constraints: const BoxConstraints(minHeight: 40),
            padding: const EdgeInsetsDirectional.symmetric(
              horizontal: 10,
              vertical: 6,
            ),
            decoration: BoxDecoration(
              color: primaryColor.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(999),
              border: Border.all(color: primaryColor.withValues(alpha: 0.25)),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(display.flagEmoji, style: const TextStyle(fontSize: 16)),
                const SizedBox(width: 6),
                Text(
                  display.currencySymbol(locale),
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: primaryColor,
                  ),
                ),
                const SizedBox(width: 2),
                Icon(
                  Icons.keyboard_arrow_down_rounded,
                  size: 16,
                  color: primaryColor,
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}

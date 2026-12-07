import 'package:eshop_plus/commons/models/store_region.dart';
import 'package:eshop_plus/commons/widgets/region_selector_bottom_sheet.dart';
import 'package:eshop_plus/services/region_service.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  group('StoreRegion model', () {
    test('formats prices and applies exchange rate or override', () {
      const sa = StoreRegion(
        id: 2,
        nameAr: 'المملكة العربية السعودية',
        nameEn: 'Saudi Arabia',
        countryCode: 'SA',
        flagEmoji: '🇸🇦',
        currencyCode: 'SAR',
        currencySymbolAr: 'ر.س',
        currencySymbolEn: 'SAR',
        exchangeRate: 0.075,
      );

      expect(sa.displayName('ar'), 'المملكة العربية السعودية');
      expect(sa.displayName('en'), 'Saudi Arabia');
      expect(sa.convertPrice(1000), 75.0);
      expect(sa.convertPrice(1000, priceOverride: 99.5), 99.5);
      expect(sa.formatPrice(1000, locale: 'ar'), '75.00 ر.س');
      expect(sa.formatPrice(1000, locale: 'en'), 'SAR 75.00');
    });

    test('parses JSON payload with digital-only flag', () {
      final digital = StoreRegion.fromJson({
        'id': 3,
        'name_ar': 'متجر المنتجات الرقمية',
        'name_en': 'Digital Products Store',
        'country_code': 'digital',
        'flag_emoji': '💻',
        'currency_code': 'usd',
        'currency_symbol_ar': '\$',
        'currency_symbol_en': '\$',
        'exchange_rate': 0.02,
        'is_digital_only': true,
      });

      expect(digital.countryCode, 'DIGITAL');
      expect(digital.currencyCode, 'USD');
      expect(digital.isDigitalOnly, isTrue);
    });
  });

  group('RegionService persistence', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
    });

    test('starts unselected and persists selected region across reloads', () async {
      final prefs = await SharedPreferences.getInstance();
      final service = RegionService.testable(prefs: prefs);
      await service.init(prefs: prefs);

      expect(service.hasSelectedRegion, isFalse);
      expect(service.currentRegion, isNull);
      expect(service.availableRegions.length, 3);

      final selected = await service.selectRegion(
        'SA',
        syncWithBackend: false,
      );
      expect(selected.countryCode, 'SA');
      expect(service.hasSelectedRegion, isTrue);
      expect(service.currentRegionCode, 'SA');
      expect(prefs.getString(RegionService.selectedRegionCodeKey), 'SA');

      // Simulate cold app restart with same SharedPreferences.
      final restartedService = RegionService.testable(prefs: prefs);
      await restartedService.init(prefs: prefs);
      expect(restartedService.hasSelectedRegion, isTrue);
      expect(restartedService.currentRegion?.countryCode, 'SA');
      expect(restartedService.currentRegion?.currencyCode, 'SAR');
    });

    test('switches to digital-only store and clears selection', () async {
      final prefs = await SharedPreferences.getInstance();
      final service = RegionService.testable(prefs: prefs);
      await service.init(prefs: prefs);

      final digital = await service.selectRegion(
        'DIGITAL',
        syncWithBackend: false,
      );
      expect(digital.isDigitalOnly, isTrue);
      expect(service.currentRegion?.isDigitalOnly, isTrue);

      await service.clearSelection();
      expect(service.hasSelectedRegion, isFalse);
      expect(service.currentRegion, isNull);
    });
  });

  group('RegionSelectorBottomSheet widget', () {
    testWidgets('renders default regions in Arabic RTL and selects region', (
      WidgetTester tester,
    ) async {
      SharedPreferences.setMockInitialValues({});
      final prefs = await SharedPreferences.getInstance();
      final service = RegionService.testable(prefs: prefs);
      await service.init(prefs: prefs);

      StoreRegion? picked;

      await tester.pumpWidget(
        MaterialApp(
          home: Directionality(
            textDirection: TextDirection.rtl,
            child: Scaffold(
              body: SingleChildScrollView(
                child: RegionSelectorBottomSheet(
                  service: service,
                  isFirstLaunch: true,
                  fetchOnOpen: false,
                  onRegionSelected: (region) => picked = region,
                ),
              ),
            ),
          ),
        ),
      );

      await tester.pumpAndSettle();

      expect(find.text('اختر دولتك أو المتجر'), findsOneWidget);
      expect(find.text('مصر'), findsOneWidget);
      expect(find.text('المملكة العربية السعودية'), findsOneWidget);
      expect(find.text('متجر المنتجات الرقمية'), findsOneWidget);
      expect(find.text('بدون شحن'), findsOneWidget);

      await tester.tap(find.text('المملكة العربية السعودية'));
      await tester.pumpAndSettle();

      expect(picked?.countryCode, 'SA');
      expect(service.currentRegionCode, 'SA');
    });
  });
}

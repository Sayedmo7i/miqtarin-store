import 'package:eshopplus_seller/screens/products/magic_input_screen.dart';
import 'package:eshopplus_seller/screens/products/models/magic_input_result.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('MagicInputResult model', () {
    test('parses fields, smart audit arrays, and completion percentage', () {
      final result = MagicInputResult.fromApiResponse({
        'error': false,
        'data': {
          'fallback': true,
          'provider': 'gemini',
          'fields': {
            'name_ar': 'سماعة لاسلكية برو X9',
            'name_en': 'Wireless Pro X9',
            'price': 2300,
            'special_price': 1850,
            'stock': 35,
            'sku': 'MQ-X9-PRO',
          },
          'audit': {
            'completion_percent': 73,
            'filled_fields': [
              {
                'key': 'price',
                'label_ar': 'السعر الأساسي',
                'label_en': 'Price',
                'value': 2300,
              },
            ],
            'missing_fields': [
              {
                'key': 'pro_input_image',
                'label_ar': 'صورة المنتج الرئيسية',
                'label_en': 'Main Product Image',
                'reason_ar': 'يتطلب رفع صورة عالية الجودة للمنتج يدوياً.',
              },
            ],
          },
        },
      });

      expect(result.stringField('name_ar'), 'سماعة لاسلكية برو X9');
      expect(result.numericField('price'), '2300');
      expect(result.numericField('special_price'), '1850');
      expect(result.numericField('stock'), '35');
      expect(result.completionPercent, 73);
      expect(result.filledFields, hasLength(1));
      expect(result.missingFields, hasLength(1));
      expect(result.usedFallback, isTrue);
    });
  });

  group('MagicInputScreen widget', () {
    testWidgets('validates short text, analyzes via callback, and returns result on apply',
        (tester) async {
      MagicInputResult? poppedResult;

      await tester.pumpWidget(
        MaterialApp(
          home: Directionality(
            textDirection: TextDirection.rtl,
            child: Builder(
              builder: (context) => Scaffold(
                body: Center(
                  child: ElevatedButton(
                    onPressed: () async {
                      poppedResult = await Navigator.of(context).push<MagicInputResult>(
                        MaterialPageRoute(
                          builder: (_) => MagicInputScreen(
                            onAnalyze: (rawText) async {
                              return {
                                'error': false,
                                'data': {
                                  'provider': 'gemini',
                                  'fallback': false,
                                  'fields': {
                                    'name_ar': 'سماعة لاسلكية برو X9',
                                    'name_en': 'Pro X9 Headset',
                                    'price': 2300,
                                    'special_price': 1850,
                                    'stock': 35,
                                    'sku': 'MQ-X9-PRO',
                                  },
                                  'audit': {
                                    'completion_percent': 82,
                                    'filled_fields': [
                                      {
                                        'key': 'name_ar',
                                        'label_ar': 'اسم المنتج (AR)',
                                        'value': 'سماعة لاسلكية برو X9',
                                      },
                                      {
                                        'key': 'price',
                                        'label_ar': 'السعر الأساسي',
                                        'value': 2300,
                                      },
                                    ],
                                    'missing_fields': [
                                      {
                                        'key': 'pro_input_image',
                                        'label_ar': 'صورة المنتج الرئيسية',
                                        'reason_ar': 'يرجى رفع صورة المنتج يدوياً.',
                                      },
                                    ],
                                  },
                                },
                              };
                            },
                          ),
                        ),
                      );
                    },
                    child: const Text('فتح الإدخال السحري'),
                  ),
                ),
              ),
            ),
          ),
        ),
      );

      await tester.tap(find.text('فتح الإدخال السحري'));
      await tester.pumpAndSettle();

      // Empty submit shows Arabic validation error
      await tester.tap(find.text('تحليل وتعبئة البيانات بالذكاء الاصطناعي'));
      await tester.pump();
      expect(
        find.textContaining('يرجى إدخال وصف المنتج أو رسالة المورد أولاً'),
        findsOneWidget,
      );

      // Load sample and analyze
      await tester.tap(find.text('تحميل مثال'));
      await tester.pump();

      await tester.tap(find.text('تحليل وتعبئة البيانات بالذكاء الاصطناعي'));
      await tester.pumpAndSettle();

      expect(find.text('بطاقة التدقيق الذكي'), findsOneWidget);
      expect(find.text('اكتمال 82%'), findsOneWidget);
      expect(find.text('حقول تم تعبئتها تلقائياً (2)'), findsOneWidget);
      expect(find.text('تحتاج مراجعة أو إدخال يدوي (1)'), findsOneWidget);

      // Scroll to and tap Apply button
      final applyBtn = find.text('تطبيق البيانات على نموذج المنتج');
      await tester.ensureVisible(applyBtn);
      await tester.tap(applyBtn);
      await tester.pumpAndSettle();

      expect(poppedResult, isNotNull);
      expect(poppedResult!.stringField('sku'), 'MQ-X9-PRO');
      expect(poppedResult!.numericField('price'), '2300');
    });
  });
}

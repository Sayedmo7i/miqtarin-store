import 'package:eshop_plus/screens/ai_assistant/cubit/ai_assistant_cubit.dart';
import 'package:eshop_plus/screens/ai_assistant/models/ai_chat_models.dart';
import 'package:eshop_plus/widgets/ai_chat_bubble.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakeAiAssistantRepository implements AiAssistantRepository {
  final List<AiChatMessage> _stored = [
    const AiChatMessage(
      id: 1,
      role: 'assistant',
      content: 'أهلاً بك في متجر مقترن! كيف أساعدك؟',
      intent: 'greeting',
      dialect: 'msa',
    ),
  ];

  bool shouldThrowRateLimit = false;
  String? lastDialectSent;

  @override
  Future<Map<String, dynamic>> fetchHistory({
    String? sessionId,
    int limit = 30,
  }) async {
    return {
      'error': false,
      'session_id': sessionId ?? 'test_session_1',
      'messages': _stored.map((m) => m.toJson()).toList(),
    };
  }

  @override
  Future<Map<String, dynamic>> sendChat({
    required String message,
    required String dialect,
    String? sessionId,
    int? storeId,
  }) async {
    lastDialectSent = dialect;
    if (shouldThrowRateLimit) {
      throw Exception('rateLimit');
    }

    return {
      'error': false,
      'data': {
        'session_id': sessionId ?? 'test_session_1',
        'reply': 'وجدنا لك سماعة بلوتوث مناسبة جداً.',
        'intent': 'product_search',
        'dialect': dialect,
        'blocked': false,
        'products': [
          {
            'id': 42,
            'name': 'سماعة مقترن برو',
            'slug': 'muqtarin-pro-headset',
            'short_description': 'عزل ضوضاء احترافي',
            'price': 1500,
            'special_price': 1200,
            'discount_percent': 20,
            'currency': 'ج.م',
            'image': '',
          },
        ],
      },
    };
  }

  @override
  Future<Map<String, dynamic>> clearHistory({String? sessionId}) async {
    _stored.clear();
    return {'error': false, 'deleted': 1};
  }
}

void main() {
  group('AiRecommendedProduct & AiChatMessage models', () {
    test('parses discount and effective price cleanly', () {
      final product = AiRecommendedProduct.fromJson({
        'id': '17',
        'name': 'ساعة ذكية',
        'slug': 'smart-watch',
        'short_description': 'شاشة AMOLED',
        'price': '2000',
        'special_price': 1600,
        'discount_percent': 20,
        'currency': 'ج.م',
      });

      expect(product.id, 17);
      expect(product.hasDiscount, isTrue);
      expect(product.effectivePrice, 1600.0);
      expect(product.discountPercent, 20);
      expect(product.toJson()['slug'], 'smart-watch');
    });

    test('parses AiChatMessage with nested products and blocked flag', () {
      final message = AiChatMessage.fromJson({
        'id': 5,
        'role': 'assistant',
        'content': 'تم حظر الطلب حفاظاً على الأمان',
        'intent': 'security_blocked',
        'dialect': 'gulf',
        'is_blocked': true,
        'products': [
          {'id': 1, 'name': 'منتج', 'price': 100},
        ],
      });

      expect(message.isUser, isFalse);
      expect(message.blocked, isTrue);
      expect(message.dialect, 'gulf');
      expect(message.products, hasLength(1));
      expect(message.products.first.effectivePrice, 100.0);
    });
  });

  group('AiAssistantCubit', () {
    test('loads history, switches dialect, sends message, and clears', () async {
      final repo = _FakeAiAssistantRepository();
      final cubit = AiAssistantCubit(repository: repo);

      await cubit.loadHistory();
      expect(cubit.state.messages, hasLength(1));
      expect(cubit.state.sessionId, 'test_session_1');

      cubit.setDialect('egyptian');
      expect(cubit.state.selectedDialect, 'egyptian');

      await cubit.sendMessage('عايز سماعة بلوتوث');
      expect(repo.lastDialectSent, 'egyptian');
      expect(cubit.state.messages, hasLength(3));
      expect(cubit.state.messages.last.isUser, isFalse);
      expect(cubit.state.messages.last.products, hasLength(1));
      expect(cubit.state.messages.last.products.first.id, 42);

      await cubit.clearHistory();
      expect(cubit.state.messages, isEmpty);

      await cubit.close();
    });

    test('maps rateLimit error to friendly Arabic text', () async {
      final repo = _FakeAiAssistantRepository()..shouldThrowRateLimit = true;
      final cubit = AiAssistantCubit(repository: repo);

      await cubit.sendMessage('مرحبا');
      expect(cubit.state.isSending, isFalse);
      expect(
        cubit.state.errorMessage,
        contains('تم تجاوز الحد المسموح للرسائل مؤقتاً'),
      );

      await cubit.close();
    });
  });

  group('AiChatBubble widget', () {
    testWidgets('renders RTL assistant message, product card, and order callback',
        (tester) async {
      AiRecommendedProduct? tappedProduct;
      const msg = AiChatMessage(
        role: 'assistant',
        content: 'إليك أفضل ترشيح لك:',
        products: [
          AiRecommendedProduct(
            id: 99,
            name: 'سماعة برو اللاسلكية',
            slug: 'wireless-pro',
            shortDescription: 'بطارية طويلة',
            price: 1500,
            specialPrice: 1200,
            discountPercent: 20,
            currency: 'ج.م',
          ),
        ],
      );

      await tester.pumpWidget(
        MaterialApp(
          home: Directionality(
            textDirection: TextDirection.rtl,
            child: Scaffold(
              body: AiChatBubble(
                message: msg,
                onOrderNowTap: (p) => tappedProduct = p,
              ),
            ),
          ),
        ),
      );

      expect(find.text('مقترن الذكي'), findsOneWidget);
      expect(find.text('إليك أفضل ترشيح لك:'), findsOneWidget);
      expect(find.text('سماعة برو اللاسلكية'), findsOneWidget);
      expect(find.text('1200 ج.م'), findsOneWidget);
      expect(find.text('-20%'), findsOneWidget);
      expect(find.text('اطلب الآن'), findsOneWidget);

      await tester.tap(find.text('اطلب الآن'));
      await tester.pump();
      expect(tappedProduct?.id, 99);
    });
  });
}

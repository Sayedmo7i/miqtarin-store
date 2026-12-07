import 'dart:math';

import 'package:eshop_plus/core/api/apiEndPoints.dart';
import 'package:eshop_plus/core/api/apiService.dart';
import 'package:eshop_plus/core/constants/hiveConstants.dart';
import 'package:eshop_plus/screens/ai_assistant/models/ai_chat_models.dart';
import 'package:eshop_plus/ui/auth/repositories/authRepository.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:hive/hive.dart';

class AiAssistantState {
  final List<AiChatMessage> messages;
  final bool isLoading;
  final bool isSending;
  final bool isClearing;
  final String selectedDialect;
  final String? sessionId;
  final String? errorMessage;

  const AiAssistantState({
    this.messages = const [],
    this.isLoading = false,
    this.isSending = false,
    this.isClearing = false,
    this.selectedDialect = 'msa',
    this.sessionId,
    this.errorMessage,
  });

  AiAssistantState copyWith({
    List<AiChatMessage>? messages,
    bool? isLoading,
    bool? isSending,
    bool? isClearing,
    String? selectedDialect,
    String? sessionId,
    String? errorMessage,
    bool clearError = false,
  }) {
    return AiAssistantState(
      messages: messages ?? this.messages,
      isLoading: isLoading ?? this.isLoading,
      isSending: isSending ?? this.isSending,
      isClearing: isClearing ?? this.isClearing,
      selectedDialect: selectedDialect ?? this.selectedDialect,
      sessionId: sessionId ?? this.sessionId,
      errorMessage: clearError ? null : (errorMessage ?? this.errorMessage),
    );
  }
}

abstract class AiAssistantRepository {
  Future<Map<String, dynamic>> fetchHistory({
    String? sessionId,
    int limit = 30,
  });

  Future<Map<String, dynamic>> sendChat({
    required String message,
    required String dialect,
    String? sessionId,
    int? storeId,
  });

  Future<Map<String, dynamic>> clearHistory({String? sessionId});
}

class DefaultAiAssistantRepository implements AiAssistantRepository {
  bool get _hasAuthToken {
    try {
      if (!Hive.isBoxOpen(authBoxKey)) return false;
      return AuthRepository.getToken().isNotEmpty;
    } catch (_) {
      return false;
    }
  }

  @override
  Future<Map<String, dynamic>> fetchHistory({
    String? sessionId,
    int limit = 30,
  }) {
    return Api.get(
      url: ApiURL.aiHistory,
      useAuthToken: _hasAuthToken,
      queryParameters: {
        'limit': limit,
        if (sessionId != null && sessionId.isNotEmpty) 'session_id': sessionId,
      },
    );
  }

  @override
  Future<Map<String, dynamic>> sendChat({
    required String message,
    required String dialect,
    String? sessionId,
    int? storeId,
  }) {
    return Api.post(
      url: ApiURL.aiChat,
      useAuthToken: _hasAuthToken,
      body: {
        'message': message,
        'dialect': dialect,
        if (sessionId != null && sessionId.isNotEmpty) 'session_id': sessionId,
        if (storeId != null && storeId > 0) 'store_id': storeId,
      },
    );
  }

  @override
  Future<Map<String, dynamic>> clearHistory({String? sessionId}) {
    return Api.delete(
      url: ApiURL.aiClear,
      useAuthToken: _hasAuthToken,
      queryParameters: {
        if (sessionId != null && sessionId.isNotEmpty) 'session_id': sessionId,
      },
    );
  }
}

class AiAssistantCubit extends Cubit<AiAssistantState> {
  static const String _sessionBoxKey = 'ai_assistant_session_id';
  static const String _dialectBoxKey = 'ai_assistant_dialect';

  final AiAssistantRepository _repository;

  AiAssistantCubit({AiAssistantRepository? repository})
      : _repository = repository ?? DefaultAiAssistantRepository(),
        super(AiAssistantState(selectedDialect: _readSavedDialect()));

  static String _readSavedDialect() {
    try {
      if (Hive.isBoxOpen(settingsBoxKey)) {
        final saved = Hive.box(settingsBoxKey).get(_dialectBoxKey)?.toString();
        if (saved == 'msa' || saved == 'egyptian' || saved == 'gulf') {
          return saved!;
        }
      }
    } catch (_) {}
    return 'msa';
  }

  String? _resolveSessionId() {
    try {
      if (Hive.isBoxOpen(authBoxKey) && AuthRepository.getToken().isNotEmpty) {
        // Let backend resolve authenticated user:<id> session securely
        return null;
      }
      if (Hive.isBoxOpen(settingsBoxKey)) {
        final box = Hive.box(settingsBoxKey);
        final existing = box.get(_sessionBoxKey)?.toString();
        if (existing != null && existing.isNotEmpty) {
          return existing;
        }
        final random = Random.secure();
        final generated =
            'mob_${DateTime.now().millisecondsSinceEpoch}_${random.nextInt(999999)}';
        box.put(_sessionBoxKey, generated);
        return generated;
      }
    } catch (_) {}
    return state.sessionId;
  }

  void setDialect(String dialect) {
    if (dialect != 'msa' && dialect != 'egyptian' && dialect != 'gulf') return;
    try {
      if (Hive.isBoxOpen(settingsBoxKey)) {
        Hive.box(settingsBoxKey).put(_dialectBoxKey, dialect);
      }
    } catch (_) {}
    emit(state.copyWith(selectedDialect: dialect, clearError: true));
  }

  Future<void> loadHistory() async {
    emit(state.copyWith(isLoading: true, clearError: true));
    try {
      final sessionId = _resolveSessionId();
      final response = await _repository.fetchHistory(
        sessionId: sessionId,
        limit: 30,
      );

      final rawMessages = response['messages'];
      final List<AiChatMessage> parsed = [];
      if (rawMessages is List) {
        for (final item in rawMessages) {
          if (item is Map<String, dynamic>) {
            parsed.add(AiChatMessage.fromJson(item));
          } else if (item is Map) {
            parsed.add(AiChatMessage.fromJson(Map<String, dynamic>.from(item)));
          }
        }
      }

      emit(
        state.copyWith(
          isLoading: false,
          messages: parsed,
          sessionId: response['session_id']?.toString() ?? sessionId,
        ),
      );
    } catch (e) {
      emit(
        state.copyWith(
          isLoading: false,
          errorMessage: _friendlyError(e),
        ),
      );
    }
  }

  Future<void> sendMessage(String rawText, {int? storeId}) async {
    final text = rawText.trim();
    if (text.isEmpty || state.isSending) return;

    final userMessage = AiChatMessage(
      role: 'user',
      content: text,
      dialect: state.selectedDialect,
      createdAt: DateTime.now(),
    );

    emit(
      state.copyWith(
        messages: [...state.messages, userMessage],
        isSending: true,
        clearError: true,
      ),
    );

    try {
      final sessionId = _resolveSessionId();
      final response = await _repository.sendChat(
        message: text,
        dialect: state.selectedDialect,
        sessionId: sessionId,
        storeId: storeId,
      );

      final rawData = response['data'];
      final Map<String, dynamic> data = rawData is Map<String, dynamic>
          ? rawData
          : (rawData is Map ? Map<String, dynamic>.from(rawData) : response);

      final assistantMessage = AiChatMessage(
        role: 'assistant',
        content: (data['reply'] ?? '').toString(),
        intent: data['intent']?.toString(),
        dialect: (data['dialect'] ?? state.selectedDialect).toString(),
        products: _parseProducts(data['products']),
        blocked: data['blocked'] == true,
        createdAt: DateTime.now(),
      );

      emit(
        state.copyWith(
          messages: [...state.messages, assistantMessage],
          isSending: false,
          sessionId: data['session_id']?.toString() ?? sessionId,
        ),
      );
    } catch (e) {
      final errorMsg = _friendlyError(e);
      emit(
        state.copyWith(
          isSending: false,
          errorMessage: errorMsg,
        ),
      );
    }
  }

  Future<void> clearHistory() async {
    if (state.isClearing) return;
    emit(state.copyWith(isClearing: true, clearError: true));
    try {
      final sessionId = _resolveSessionId();
      await _repository.clearHistory(sessionId: sessionId);
      emit(
        state.copyWith(
          isClearing: false,
          messages: const [],
        ),
      );
    } catch (e) {
      emit(
        state.copyWith(
          isClearing: false,
          errorMessage: _friendlyError(e),
        ),
      );
    }
  }

  List<AiRecommendedProduct> _parseProducts(dynamic rawProducts) {
    final List<AiRecommendedProduct> list = [];
    if (rawProducts is List) {
      for (final item in rawProducts) {
        if (item is Map<String, dynamic>) {
          list.add(AiRecommendedProduct.fromJson(item));
        } else if (item is Map) {
          list.add(
            AiRecommendedProduct.fromJson(Map<String, dynamic>.from(item)),
          );
        }
      }
    }
    return list;
  }

  String _friendlyError(Object e) {
    final msg = e.toString();
    if (msg.contains('rateLimit')) {
      return 'تم تجاوز الحد المسموح للرسائل مؤقتاً. يرجى الانتظار دقيقة واحدة.';
    }
    if (msg.contains('noInternet')) {
      return 'لا يوجد اتصال بالإنترنت حالياً. يرجى التحقق والمحاولة مجدداً.';
    }
    return msg.isNotEmpty
        ? msg
        : 'تعذر التواصل مع المساعد الذكي الآن. يرجى المحاولة مجدداً.';
  }
}

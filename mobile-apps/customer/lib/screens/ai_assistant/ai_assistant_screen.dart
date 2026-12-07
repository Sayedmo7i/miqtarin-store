import 'package:eshop_plus/commons/blocs/storesCubit.dart';
import 'package:eshop_plus/core/theme/colors.dart';
import 'package:eshop_plus/screens/ai_assistant/cubit/ai_assistant_cubit.dart';
import 'package:eshop_plus/utils/utils.dart';
import 'package:eshop_plus/widgets/ai_chat_bubble.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class AiAssistantScreen extends StatefulWidget {
  const AiAssistantScreen({super.key});

  static Widget getRouteInstance() {
    return BlocProvider(
      create: (_) => AiAssistantCubit()..loadHistory(),
      child: const AiAssistantScreen(),
    );
  }

  @override
  State<AiAssistantScreen> createState() => _AiAssistantScreenState();
}

class _AiAssistantScreenState extends State<AiAssistantScreen> {
  final TextEditingController _inputController = TextEditingController();
  final ScrollController _scrollController = ScrollController();

  static const List<Map<String, String>> _dialects = [
    {'id': 'msa', 'label': 'الفصحى'},
    {'id': 'egyptian', 'label': 'المصرية'},
    {'id': 'gulf', 'label': 'الخليجية'},
  ];

  static const List<String> _quickPrompts = [
    'أفضل العروض المتوفرة',
    'أبحث عن سماعات بلوتوث',
    'ما هي سياسة الشحن والتوصيل؟',
    'ما هي سياسة الإرجاع؟',
    'ما طرق الدفع المتاحة؟',
  ];

  @override
  void dispose() {
    _inputController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  int? _resolveStoreId() {
    try {
      return context.read<StoresCubit>().getDefaultStore().id;
    } catch (_) {
      return null;
    }
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || !_scrollController.hasClients) return;
      final reduceMotion = MediaQuery.maybeOf(context)?.disableAnimations ?? false;
      final target = _scrollController.position.maxScrollExtent;
      if (reduceMotion) {
        _scrollController.jumpTo(target);
      } else {
        _scrollController.animateTo(
          target,
          duration: const Duration(milliseconds: 240),
          curve: Curves.easeOut,
        );
      }
    });
  }

  void _sendPrompt([String? overrideText]) {
    final text = (overrideText ?? _inputController.text).trim();
    if (text.isEmpty) return;
    if (overrideText == null) {
      _inputController.clear();
    }
    context.read<AiAssistantCubit>().sendMessage(
          text,
          storeId: _resolveStoreId(),
        );
  }

  Future<void> _confirmClear(BuildContext context) async {
    final cubit = context.read<AiAssistantCubit>();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('مسح المحادثة'),
        content: const Text('هل تريد مسح سجل هذه المحادثة بالكامل؟'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('إلغاء'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: errorColor,
              foregroundColor: Colors.white,
            ),
            child: const Text('مسح'),
          ),
        ],
      ),
    );
    if (confirmed == true && mounted) {
      cubit.clearHistory();
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: primaryColor,
        foregroundColor: Colors.white,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          tooltip: 'رجوع',
          onPressed: () => Utils.popNavigation(context),
        ),
        title: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                color: goldColor.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: goldColor.withValues(alpha: 0.5)),
              ),
              child: Icon(
                Icons.auto_awesome_rounded,
                color: goldColor,
                size: 20,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text(
                    'مساعد مقترن الذكي',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                      color: Colors.white,
                    ),
                  ),
                  Row(
                    children: [
                      Container(
                        width: 7,
                        height: 7,
                        decoration: BoxDecoration(
                          color: emeraldColor,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 5),
                      Text(
                        'مساعد تسوق فوري بالعربية',
                        style: TextStyle(
                          fontSize: 11,
                          color: Colors.white.withValues(alpha: 0.85),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          BlocBuilder<AiAssistantCubit, AiAssistantState>(
            builder: (context, state) {
              return IconButton(
                icon: state.isClearing
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.delete_sweep_outlined),
                tooltip: 'مسح المحادثة',
                onPressed: state.isClearing || state.messages.isEmpty
                    ? null
                    : () => _confirmClear(context),
              );
            },
          ),
        ],
      ),
      body: BlocConsumer<AiAssistantCubit, AiAssistantState>(
        listener: (context, state) {
          if (state.messages.isNotEmpty || state.isSending) {
            _scrollToBottom();
          }
          if (state.errorMessage != null && state.errorMessage!.isNotEmpty) {
            Utils.showSnackBar(
              context: context,
              message: state.errorMessage!,
            );
          }
        },
        builder: (context, state) {
          return Column(
            children: [
              // Dialect Selector Bar
              Container(
                width: double.infinity,
                padding: const EdgeInsetsDirectional.symmetric(
                  horizontal: 14,
                  vertical: 10,
                ),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF131B18) : const Color(0xFFF6F8F7),
                  border: Border(
                    bottom: BorderSide(
                      color: isDark
                          ? Colors.white.withValues(alpha: 0.08)
                          : primaryColor.withValues(alpha: 0.1),
                    ),
                  ),
                ),
                child: Row(
                  children: [
                    Text(
                      'اللهجة:',
                      style: theme.textTheme.labelMedium?.copyWith(
                        fontWeight: FontWeight.w700,
                        color: isDark ? Colors.white70 : secondaryColor,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: Row(
                          children: _dialects.map((dialect) {
                            final isSelected =
                                state.selectedDialect == dialect['id'];
                            return Padding(
                              padding: const EdgeInsetsDirectional.only(end: 8),
                              child: ChoiceChip(
                                label: Text(dialect['label']!),
                                selected: isSelected,
                                onSelected: (_) => context
                                    .read<AiAssistantCubit>()
                                    .setDialect(dialect['id']!),
                                selectedColor: primaryColor,
                                backgroundColor: isDark
                                    ? const Color(0xFF1F2A26)
                                    : Colors.white,
                                labelStyle: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                  color: isSelected
                                      ? Colors.white
                                      : (isDark ? Colors.white70 : secondaryColor),
                                ),
                                side: BorderSide(
                                  color: isSelected
                                      ? primaryColor
                                      : primaryColor.withValues(alpha: 0.2),
                                ),
                                visualDensity: VisualDensity.compact,
                              ),
                            );
                          }).toList(),
                        ),
                      ),
                    ),
                  ],
                ),
              ),

              // Messages Area
              Expanded(
                child: state.isLoading
                    ? Center(
                        child: CircularProgressIndicator(color: primaryColor),
                      )
                    : state.messages.isEmpty
                        ? _buildWelcomeEmptyState(context, state.isSending)
                        : ListView.separated(
                            controller: _scrollController,
                            padding: const EdgeInsetsDirectional.fromSTEB(
                              14,
                              16,
                              14,
                              16,
                            ),
                            itemCount:
                                state.messages.length + (state.isSending ? 1 : 0),
                            separatorBuilder: (_, __) =>
                                const SizedBox(height: 12),
                            itemBuilder: (context, index) {
                              if (index >= state.messages.length) {
                                return const _TypingIndicatorBubble();
                              }
                              return AiChatBubble(
                                message: state.messages[index],
                              );
                            },
                          ),
              ),

              // Quick suggestions strip when chat is active
              if (state.messages.isNotEmpty)
                Container(
                  height: 44,
                  padding: const EdgeInsetsDirectional.symmetric(horizontal: 10),
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: _quickPrompts.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 8),
                    itemBuilder: (context, index) {
                      final prompt = _quickPrompts[index];
                      return ActionChip(
                        label: Text(
                          prompt,
                          style: const TextStyle(fontSize: 12),
                        ),
                        onPressed: state.isSending
                            ? null
                            : () => _sendPrompt(prompt),
                        backgroundColor: isDark
                            ? const Color(0xFF1A2220)
                            : const Color(0xFFF3F6F4),
                        side: BorderSide(
                          color: primaryColor.withValues(alpha: 0.2),
                        ),
                      );
                    },
                  ),
                ),

              // Composer Bar
              SafeArea(
                top: false,
                child: Container(
                  padding: const EdgeInsetsDirectional.fromSTEB(12, 8, 12, 10),
                  decoration: BoxDecoration(
                    color: isDark ? const Color(0xFF141B19) : Colors.white,
                    border: Border(
                      top: BorderSide(
                        color: isDark
                            ? Colors.white.withValues(alpha: 0.08)
                            : primaryColor.withValues(alpha: 0.12),
                      ),
                    ),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _inputController,
                          minLines: 1,
                          maxLines: 4,
                          maxLength: 1000,
                          textInputAction: TextInputAction.send,
                          onSubmitted: (_) => _sendPrompt(),
                          decoration: InputDecoration(
                            counterText: '',
                            hintText: 'اكتب سؤالك عن المنتجات أو الشحن...',
                            filled: true,
                            fillColor: isDark
                                ? const Color(0xFF1F2825)
                                : const Color(0xFFF6F8F7),
                            contentPadding: const EdgeInsetsDirectional.symmetric(
                              horizontal: 14,
                              vertical: 12,
                            ),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(14),
                              borderSide: BorderSide(
                                color: primaryColor.withValues(alpha: 0.18),
                              ),
                            ),
                            enabledBorder: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(14),
                              borderSide: BorderSide(
                                color: primaryColor.withValues(alpha: 0.18),
                              ),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(14),
                              borderSide: BorderSide(
                                color: primaryColor,
                                width: 1.5,
                              ),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      SizedBox(
                        width: 48,
                        height: 48,
                        child: ElevatedButton(
                          onPressed: state.isSending ? null : () => _sendPrompt(),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: primaryColor,
                            foregroundColor: Colors.white,
                            padding: EdgeInsets.zero,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                            ),
                            elevation: 0,
                          ),
                          child: state.isSending
                              ? const SizedBox(
                                  width: 20,
                                  height: 20,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Icon(Icons.send_rounded, size: 22),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _buildWelcomeEmptyState(BuildContext context, bool isSending) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return SingleChildScrollView(
      padding: const EdgeInsetsDirectional.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          const SizedBox(height: 16),
          Container(
            width: 68,
            height: 68,
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [primaryColor, emeraldColor],
                begin: AlignmentDirectional.topStart,
                end: AlignmentDirectional.bottomEnd,
              ),
              borderRadius: BorderRadius.circular(20),
              boxShadow: [
                BoxShadow(
                  color: primaryColor.withValues(alpha: 0.25),
                  blurRadius: 14,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: Icon(
              Icons.auto_awesome_rounded,
              color: goldColor,
              size: 34,
            ),
          ),
          const SizedBox(height: 14),
          Text(
            'أهلاً بك في مساعد مقترن الذكي',
            textAlign: TextAlign.center,
            style: theme.textTheme.titleMedium?.copyWith(
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            'اسألني عن أي منتج، قارن الأسعار، أو استفسر عن الشحن والإرجاع وطرق الدفع.',
            textAlign: TextAlign.center,
            style: theme.textTheme.bodyMedium?.copyWith(
              color: isDark ? Colors.white70 : Colors.grey[700],
              height: 1.5,
            ),
          ),
          const SizedBox(height: 22),
          Align(
            alignment: AlignmentDirectional.centerStart,
            child: Text(
              'اقتراحات سريعة:',
              style: theme.textTheme.labelLarge?.copyWith(
                fontWeight: FontWeight.w700,
                color: isDark ? goldColor : primaryColor,
              ),
            ),
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: _quickPrompts.map((prompt) {
              return ActionChip(
                avatar: Icon(
                  Icons.bolt_rounded,
                  size: 16,
                  color: isDark ? goldColor : primaryColor,
                ),
                label: Text(prompt),
                onPressed: isSending ? null : () => _sendPrompt(prompt),
                backgroundColor:
                    isDark ? const Color(0xFF1A2220) : Colors.white,
                side: BorderSide(
                  color: primaryColor.withValues(alpha: 0.2),
                ),
                padding: const EdgeInsetsDirectional.symmetric(
                  horizontal: 8,
                  vertical: 8,
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }
}

class _TypingIndicatorBubble extends StatelessWidget {
  const _TypingIndicatorBubble();

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Align(
      alignment: AlignmentDirectional.centerStart,
      child: Container(
        padding: const EdgeInsetsDirectional.symmetric(
          horizontal: 14,
          vertical: 12,
        ),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF1A2220) : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: primaryColor.withValues(alpha: 0.14),
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            SizedBox(
              width: 14,
              height: 14,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                color: primaryColor,
              ),
            ),
            const SizedBox(width: 8),
            Text(
              'جاري تجهيز الرد...',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: isDark ? Colors.white70 : secondaryColor,
                  ),
            ),
          ],
        ),
      ),
    );
  }
}

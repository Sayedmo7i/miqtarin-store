import 'package:eshopplus_seller/core/api/apiEndPoints.dart';
import 'package:eshopplus_seller/core/api/apiService.dart';
import 'package:eshopplus_seller/core/theme/colors.dart';
import 'package:eshopplus_seller/screens/products/models/magic_input_result.dart';
import 'package:eshopplus_seller/utils/utils.dart';
import 'package:flutter/material.dart';

typedef MagicAnalyzeHandler = Future<Map<String, dynamic>> Function(String rawText);

class MagicInputScreen extends StatefulWidget {
  final MagicAnalyzeHandler? onAnalyze;

  const MagicInputScreen({super.key, this.onAnalyze});

  static Widget getRouteInstance() => const MagicInputScreen();

  @override
  State<MagicInputScreen> createState() => _MagicInputScreenState();
}

class _MagicInputScreenState extends State<MagicInputScreen> {
  final TextEditingController _rawController = TextEditingController();
  bool _isAnalyzing = false;
  MagicInputResult? _result;
  String? _errorMessage;

  static const String _sampleSupplierText =
      'سماعة لاسلكية برو X9 - عزل ضوضاء احترافي وبطارية تدوم 40 ساعة\n'
      'السعر: 1850 جنيه بدلاً من 2300 جنيه\n'
      'الكمية المتوفرة: 35 قطعة\n'
      'SKU: MQ-X9-PRO\n'
      'الوزن: 0.35 كجم | الأبعاد: 18 × 14 × 7 سم\n'
      'ضمان: سنتين ضد عيوب الصناعة';

  @override
  void dispose() {
    _rawController.dispose();
    super.dispose();
  }

  Future<void> _analyze() async {
    final text = _rawController.text.trim();
    if (text.length < 5) {
      setState(() {
        _errorMessage = 'يرجى إدخال وصف المنتج أو رسالة المورد أولاً (5 أحرف على الأقل).';
      });
      return;
    }

    FocusScope.of(context).unfocus();
    setState(() {
      _isAnalyzing = true;
      _errorMessage = null;
    });

    try {
      final response = widget.onAnalyze != null
          ? await widget.onAnalyze!(text)
          : await Api.post(
              url: ApiURL.aiMagicProductFill,
              useAuthToken: true,
              body: {'raw_text': text},
            );

      final parsed = MagicInputResult.fromApiResponse(response);
      if (!mounted) return;
      setState(() {
        _result = parsed;
        _isAnalyzing = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isAnalyzing = false;
        _errorMessage = e.toString().isNotEmpty
            ? e.toString()
            : 'تعذر تحليل النص حالياً. يرجى المحاولة مجدداً.';
      });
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
          onPressed: () => Utils.popNavigation(context),
        ),
        title: Row(
          children: [
            Icon(Icons.auto_awesome_rounded, color: goldColor, size: 22),
            const SizedBox(width: 8),
            const Expanded(
              child: Text(
                'الإدخال السحري للمنتج',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                  color: Colors.white,
                ),
              ),
            ),
          ],
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsetsDirectional.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: double.infinity,
              padding: const EdgeInsetsDirectional.all(14),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    primaryColor,
                    primaryColor.withValues(alpha: 0.88),
                  ],
                  begin: AlignmentDirectional.topStart,
                  end: AlignmentDirectional.bottomEnd,
                ),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(Icons.bolt_rounded, color: goldColor, size: 20),
                      const SizedBox(width: 6),
                      const Expanded(
                        child: Text(
                          'حوّل رسالة المورد إلى منتج مكتمل خلال ثوانٍ',
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w700,
                            fontSize: 14,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'الصق رسالة واتساب أو كتالوج المورد، وسيستخرج المساعد الاسم بالعربية والإنجليزية والسعر والمخزون والأبعاد ووسوم SEO مع تدقيق ذكي للحقول الناقصة.',
                    style: TextStyle(
                      color: Colors.white.withValues(alpha: 0.88),
                      fontSize: 12.5,
                      height: 1.5,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'نص المنتج الخام',
                  style: theme.textTheme.titleSmall?.copyWith(
                    fontWeight: FontWeight.w700,
                  ),
                ),
                TextButton.icon(
                  onPressed: () {
                    _rawController.text = _sampleSupplierText;
                    setState(() => _errorMessage = null);
                  },
                  icon: Icon(Icons.content_paste_go_rounded, size: 16, color: primaryColor),
                  label: Text(
                    'تحميل مثال',
                    style: TextStyle(color: isDark ? goldColor : primaryColor),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            TextField(
              controller: _rawController,
              minLines: 5,
              maxLines: 10,
              maxLength: 5000,
              decoration: InputDecoration(
                hintText: 'مثال: سماعة لاسلكية ... السعر 1200 جنيه، الكمية 25، الوزن 0.4 كجم...',
                filled: true,
                fillColor: isDark ? const Color(0xFF1A2220) : const Color(0xFFF6F8F7),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide(color: primaryColor.withValues(alpha: 0.2)),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide(color: primaryColor, width: 1.5),
                ),
              ),
            ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsetsDirectional.all(12),
                decoration: BoxDecoration(
                  color: errorColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: errorColor.withValues(alpha: 0.35)),
                ),
                child: Text(
                  _errorMessage!,
                  style: TextStyle(color: errorColor, fontSize: 13),
                ),
              ),
            ],
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton.icon(
                onPressed: _isAnalyzing ? null : _analyze,
                style: ElevatedButton.styleFrom(
                  backgroundColor: primaryColor,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                icon: _isAnalyzing
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Icon(Icons.auto_fix_high_rounded, color: goldColor),
                label: Text(
                  _isAnalyzing
                      ? 'جاري التحليل والاستخراج...'
                      : 'تحليل وتعبئة البيانات بالذكاء الاصطناعي',
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
            ),
            if (_result != null) ...[
              const SizedBox(height: 20),
              _SmartAuditCard(result: _result!),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: ElevatedButton.icon(
                  onPressed: () => Navigator.of(context).pop(_result),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: successStatusColor,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Icon(Icons.check_circle_outline_rounded),
                  label: const Text(
                    'تطبيق البيانات على نموذج المنتج',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _SmartAuditCard extends StatelessWidget {
  final MagicInputResult result;

  const _SmartAuditCard({required this.result});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Container(
      width: double.infinity,
      padding: const EdgeInsetsDirectional.all(14),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF17201D) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: primaryColor.withValues(alpha: 0.16),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'بطاقة التدقيق الذكي',
                style: theme.textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.w800,
                ),
              ),
              Container(
                padding: const EdgeInsetsDirectional.symmetric(
                  horizontal: 10,
                  vertical: 4,
                ),
                decoration: BoxDecoration(
                  color: primaryColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  'اكتمال ${result.completionPercent}%',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: isDark ? goldColor : primaryColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Container(
            width: double.infinity,
            padding: const EdgeInsetsDirectional.all(12),
            decoration: BoxDecoration(
              color: successStatusColor.withValues(alpha: isDark ? 0.14 : 0.08),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: successStatusColor.withValues(alpha: 0.35),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(Icons.check_circle_rounded, color: successStatusColor, size: 18),
                    const SizedBox(width: 6),
                    Text(
                      'حقول تم تعبئتها تلقائياً (${result.filledFields.length})',
                      style: TextStyle(
                        fontWeight: FontWeight.w700,
                        color: successStatusColor,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                ...result.filledFields.map(
                  (item) => Padding(
                    padding: const EdgeInsetsDirectional.only(bottom: 5),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('• ${item.labelAr}: ',
                            style: const TextStyle(
                              fontWeight: FontWeight.w600,
                              fontSize: 12.5,
                            )),
                        Expanded(
                          child: Text(
                            item.value ?? '',
                            style: TextStyle(
                              fontSize: 12.5,
                              color: isDark ? Colors.white70 : secondaryColor,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          if (result.missingFields.isNotEmpty) ...[
            const SizedBox(height: 12),
            Container(
              width: double.infinity,
              padding: const EdgeInsetsDirectional.all(12),
              decoration: BoxDecoration(
                color: pendingStatusColor.withValues(alpha: isDark ? 0.14 : 0.09),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: pendingStatusColor.withValues(alpha: 0.4),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(Icons.warning_amber_rounded,
                          color: pendingStatusColor, size: 18),
                      const SizedBox(width: 6),
                      Text(
                        'تحتاج مراجعة أو إدخال يدوي (${result.missingFields.length})',
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                          color: pendingStatusColor,
                          fontSize: 13,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  ...result.missingFields.map(
                    (item) => Padding(
                      padding: const EdgeInsetsDirectional.only(bottom: 6),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '• ${item.labelAr}',
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              fontSize: 12.5,
                            ),
                          ),
                          if (item.reasonAr != null && item.reasonAr!.isNotEmpty)
                            Padding(
                              padding: const EdgeInsetsDirectional.only(start: 10),
                              child: Text(
                                item.reasonAr!,
                                style: TextStyle(
                                  fontSize: 12,
                                  color: isDark ? Colors.white70 : Colors.grey[700],
                                ),
                              ),
                            ),
                        ],
                      ),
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
}

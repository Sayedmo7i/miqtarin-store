class MagicAuditItem {
  final String key;
  final String labelAr;
  final String labelEn;
  final String? value;
  final String? reasonAr;
  final String? reasonEn;

  const MagicAuditItem({
    required this.key,
    required this.labelAr,
    required this.labelEn,
    this.value,
    this.reasonAr,
    this.reasonEn,
  });

  factory MagicAuditItem.fromJson(Map<String, dynamic> json) {
    return MagicAuditItem(
      key: (json['key'] ?? '').toString(),
      labelAr: (json['label_ar'] ?? json['label_en'] ?? '').toString(),
      labelEn: (json['label_en'] ?? json['label_ar'] ?? '').toString(),
      value: json['value']?.toString(),
      reasonAr: json['reason_ar']?.toString(),
      reasonEn: json['reason_en']?.toString(),
    );
  }
}

class MagicInputResult {
  final Map<String, dynamic> fields;
  final List<MagicAuditItem> filledFields;
  final List<MagicAuditItem> missingFields;
  final int completionPercent;
  final bool usedFallback;
  final String provider;

  const MagicInputResult({
    required this.fields,
    required this.filledFields,
    required this.missingFields,
    required this.completionPercent,
    this.usedFallback = false,
    this.provider = 'gemini',
  });

  factory MagicInputResult.fromApiResponse(Map<String, dynamic> response) {
    final rawData = response['data'];
    final Map<String, dynamic> payload = rawData is Map<String, dynamic>
        ? rawData
        : (rawData is Map ? Map<String, dynamic>.from(rawData) : response);

    final rawFields = payload['fields'];
    final Map<String, dynamic> fieldsMap = rawFields is Map<String, dynamic>
        ? rawFields
        : (rawFields is Map ? Map<String, dynamic>.from(rawFields) : {});

    final rawAudit = payload['audit'];
    final Map<String, dynamic> auditMap = rawAudit is Map<String, dynamic>
        ? rawAudit
        : (rawAudit is Map ? Map<String, dynamic>.from(rawAudit) : {});

    final List<MagicAuditItem> filled = [];
    final rawFilled = auditMap['filled_fields'];
    if (rawFilled is List) {
      for (final item in rawFilled) {
        if (item is Map<String, dynamic>) {
          filled.add(MagicAuditItem.fromJson(item));
        } else if (item is Map) {
          filled.add(MagicAuditItem.fromJson(Map<String, dynamic>.from(item)));
        }
      }
    }

    final List<MagicAuditItem> missing = [];
    final rawMissing = auditMap['missing_fields'];
    if (rawMissing is List) {
      for (final item in rawMissing) {
        if (item is Map<String, dynamic>) {
          missing.add(MagicAuditItem.fromJson(item));
        } else if (item is Map) {
          missing.add(MagicAuditItem.fromJson(Map<String, dynamic>.from(item)));
        }
      }
    }

    final rawPercent = auditMap['completion_percent'];
    final int percent = rawPercent is int
        ? rawPercent
        : (int.tryParse(rawPercent?.toString() ?? '') ?? 0);

    return MagicInputResult(
      fields: fieldsMap,
      filledFields: filled,
      missingFields: missing,
      completionPercent: percent,
      usedFallback: payload['fallback'] == true,
      provider: (payload['provider'] ?? 'gemini').toString(),
    );
  }

  String stringField(String key) => (fields[key] ?? '').toString().trim();

  String numericField(String key) {
    final val = fields[key];
    if (val == null) return '';
    if (val is num && val <= 0) return '';
    final parsed = double.tryParse(val.toString());
    if (parsed == null || parsed <= 0) return '';
    return parsed % 1 == 0 ? parsed.toInt().toString() : parsed.toString();
  }
}

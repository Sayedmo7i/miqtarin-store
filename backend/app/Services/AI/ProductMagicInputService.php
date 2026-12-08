<?php

namespace App\Services\AI;

use App\Models\AIAssistantConfig;

class ProductMagicInputService
{
    public function __construct(
        private readonly AIProviderClient $providerClient
    ) {
    }

    public function extractFromText(string $rawText, ?AIAssistantConfig $configOverride = null): array
    {
        $config = $configOverride ?? AIAssistantConfig::currentConfig();
        $cleanText = trim($rawText);

        $systemPrompt = implode("\n", [
            'You are an expert e-commerce catalog extraction engine for MUQTARIN Store.',
            'Extract structured product data from the provided unstructured supplier/WhatsApp/catalog text.',
            'Return ONLY valid raw JSON (no markdown fences, no commentary) with exactly these keys:',
            '{',
            '  "name_en": string,',
            '  "name_ar": string,',
            '  "short_description_en": string,',
            '  "short_description_ar": string,',
            '  "description": string (clean HTML using <p>, <ul>, <li>, <strong>),',
            '  "extra_description": string,',
            '  "price": number|null,',
            '  "special_price": number|null,',
            '  "stock": integer|null,',
            '  "sku": string|null,',
            '  "weight": number|null (in kg),',
            '  "height": number|null (in cm),',
            '  "breadth": number|null (in cm),',
            '  "length": number|null (in cm),',
            '  "warranty_period": string|null,',
            '  "guarantee_period": string|null,',
            '  "seo_keywords": string[] (4 to 8 concise SEO keywords),',
            '  "tags": string (comma-separated keywords),',
            '  "product_type": "simple_product"',
            '}',
            'Never invent numeric price, stock, or dimensions that are not stated or strongly implied; use null if missing.',
        ]);

        $aiResult = $this->providerClient->chatCompletion(
            $config,
            $systemPrompt,
            [['role' => 'user', 'content' => $cleanText]],
            0.2,
            max(800, (int) ($config->max_tokens ?? 1000))
        );

        $parsed = null;
        $usedFallback = false;

        if ($aiResult['success'] && !empty($aiResult['content'])) {
            $parsed = $this->decodeJsonPayload($aiResult['content']);
        }

        $heuristic = $this->heuristicParse($cleanText);

        if (!is_array($parsed)) {
            $usedFallback = true;
            $fields = $heuristic;
        } else {
            $fields = $this->mergeWithHeuristic($parsed, $heuristic);
        }

        $audit = $this->buildSmartAudit($fields);

        return [
            'fields' => $fields,
            'audit' => $audit,
            'fallback' => $usedFallback,
            'provider' => $aiResult['provider'] ?? ($config->provider ?? 'gemini'),
        ];
    }

    private function decodeJsonPayload(string $content): ?array
    {
        $trimmed = trim($content);
        $trimmed = preg_replace('/^```(?:json)?\s*/i', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $trimmed, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function mergeWithHeuristic(array $ai, array $heuristic): array
    {
        $merged = $heuristic;
        $stringKeys = [
            'name_en',
            'name_ar',
            'short_description_en',
            'short_description_ar',
            'description',
            'extra_description',
            'sku',
            'warranty_period',
            'guarantee_period',
            'tags',
        ];

        foreach ($stringKeys as $key) {
            if (!empty($ai[$key]) && is_string($ai[$key])) {
                $merged[$key] = trim($ai[$key]);
            }
        }

        $numericKeys = ['price', 'special_price', 'stock', 'weight', 'height', 'breadth', 'length'];
        foreach ($numericKeys as $key) {
            if (isset($ai[$key]) && is_numeric($ai[$key]) && (float) $ai[$key] > 0) {
                $merged[$key] = $key === 'stock' ? (int) $ai[$key] : round((float) $ai[$key], 2);
            }
        }

        if (!empty($ai['seo_keywords']) && is_array($ai['seo_keywords'])) {
            $keywords = array_values(array_filter(array_map(fn ($k) => trim((string) $k), $ai['seo_keywords'])));
            if ($keywords !== []) {
                $merged['seo_keywords'] = array_slice($keywords, 0, 8);
                if (empty($merged['tags'])) {
                    $merged['tags'] = implode(',', $merged['seo_keywords']);
                }
            }
        }

        if (empty($merged['tags']) && !empty($merged['seo_keywords'])) {
            $merged['tags'] = implode(',', $merged['seo_keywords']);
        }

        return $merged;
    }

    private function heuristicParse(string $text): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R+/u', $text) ?: [])));
        $firstLine = $lines[0] ?? mb_substr($text, 0, 80, 'UTF-8');

        // Clean title from trailing price/spec markers
        $cleanTitle = trim((string) preg_replace('/[-–|].*$/u', '', $firstLine));
        if ($cleanTitle === '' || mb_strlen($cleanTitle, 'UTF-8') > 90) {
            $cleanTitle = mb_substr($firstLine, 0, 70, 'UTF-8');
        }

        $hasArabic = (bool) preg_match('/\p{Arabic}/u', $text);
        $hasLatin = (bool) preg_match('/[A-Za-z]{2,}/', $cleanTitle);

        $nameAr = $hasArabic ? $cleanTitle : $cleanTitle;
        $nameEn = $hasLatin ? trim((string) preg_replace('/\p{Arabic}+/u', ' ', $cleanTitle)) : $cleanTitle;
        $nameEn = trim(preg_replace('/\s+/', ' ', $nameEn) ?? '') ?: $cleanTitle;

        // Price & Special Price extraction
        $price = null;
        $specialPrice = null;

        if (preg_match('/(?:السعر\s*قبل\s*الخصم|السعر\s*الأصلي|السعر|price|mrp|regular)\s*[:=\-]?\s*(\d+(?:\.\d{1,2})?)/iu', $text, $m)) {
            $price = (float) $m[1];
        }
        if (preg_match('/(?:بعد\s*الخصم|العرض|سعر\s*العرض|خصم|special\s*price|offer|sale)\s*[:=\-]?\s*(\d+(?:\.\d{1,2})?)/iu', $text, $m)) {
            $specialPrice = (float) $m[1];
        }
        if ($price === null && preg_match('/(\d+(?:\.\d{1,2})?)\s*(?:جنيه|ج\.م|ريال|ر\.س|درهم|دولار|egp|sar|aed|usd|\$)/iu', $text, $m)) {
            $price = (float) $m[1];
        }
        if ($price !== null && $specialPrice !== null && $specialPrice >= $price) {
            // If special price came out higher, swap if clear or drop special_price
            if ($specialPrice > $price) {
                [$price, $specialPrice] = [$specialPrice, $price];
            } else {
                $specialPrice = null;
            }
        }

        // Stock extraction
        $stock = null;
        if (preg_match('/(?:الكمية|المخزون|المتوفر|stock|qty|quantity)\s*[:=\-]?\s*(\d+)/iu', $text, $m)) {
            $stock = (int) $m[1];
        }

        // SKU extraction
        $sku = null;
        if (preg_match('/(?:sku|كود\s*المنتج|الموديل|model)\s*[:=\-#]?\s*([A-Za-z0-9\-_]{3,24})/iu', $text, $m)) {
            $sku = strtoupper($m[1]);
        }

        // Weight extraction (convert grams to kg when labeled g/gm/جم/جرام)
        $weight = null;
        if (preg_match('/(?:الوزن|weight)\s*[:=\-]?\s*(\d+(?:\.\d{1,3})?)\s*(kg|كجم|كيلو|g|gm|جم|جرام)?/iu', $text, $m)) {
            $val = (float) $m[1];
            $unit = mb_strtolower((string) ($m[2] ?? 'kg'), 'UTF-8');
            if (in_array($unit, ['g', 'gm', 'جم', 'جرام'], true)) {
                $val = round($val / 1000, 3);
            }
            $weight = $val;
        }

        // Dimensions L x W x H (e.g., 20x15x10 cm or الطول 20 العرض 15 الارتفاع 10)
        $length = null;
        $breadth = null;
        $height = null;
        if (preg_match('/(\d+(?:\.\d{1,2})?)\s*[x×\*]\s*(\d+(?:\.\d{1,2})?)\s*[x×\*]\s*(\d+(?:\.\d{1,2})?)/iu', $text, $m)) {
            $length = (float) $m[1];
            $breadth = (float) $m[2];
            $height = (float) $m[3];
        } else {
            if (preg_match('/(?:الطول|length)\s*[:=\-]?\s*(\d+(?:\.\d{1,2})?)/iu', $text, $m)) {
                $length = (float) $m[1];
            }
            if (preg_match('/(?:العرض|breadth|width)\s*[:=\-]?\s*(\d+(?:\.\d{1,2})?)/iu', $text, $m)) {
                $breadth = (float) $m[1];
            }
            if (preg_match('/(?:الارتفاع|height)\s*[:=\-]?\s*(\d+(?:\.\d{1,2})?)/iu', $text, $m)) {
                $height = (float) $m[1];
            }
        }

        // Warranty extraction
        $warranty = null;
        if (preg_match('/(?:ضمان|كفالة|warranty)\s*[:=\-]?\s*([^\n،,.]{2,40})/iu', $text, $m)) {
            $warranty = trim($m[1]);
        }

        // Short & detailed descriptions
        $shortAr = $hasArabic
            ? mb_substr(preg_replace('/\s+/u', ' ', $text) ?? $text, 0, 140, 'UTF-8')
            : "{$nameAr} - منتج عالي الجودة متوفر الآن في متجر مقترن.";
        $shortEn = $hasLatin
            ? mb_substr(preg_replace('/\s+/u', ' ', $text) ?? $text, 0, 140, 'UTF-8')
            : "{$nameEn} - Quality product available at MUQTARIN Store.";

        $bulletItems = '';
        foreach (array_slice($lines, 0, 5) as $line) {
            $bulletItems .= '<li>' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</li>';
        }
        $descriptionHtml = '<p><strong>' . htmlspecialchars($nameAr, ENT_QUOTES, 'UTF-8') . '</strong></p>'
            . ($bulletItems !== '' ? '<ul>' . $bulletItems . '</ul>' : '<p>' . htmlspecialchars($shortAr, ENT_QUOTES, 'UTF-8') . '</p>');

        $keywords = $this->extractKeywords($text);

        return [
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'short_description_en' => $shortEn,
            'short_description_ar' => $shortAr,
            'description' => $descriptionHtml,
            'extra_description' => $warranty ? "الضمان: {$warranty}" : '',
            'price' => $price,
            'special_price' => $specialPrice,
            'stock' => $stock,
            'sku' => $sku,
            'weight' => $weight,
            'height' => $height,
            'breadth' => $breadth,
            'length' => $length,
            'warranty_period' => $warranty,
            'guarantee_period' => null,
            'seo_keywords' => $keywords,
            'tags' => implode(',', $keywords),
            'product_type' => 'simple_product',
        ];
    }

    private function extractKeywords(string $text): array
    {
        $cleaned = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $words = preg_split('/\s+/u', trim($cleaned)) ?: [];
        $stop = ['السعر', 'الكمية', 'الوزن', 'ضمان', 'متوفر', 'جنيه', 'ريال', 'درهم', 'price', 'stock', 'with', 'from', 'the', 'and', 'for'];

        $keywords = [];
        foreach ($words as $word) {
            $w = trim($word);
            if (mb_strlen($w, 'UTF-8') < 3 || is_numeric($w)) {
                continue;
            }
            if (in_array(mb_strtolower($w, 'UTF-8'), $stop, true)) {
                continue;
            }
            $keywords[] = $w;
        }

        return array_slice(array_values(array_unique($keywords)), 0, 6);
    }

    public function buildSmartAudit(array $fields): array
    {
        $trackedFields = [
            ['key' => 'name_en', 'label_ar' => 'اسم المنتج (EN)', 'label_en' => 'Product Name (EN)'],
            ['key' => 'name_ar', 'label_ar' => 'اسم المنتج (AR)', 'label_en' => 'Product Name (AR)'],
            ['key' => 'short_description_ar', 'label_ar' => 'الوصف المختصر', 'label_en' => 'Short Description'],
            ['key' => 'description', 'label_ar' => 'الوصف التفصيلي', 'label_en' => 'Detailed Description'],
            ['key' => 'price', 'label_ar' => 'السعر الأساسي', 'label_en' => 'Price'],
            ['key' => 'special_price', 'label_ar' => 'سعر العرض', 'label_en' => 'Special Price'],
            ['key' => 'stock', 'label_ar' => 'الكمية بالمخزون', 'label_en' => 'Stock Quantity'],
            ['key' => 'weight', 'label_ar' => 'الوزن', 'label_en' => 'Weight'],
            ['key' => 'dimensions', 'label_ar' => 'الأبعاد (طول × عرض × ارتفاع)', 'label_en' => 'Dimensions (L × B × H)'],
            ['key' => 'warranty_period', 'label_ar' => 'فترة الضمان', 'label_en' => 'Warranty Period'],
            ['key' => 'tags', 'label_ar' => 'كلمات SEO والوسوم', 'label_en' => 'SEO Keywords & Tags'],
        ];

        $filled = [];
        $missing = [];

        foreach ($trackedFields as $meta) {
            $key = $meta['key'];
            $hasValue = false;
            $displayValue = null;

            if ($key === 'dimensions') {
                $l = $fields['length'] ?? null;
                $b = $fields['breadth'] ?? null;
                $h = $fields['height'] ?? null;
                if ($l !== null || $b !== null || $h !== null) {
                    $hasValue = true;
                    $displayValue = ($l ?? 0) . ' × ' . ($b ?? 0) . ' × ' . ($h ?? 0) . ' cm';
                }
            } else {
                $val = $fields[$key] ?? null;
                if (is_numeric($val) && (float) $val > 0) {
                    $hasValue = true;
                    $displayValue = $val;
                } elseif (is_string($val) && trim($val) !== '') {
                    $hasValue = true;
                    $displayValue = mb_strlen($val, 'UTF-8') > 60 ? mb_substr(strip_tags($val), 0, 60, 'UTF-8') . '…' : strip_tags($val);
                }
            }

            if ($hasValue) {
                $filled[] = [
                    'key' => $key,
                    'label_ar' => $meta['label_ar'],
                    'label_en' => $meta['label_en'],
                    'value' => $displayValue,
                ];
            } else {
                $missing[] = [
                    'key' => $key,
                    'label_ar' => $meta['label_ar'],
                    'label_en' => $meta['label_en'],
                    'reason_ar' => 'لم يُذكر بوضوح في النص — يرجى مراجعته أو إدخاله يدوياً.',
                    'reason_en' => 'Not explicitly detected in text — please verify or enter manually.',
                    'severity' => 'warning',
                ];
            }
        }

        // Always flag mandatory manual media/taxonomy fields
        $manualAlways = [
            [
                'key' => 'pro_input_image',
                'label_ar' => 'صورة المنتج الرئيسية',
                'label_en' => 'Main Product Image',
                'reason_ar' => 'يتطلب رفع صورة عالية الجودة للمنتج يدوياً.',
                'reason_en' => 'Requires manual upload of a clear product photo.',
                'severity' => 'warning',
            ],
            [
                'key' => 'category_id',
                'label_ar' => 'تصنيف المنتج',
                'label_en' => 'Product Category',
                'reason_ar' => 'اختر الفئة المناسبة في المتجر لتفعيل النشر.',
                'reason_en' => 'Select the matching store category before publishing.',
                'severity' => 'warning',
            ],
        ];

        $missing = array_merge($manualAlways, $missing);

        $totalTracked = count($trackedFields);
        $completionPercent = $totalTracked > 0 ? (int) round((count($filled) / $totalTracked) * 100) : 0;

        return [
            'filled_fields' => $filled,
            'missing_fields' => $missing,
            'completion_percent' => $completionPercent,
        ];
    }
}

<?php

namespace App\Console\Commands;

use Database\Seeders\ArabicCategoryTreeSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class GenerateCategoryImagesCommand extends Command
{
    protected $signature = 'muqtarin:generate-category-images
        {--force : Overwrite existing category image files}
        {--ai : Generate photorealistic PNGs via Gemini Imagen API when GEMINI_API_KEY is configured}
        {--slug= : Only generate the image for a single category slug}
        {--output= : Custom output directory (defaults to public/assets/categories)}';

    protected $description = 'Generate MUQTARIN category visuals (94 categories) with optional Gemini AI image generation';

    public function handle(): int
    {
        $outputDir = $this->option('output')
            ? rtrim((string) $this->option('output'), '/')
            : public_path('assets/categories');

        File::ensureDirectoryExists($outputDir);

        $categories = ArabicCategoryTreeSeeder::flattened();
        $filterSlug = trim((string) $this->option('slug'));

        if ($filterSlug !== '') {
            $categories = array_values(array_filter(
                $categories,
                static fn (array $item): bool => $item['slug'] === $filterSlug
            ));

            if ($categories === []) {
                $this->error("Category slug [{$filterSlug}] was not found in ArabicCategoryTreeSeeder.");

                return self::FAILURE;
            }
        }

        $force = (bool) $this->option('force');
        $useAi = (bool) $this->option('ai');
        $apiKey = (string) (config('services.ai.gemini_key') ?: env('GEMINI_API_KEY', ''));

        if ($useAi && $apiKey === '') {
            $this->warn('GEMINI_API_KEY is not configured; falling back to brand-aligned SVG visuals.');
            $useAi = false;
        }

        $generated = 0;
        $skipped = 0;
        $aiGenerated = 0;

        foreach ($categories as $index => $category) {
            $slug = $category['slug'];
            $svgPath = $outputDir . '/' . $slug . '.svg';
            $pngPath = $outputDir . '/' . $slug . '.png';

            if (! $force && (File::exists($svgPath) || ($useAi && File::exists($pngPath)))) {
                $skipped++;
                continue;
            }

            if ($useAi) {
                $pngBytes = $this->generateWithGemini($category, $apiKey);
                if ($pngBytes !== null) {
                    File::put($pngPath, $pngBytes);
                    $aiGenerated++;
                }
            }

            $svg = $this->renderBrandSvg($category, $index);
            File::put($svgPath, $svg);
            $generated++;
        }

        $this->info("Category visuals ready in [{$outputDir}]: {$generated} generated, {$skipped} skipped" . ($aiGenerated > 0 ? ", {$aiGenerated} AI PNGs" : '') . '.');

        return self::SUCCESS;
    }

    /**
     * Optional AI generation via Gemini Imagen REST endpoint.
     *
     * @param  array<string, mixed>  $category
     */
    private function generateWithGemini(array $category, string $apiKey): ?string
    {
        $prompt = sprintf(
            'Clean minimal e-commerce category icon illustration for "%s" (%s), centered studio object on soft cream neutral background, emerald #0F4C3A and warm gold #F6C667 brand accents, no text, no watermark, crisp product photography style.',
            $category['en'],
            $category['ar']
        );

        try {
            $response = Http::timeout(45)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/imagen-3.0-generate-002:predict?key=' . urlencode($apiKey),
                [
                    'instances' => [['prompt' => $prompt]],
                    'parameters' => [
                        'sampleCount' => 1,
                        'aspectRatio' => '1:1',
                    ],
                ]
            );

            if (! $response->successful()) {
                return null;
            }

            $b64 = $response->json('predictions.0.bytesBase64Encoded');
            if (! is_string($b64) || $b64 === '') {
                return null;
            }

            $decoded = base64_decode($b64, true);

            return $decoded !== false ? $decoded : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Render a crisp, language-agnostic 512x512 SVG visual matching MUQTARIN's brand aesthetic.
     *
     * @param  array<string, mixed>  $category
     */
    public function renderBrandSvg(array $category, int $index = 0): string
    {
        $palette = $category['palette'] ?? ['#0F4C3A', '#22C55E', '#D1FAE5'];
        $primary = htmlspecialchars((string) ($palette[0] ?? '#0F4C3A'), ENT_QUOTES, 'UTF-8');
        $accent = htmlspecialchars((string) ($palette[1] ?? '#22C55E'), ENT_QUOTES, 'UTF-8');
        $tint = htmlspecialchars((string) ($palette[2] ?? '#D1FAE5'), ENT_QUOTES, 'UTF-8');
        $slug = preg_replace('/[^a-z0-9\-]/i', '', (string) ($category['slug'] ?? 'category'));
        $title = htmlspecialchars((string) ($category['en'] ?? $slug), ENT_QUOTES, 'UTF-8');
        $isParent = ($category['parent_slug'] ?? null) === null;
        $iconMarkup = $this->iconPath((string) ($category['icon'] ?? 'cube'), $isParent ? '#FFFFFF' : $primary, $accent);

        $angleShift = ($index % 4) * 18;
        $bgStart = $isParent ? $primary : '#FFFFFF';
        $bgEnd = $isParent ? $accent : $tint;
        $badgeFill = $isParent ? 'rgba(255,255,255,0.16)' : '#FFFFFF';
        $badgeStroke = $isParent ? 'rgba(255,255,255,0.34)' : $accent;
        $ringStroke = $isParent ? '#F6C667' : $primary;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="512" height="512" role="img" aria-label="{$title}">
  <title>{$title}</title>
  <defs>
    <linearGradient id="bg-{$slug}" x1="0%" y1="0%" x2="100%" y2="100%" gradientTransform="rotate({$angleShift}, 0.5, 0.5)">
      <stop offset="0%" stop-color="{$bgStart}"/>
      <stop offset="100%" stop-color="{$bgEnd}"/>
    </linearGradient>
    <radialGradient id="glow-{$slug}" cx="75%" cy="22%" r="65%">
      <stop offset="0%" stop-color="{$accent}" stop-opacity="0.28"/>
      <stop offset="100%" stop-color="{$accent}" stop-opacity="0"/>
    </radialGradient>
    <filter id="shadow-{$slug}" x="-15%" y="-15%" width="130%" height="130%">
      <feDropShadow dx="0" dy="14" stdDeviation="16" flood-color="{$primary}" flood-opacity="0.16"/>
    </filter>
  </defs>

  <rect width="512" height="512" rx="64" fill="url(#bg-{$slug})"/>
  <rect width="512" height="512" rx="64" fill="url(#glow-{$slug})"/>

  <circle cx="436" cy="76" r="88" fill="none" stroke="{$ringStroke}" stroke-opacity="0.14" stroke-width="2"/>
  <circle cx="436" cy="76" r="52" fill="none" stroke="{$ringStroke}" stroke-opacity="0.22" stroke-width="2"/>
  <circle cx="76" cy="436" r="70" fill="{$accent}" fill-opacity="0.10"/>

  <g filter="url(#shadow-{$slug})">
    <rect x="116" y="116" width="280" height="280" rx="68" fill="{$badgeFill}" stroke="{$badgeStroke}" stroke-opacity="0.38" stroke-width="3"/>
  </g>

  <g transform="translate(160, 160) scale(8)" fill="none" stroke-linecap="round" stroke-linejoin="round">
    {$iconMarkup}
  </g>

  <circle cx="384" cy="128" r="10" fill="#F6C667"/>
</svg>
SVG;
    }

    /**
     * Crisp 24x24 Lucide-style vector paths keyed by category icon.
     */
    private function iconPath(string $icon, string $stroke, string $accent): string
    {
        $paths = [
            'circuit' => '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v4M15 1v4M9 19v4M15 19v4M1 9h4M1 15h4M19 9h4M19 15h4"/>',
            'phone' => '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>',
            'laptop' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/>',
            'tablet' => '<rect x="4" y="2" width="16" height="20" rx="2.5"/><circle cx="12" cy="18" r="0.8"/>',
            'headphones' => '<path d="M3 14v-2a9 9 0 0 1 18 0v2"/><rect x="2" y="13" width="4" height="7" rx="1.5"/><rect x="18" y="13" width="4" height="7" rx="1.5"/>',
            'watch' => '<circle cx="12" cy="12" r="5.5"/><path d="M9.5 3h5l.8 3.6M9.5 21h5l.8-3.6M12 9.5V12l1.8 1.2"/>',
            'gamepad' => '<rect x="2" y="7" width="20" height="11" rx="4"/><path d="M6 12.5h4M8 10.5v4"/><circle cx="15.5" cy="11.5" r="0.8"/><circle cx="17.5" cy="13.5" r="0.8"/>',
            'shirt' => '<path d="M6.5 4 3 7.5 6 10l2-1.5V20h8V8.5L18 10l3-2.5L17.5 4h-3a2.5 2.5 0 0 1-5 0h-3Z"/>',
            'dress' => '<path d="M9 3h6l1 4-2 3 4 10H6l4-10-2-3 1-4Z"/><path d="M9 10h6"/>',
            'star' => '<polygon points="12 2.5 14.9 8.4 21.4 9.3 16.7 13.9 17.8 20.4 12 17.3 6.2 20.4 7.3 13.9 2.6 9.3 9.1 8.4 12 2.5"/>',
            'sparkle' => '<path d="M12 2.5 14.2 9.8 21.5 12 14.2 14.2 12 21.5 9.8 14.2 2.5 12 9.8 9.8 12 2.5Z"/>',
            'shoe' => '<path d="M3 15.5c0-2 1.5-4.5 3.5-6l2.5 2c1.5 1.2 3.2 1.5 5.2 1.5H18a3 3 0 0 1 3 3v1.5H3v-2Z"/><path d="M3 17.5h18"/>',
            'bag' => '<path d="M5 8h14l-1.2 12H6.2L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
            'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M9.5 20v-6h5v6"/>',
            'appliance' => '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="13" r="4"/><path d="M8 6.5h1M12 6.5h4"/>',
            'utensils' => '<path d="M6 3v8M9 3v8M6 7h3M7.5 11v10M16 3v18M16 3c2.5 1 3 4 3 7h-3"/>',
            'cube' => '<path d="M12 2.5 20 7v10l-8 4.5L4 17V7l8-4.5Z"/><path d="M4 7l8 4.5L20 7M12 11.5v10"/>',
            'cup' => '<path d="M4 9h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9Z"/><path d="M16 10h2a2.5 2.5 0 0 1 0 5h-2M7 5v1.5M11 4v2.5M14 5v1.5"/>',
            'box' => '<path d="M3 8h18v12H3z"/><path d="M2 5h20v3H2zM9.5 12h5"/>',
            'bed' => '<path d="M3 18v-7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v7"/><path d="M3 14h18M6 9V7a1.5 1.5 0 0 1 1.5-1.5h3A1.5 1.5 0 0 1 12 7v2"/>',
            'droplet' => '<path d="M12 2.8C12 2.8 5.5 10 5.5 14.5a6.5 6.5 0 0 0 13 0C18.5 10 12 2.8 12 2.8Z"/>',
            'leaf' => '<path d="M19 4C11 4 5 9 5 17v3h3c8 0 13-6 13-14V4h-2Z"/><path d="M5 20 14 11"/>',
            'palette' => '<path d="M12 3a9 9 0 1 0 0 18h1.5a2.5 2.5 0 0 0 0-5H12a2 2 0 0 1 0-4h4.5a4.5 4.5 0 0 0 0-9H12Z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="10.5" cy="7.5" r="1"/><circle cx="15.5" cy="7.5" r="1"/>',
            'bottle' => '<path d="M9.5 3h5v3l2.5 3v11a1.5 1.5 0 0 1-1.5 1.5h-7A1.5 1.5 0 0 1 7 20V9l2.5-3V3Z"/><path d="M8.5 13h7"/>',
            'scissors' => '<circle cx="6.5" cy="6.5" r="2.5"/><circle cx="6.5" cy="17.5" r="2.5"/><path d="M20 4 8.5 15.5M14.5 14.5 20 20M8.5 8.5 12 12"/>',
            'dumbbell' => '<path d="M6.5 7v10M17.5 7v10M4 9v6M20 9v6M6.5 12h11"/>',
            'bike' => '<circle cx="6" cy="16" r="3.5"/><circle cx="18" cy="16" r="3.5"/><path d="M6 16 10.5 9h4l3.5 7M10.5 9l1.5 7M9 6h3"/>',
            'tent' => '<path d="M2 20 12 4l10 16H2Z"/><path d="M9 20l3-6 3 6"/>',
            'ball' => '<circle cx="12" cy="12" r="9"/><path d="M12 3a13 13 0 0 0 0 18M3.5 9.5a15 15 0 0 0 17 0M3.5 14.5a15 15 0 0 1 17 0"/>',
            'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22V5.5Z"/><path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20"/>',
            'bulb' => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.8c.7.5 1.2 1.3 1.3 2.2h4.4c.1-.9.6-1.7 1.3-2.2A6 6 0 0 0 12 3Z"/>',
            'pencil' => '<path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z"/><path d="M14 6l4 4"/>',
            'folder' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>',
            'puzzle' => '<path d="M7 4h4v2a2 2 0 1 0 4 0V4h3a2 2 0 0 1 2 2v4h-2a2 2 0 1 0 0 4h2v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3h2a2 2 0 1 0 0-4H4V6a2 2 0 0 1 2-2h1Z"/>',
            'stroller' => '<circle cx="8" cy="19" r="2"/><circle cx="17" cy="19" r="2"/><path d="M3 5h3l2 10h10l2-6H8"/><path d="M11 9V5a4 4 0 0 1 7 2.5"/>',
            'car' => '<path d="M3 14v-2.5L6 6h12l3 5.5V14"/><rect x="3" y="13" width="18" height="4.5" rx="1.5"/><circle cx="7" cy="17.5" r="1.5"/><circle cx="17" cy="17.5" r="1.5"/>',
            'wrench' => '<path d="M14.7 6.3a4.5 4.5 0 0 0-6 6L3.5 17.5a2 2 0 1 0 2.8 2.8l5.2-5.2a4.5 4.5 0 0 0 6-6l-2.5 2.5-2.8-2.8 2.5-2.5Z"/>',
            'heart' => '<path d="M12 20.5S3.5 15 3.5 8.8A4.8 4.8 0 0 1 12 5.8a4.8 4.8 0 0 1 8.5 3c0 6.2-8.5 11.7-8.5 11.7Z"/>',
            'capsule' => '<rect x="5" y="8" width="14" height="8" rx="4" transform="rotate(-45 12 12)"/><path d="M9.5 9.5 14.5 14.5"/>',
            'shield' => '<path d="M12 3 4.5 6v6c0 4.5 3.2 7.8 7.5 9 4.3-1.2 7.5-4.5 7.5-9V6L12 3Z"/><path d="M9 12l2 2 4-4"/>',
            'glasses' => '<circle cx="7" cy="13" r="3.5"/><circle cx="17" cy="13" r="3.5"/><path d="M10.5 13h3M3.5 12.5 5 8M20.5 12.5 19 8"/>',
            'basket' => '<path d="M4 10h16l-1.5 9h-13L4 10Z"/><path d="M7 10 10.5 4.5M17 10 13.5 4.5M9.5 14v2M14.5 14v2"/>',
            'gem' => '<polygon points="6 4 18 4 22 9.5 12 20.5 2 9.5 6 4"/><path d="M2 9.5h20M12 20.5 8.5 9.5 12 4l3.5 5.5-3.5 11Z"/>',
            'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12h14v8H5zM12 8v12M12 8H8.5a2 2 0 1 1 0-4C11 4 12 8 12 8Zm0 0h3.5a2 2 0 1 0 0-4C13 4 12 8 12 8Z"/>',
            'sofa' => '<path d="M4 11V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3"/><path d="M2.5 11.5A1.5 1.5 0 0 1 4 10h1.5v4h13v-4H20a1.5 1.5 0 0 1 1.5 1.5V17h-19v-5.5ZM5 17v2M19 17v2"/>',
            'chair' => '<path d="M7 4h10v7H7zM5 11h14v4H5zM12 15v5M8 20h8"/>',
            'frame' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 15l-5-5L7 20"/>',
            'card' => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6.5 15h4"/>',
            'key' => '<circle cx="8" cy="12" r="4"/><path d="M12 12h9M17 12v3M20 12v2"/>',
            'play' => '<circle cx="12" cy="12" r="9"/><polygon points="10 8.5 16.5 12 10 15.5 10 8.5"/>',
            'paw' => '<circle cx="7" cy="9" r="1.8"/><circle cx="11" cy="6.5" r="1.8"/><circle cx="15" cy="7.5" r="1.8"/><circle cx="18" cy="11" r="1.8"/><path d="M8.5 14.5c0-2 2-3.5 4-3.5s4 1.5 4 3.5c0 2.2-1.5 3.5-4 3.5s-4-1.3-4-3.5Z"/>',
            'bolt' => '<polygon points="13 2.5 4.5 13.5 11.5 13.5 10.5 21.5 19.5 10.5 12.5 10.5 13 2.5"/>',
        ];

        $geometry = $paths[$icon] ?? $paths['cube'];

        return '<g stroke="' . $stroke . '" stroke-width="1.85">' . $geometry . '</g>';
    }
}

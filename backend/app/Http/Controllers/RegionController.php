<?php

namespace App\Http\Controllers;

use App\Services\RegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    public function __construct(private readonly RegionService $regionService)
    {
    }

    /**
     * Switch active store region from storefront web modal or header dropdown.
     */
    public function switchRegion(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'country_code' => ['required', 'string', 'max:16'],
            'sync_language' => ['sometimes', 'boolean'],
            'redirect_url' => ['nullable', 'string', 'max:2048'],
        ]);

        $syncLanguage = (bool) ($validated['sync_language'] ?? false);
        $region = $this->regionService->setRegion($validated['country_code'], $request, $syncLanguage);

        if (!$region) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'error' => true,
                    'message' => labels('front_messages.invalid_region', 'Selected region is not available.'),
                ], 422);
            }

            return back()->with('error', labels('front_messages.invalid_region', 'Selected region is not available.'));
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'error' => false,
                'message' => labels('front_messages.region_updated', 'Store region updated.'),
                'data' => $region->toApiArray(),
            ]);
        }

        $redirectUrl = $validated['redirect_url'] ?? null;
        if (is_string($redirectUrl) && $this->isSafeInternalUrl($redirectUrl, $request)) {
            return redirect()->to($redirectUrl);
        }

        return back();
    }

    /**
     * API: List active store regions and the currently detected region.
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $locale = $request->query('lang') ?? app()->getLocale();
        $current = $this->regionService->getCurrentRegion();
        $regions = $this->regionService->getActiveRegions()
            ->map(fn ($region) => $region->toApiArray($locale))
            ->values();

        return response()->json([
            'error' => false,
            'message' => 'Store regions retrieved successfully.',
            'data' => [
                'current_region' => $current->toApiArray($locale),
                'regions' => $regions,
            ],
        ]);
    }

    /**
     * API: Sync selected region from Flutter app to backend session and user DB record.
     */
    public function apiSelect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'country_code' => ['required', 'string', 'max:16'],
            'sync_language' => ['sometimes', 'boolean'],
        ]);

        $region = $this->regionService->setRegion(
            $validated['country_code'],
            $request,
            (bool) ($validated['sync_language'] ?? false)
        );

        if (!$region) {
            return response()->json([
                'error' => true,
                'message' => 'Selected region is not available.',
                'data' => null,
            ], 422);
        }

        return response()->json([
            'error' => false,
            'message' => 'Store region updated successfully.',
            'data' => $region->toApiArray(),
        ]);
    }

    private function isSafeInternalUrl(string $url, Request $request): bool
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }

        $parsed = parse_url($url);
        if (!is_array($parsed) || empty($parsed['host'])) {
            return false;
        }

        return strcasecmp($parsed['host'], $request->getHost()) === 0;
    }
}

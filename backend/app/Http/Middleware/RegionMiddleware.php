<?php

namespace App\Http\Middleware;

use App\Services\RegionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class RegionMiddleware
{
    public function __construct(private readonly RegionService $regionService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $headerCode = strtoupper(trim((string) $request->header('X-Store-Region', '')));
        $queryRegion = $headerCode === '' ? $this->regionService->resolveRegionFromStoreQuery($request) : null;

        if ($queryRegion !== null) {
            $region = $this->regionService->setRegion($queryRegion->country_code, $request, false) ?? $queryRegion;
        } else {
            $region = $this->regionService->detectRegion($request);
        }

        $request->attributes->set('store_region', $region);

        if ($request->hasSession()) {
            $request->session()->put(RegionService::SESSION_KEY, $region->country_code);
            $request->session()->put(RegionService::SESSION_DIGITAL_ONLY_KEY, (bool) $region->is_digital_only);

            if (!$request->session()->has('currency') || $request->session()->get(RegionService::SESSION_EXPLICIT_KEY)) {
                $request->session()->put('currency', $region->currency_code);
            }

            $this->regionService->syncStoreSession($region, $request->session());
        }

        View::share('currentStoreRegion', $region);
        View::share('availableStoreRegions', $this->regionService->getActiveRegions());
        View::share('showRegionWelcomeModal', !$this->regionService->hasExplicitSelection($request));

        /** @var Response $response */
        $response = $next($request);
        $finalRegion = $this->regionService->getCurrentRegion();
        $response->headers->set('X-Store-Region', (string) ($finalRegion->country_code ?: $region->country_code));

        return $response;
    }
}

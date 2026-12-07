<?php

namespace App\Providers;

use App\Models\AIAssistantConfig;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('ai_assistant', function (Request $request) {
            $limit = max(
                1,
                (int) (AIAssistantConfig::currentConfig()->rate_limit_per_minute ?: config('ai.rate_limit_per_minute', 10))
            );
            $key = $request->user()?->id ? 'user:' . $request->user()->id : 'ip:' . $request->ip();

            return Limit::perMinute($limit)->by($key)->response(function () {
                return response()->json([
                    'error' => true,
                    'message' => 'تجاوزت الحد المسموح من الرسائل في الدقيقة. يرجى الانتظار قليلاً ثم المحاولة مرة أخرى.',
                    'code' => 429,
                ], 429);
            });
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('api')
                ->prefix('seller_api')
                ->group(base_path('routes/seller_api.php'));
                
            Route::middleware('api')
                ->prefix('delivery_boy_api')
                ->group(base_path('routes/delivery_boy_api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}

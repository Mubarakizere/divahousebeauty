<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    protected function routesAreCached()
    {
        $cachedPath = $this->app->getCachedRoutesPath();

        if (PHP_SAPI !== 'cli' && is_file($cachedPath)) {
            $webHash   = @md5_file(base_path('routes/web.php')) ?: '';
            $apiHash   = @md5_file(base_path('routes/api.php')) ?: '';
            $stampFile = storage_path('framework/cache/routes_manifest.hash');
            $expected  = $webHash . ':' . $apiHash;
            $stored    = is_file($stampFile) ? trim((string) @file_get_contents($stampFile)) : null;

            if ($stored !== $expected) {
                @unlink($cachedPath);
                if (is_dir(dirname($stampFile))) {
                    @file_put_contents($stampFile, $expected);
                }
                return false;
            }
        }

        return parent::routesAreCached();
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}

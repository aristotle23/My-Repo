<?php

namespace App\Providers;

use App\Models\Provider;
use App\ThirdParty\IdentityProviders\Contract\ProviderContract;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->bind(ProviderContract::class, function(Application $app) {
            $provider = Provider::where("is_active", 1)->first();
            return $app->make($provider->class_path);
        });
        RateLimiter::for('sensitive', function (Request $request) {
            return Limit::perSecond(decaySeconds: 10, maxAttempts: 1)->response(function (Request $request, array $headers) {
                    return response()->json(data: ["status" => false, "message" => "Too many attempts"],status: 429);
                });
        });
    }
}

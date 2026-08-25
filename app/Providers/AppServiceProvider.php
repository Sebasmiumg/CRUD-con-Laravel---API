<?php

namespace App\Providers;

use App\Models\Passport\AuthCode;
use App\Models\Passport\Client;
use App\Models\Passport\DeviceCode;
use App\Models\Passport\RefreshToken;
use App\Models\Passport\Token;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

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
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(
            config('printflow.api_rate_limit'),
        )->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        Passport::useClientModel(Client::class);
        Passport::useTokenModel(Token::class);
        Passport::useAuthCodeModel(AuthCode::class);
        Passport::useRefreshTokenModel(RefreshToken::class);
        Passport::useDeviceCodeModel(DeviceCode::class);
        Passport::enablePasswordGrant();
        Passport::tokensExpireIn(now()->addMinutes(config('printflow.passport.token_ttl')));
        Passport::refreshTokensExpireIn(now()->addMinutes(config('printflow.passport.refresh_token_ttl')));

        Passport::tokensCan([
            'print-jobs:read' => 'Ver trabajos de impresión',
            'print-jobs:write' => 'Crear, actualizar y eliminar trabajos de impresión',
        ]);
        Passport::defaultScopes(['print-jobs:read', 'print-jobs:write']);
    }
}

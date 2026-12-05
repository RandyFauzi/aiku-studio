<?php

namespace App\Providers;

use App\Http\Controllers\McpOAuthController;
use App\Services\Mcp\McpOAuthAccessToken;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::ignoreRoutes();
        config(['auth.guards.mcp-oauth' => ['driver' => 'passport', 'provider' => 'users']]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::authorizationView('auth.mcp-authorize');
        Passport::useAccessTokenEntity(McpOAuthAccessToken::class);
        Passport::tokensCan([McpOAuthController::SCOPE => 'Membaca data AIKU Studio sesuai izin akun Anda']);
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(7));
    }
}

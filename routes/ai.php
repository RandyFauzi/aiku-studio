<?php

use App\Http\Controllers\McpOAuthController;
use App\Http\Middleware\AikuMcpOAuth;
use App\Http\Middleware\AuditAikuMcp;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Server\Middleware\AddWwwAuthenticateHeader;
use Laravel\Mcp\Server\Middleware\ValidateOrigin;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Http\Controllers\AuthorizationController;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController;
use App\Http\Middleware\AuthenticateAikuMcp;
use App\Mcp\Servers\AikuServer;
use Laravel\Mcp\Facades\Mcp;

$rateLimit = (string) config('aiku_mcp.rate_limit', '120,1');

Mcp::web('/mcp/aiku', AikuServer::class)
    ->withoutMiddleware(AddWwwAuthenticateHeader::class)
    ->middleware([
        AuditAikuMcp::class,
        "throttle:{$rateLimit}",
        AuthenticateAikuMcp::class,
    ]);

Route::get('/mcp/aiku', fn () => response('', 405, ['Allow' => 'POST']))
    ->middleware([ValidateOrigin::class, "throttle:{$rateLimit}", AuthenticateAikuMcp::class]);

Route::get(McpOAuthController::METADATA_PATH, [McpOAuthController::class, 'resourceMetadata']);
Route::get('/.well-known/oauth-authorization-server', [McpOAuthController::class, 'authorizationMetadata']);

Route::prefix('oauth')->name('passport.')->middleware('throttle:30,1')->group(function (): void {
    Route::post('/token', [AccessTokenController::class, 'issueToken'])
        ->middleware(AikuMcpOAuth::class)->name('token');

    Route::middleware(['web', 'auth:web', AikuMcpOAuth::class])->group(function (): void {
        Route::get('/authorize', [AuthorizationController::class, 'authorize'])->name('authorizations.authorize');
        Route::post('/authorize', [ApproveAuthorizationController::class, 'approve'])->name('authorizations.approve');
        Route::delete('/authorize', [DenyAuthorizationController::class, 'deny'])->name('authorizations.deny');
    });
});

Mcp::local('aiku', AikuServer::class);

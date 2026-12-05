<?php

namespace App\Http\Middleware;

use App\Http\Controllers\McpOAuthController;
use App\Models\McpConnection;
use App\Models\User;
use App\Services\Mcp\McpAccess;
use App\Services\Mcp\McpOAuthAccessToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAikuMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('aiku_mcp.enabled', true)) {
            return response()->json([
                'jsonrpc' => '2.0',
                'error' => [
                    'code' => -32000,
                    'message' => 'AIKu MCP server is currently disabled.',
                ],
                'id' => $request->input('id'),
            ], 503);
        }

        $token = $request->bearerToken();

        if (! is_string($token) || $token === '') {
            return $this->unauthorized($request, 'Bearer token is required.');
        }

        if (! str_starts_with($token, (string) config('aiku_mcp.token_prefix', 'akm_'))) {
            $clientId = (string) config('aiku_mcp.oauth_client_id');
            if ($clientId !== '') {
                $guard = Auth::guard('mcp-oauth');
                $user = $guard->user();
                if ($user instanceof User
                    && (string) $guard->client()?->getKey() === $clientId
                    && $user->tokenCan(McpOAuthController::SCOPE)
                    && $user->tokenCan(McpOAuthAccessToken::resourceMarker())
                    && app(McpAccess::class)->allows('context', $user)) {
                    $request->attributes->set('mcp_oauth', true);

                    return $this->runAs($request, $next, $user);
                }
            }

            return $this->unauthorized($request, 'Invalid, expired, or unauthorized OAuth token.');
        }

        $hash = hash('sha256', $token);
        $connection = McpConnection::with('user')
            ->where('token_hash', $hash)
            ->first();

        if (! $connection || ! $connection->usableBy($connection->user)) {
            return $this->unauthorized($request, 'Invalid, expired, or revoked MCP token.');
        }

        $request->attributes->set('mcp_connection', $connection);
        $connection->forceFill(['last_used_at' => now()])->saveQuietly();

        return $this->runAs($request, $next, $connection->user);
    }

    private function runAs(Request $request, Closure $next, User $user): Response
    {
        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);
        $request->attributes->set('mcp_user', $user);

        return $next($request);
    }

    private function unauthorized(Request $request, string $message): Response
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'error' => [
                'code' => -32001,
                'message' => $message,
            ],
            'id' => $request->input('id'),
        ], 401, [
            'WWW-Authenticate' => 'Bearer realm="AIKu Studio MCP", resource_metadata="'.McpOAuthController::issuer().McpOAuthController::METADATA_PATH.'", scope="'.McpOAuthController::SCOPE.'"',
        ]);
    }
}

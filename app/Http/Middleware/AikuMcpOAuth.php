<?php

namespace App\Http\Middleware;

use App\Http\Controllers\McpOAuthController;
use App\Services\Mcp\McpAccess;
use App\Services\Mcp\McpOAuthAccessToken;
use Closure;
use Illuminate\Http\Request;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;

class AikuMcpOAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientId = (string) config('aiku_mcp.oauth_client_id');
        abort_unless(config('aiku_mcp.enabled') && $clientId !== ''
            && str_starts_with(McpOAuthController::issuer(), 'https://'), 404);

        if ($request->routeIs('passport.token')) {
            // The authorization server serves one resource. Require the same
            // resource on every exchange and pin the authenticated client.
            if ($request->input('resource') !== McpOAuthController::resource()) {
                return $this->error('invalid_target');
            }
            if (($request->getUser() ?? $request->input('client_id')) !== $clientId
                || ! in_array($request->input('client_id'), [null, $clientId], true)) {
                return $this->error('invalid_client');
            }
            if (! in_array($request->input('grant_type'), ['authorization_code', 'refresh_token'], true)) {
                return $this->error('unsupported_grant_type');
            }
            if ($request->filled('scope')) {
                return $this->error('invalid_scope');
            }

            // A refresh token carries the original resource marker. Only the
            // canonical marker is recognized, so a token cannot move hosts.
            Passport::tokensCan([
                McpOAuthController::SCOPE => 'Membaca data AIKU Studio sesuai izin akun Anda',
                McpOAuthAccessToken::resourceMarker() => 'Resource MCP AIKU Studio',
            ]);

            return $next($request);
        }

        abort_unless(app(McpAccess::class)->allows('context', $request->user()), 403);

        if ($request->isMethod('GET')) {
            $challenge = $request->query('code_challenge');
            abort_unless(
                $request->query('client_id') === $clientId
                && $request->query('resource') === McpOAuthController::resource()
                && $request->query('response_type') === 'code'
                && $request->query('scope') === McpOAuthController::SCOPE
                && $request->query('code_challenge_method') === 'S256'
                && is_string($challenge)
                && preg_match('/\A[A-Za-z0-9_-]{43}\z/', $challenge),
                400,
                'Permintaan OAuth MCP tidak valid.'
            );
        }

        return $next($request);
    }

    private function error(string $error): Response
    {
        return response()->json(['error' => $error], 400, ['Cache-Control' => 'no-store']);
    }
}

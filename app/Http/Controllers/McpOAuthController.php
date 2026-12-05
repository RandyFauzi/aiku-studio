<?php

namespace App\Http\Controllers;

class McpOAuthController
{
    public const SCOPE = 'mcp:read';

    public const METADATA_PATH = '/.well-known/oauth-protected-resource/mcp/aiku';

    public static function issuer(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    public static function resource(): string
    {
        return self::issuer().'/mcp/aiku';
    }

    public function resourceMetadata()
    {
        return response()->json([
            'resource' => self::resource(),
            'authorization_servers' => [self::issuer()],
            'scopes_supported' => [self::SCOPE],
            'bearer_methods_supported' => ['header'],
        ]);
    }

    public function authorizationMetadata()
    {
        return response()->json([
            'issuer' => self::issuer(),
            'authorization_endpoint' => self::issuer().'/oauth/authorize',
            'token_endpoint' => self::issuer().'/oauth/token',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post'],
            'scopes_supported' => [self::SCOPE],
        ]);
    }
}

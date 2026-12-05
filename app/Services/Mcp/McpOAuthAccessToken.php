<?php

namespace App\Services\Mcp;

use App\Http\Controllers\McpOAuthController;
use Laravel\Passport\Bridge\AccessToken;
use Laravel\Passport\Bridge\Scope;
use League\OAuth2\Server\Entities\ClientEntityInterface;

class McpOAuthAccessToken extends AccessToken
{
    public function __construct(?string $userIdentifier, array $scopes, ClientEntityInterface $client)
    {
        parent::__construct($userIdentifier, $scopes, $client);

        // Passport uses JWT aud for the client ID. Add a signed resource marker
        // to the access token as well, independent of that client audience.
        $this->addScope(new Scope(self::resourceMarker()));
    }

    public static function resourceMarker(): string
    {
        return 'resource:'.hash('sha256', McpOAuthController::resource());
    }
}

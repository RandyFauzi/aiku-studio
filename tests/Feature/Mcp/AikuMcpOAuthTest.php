<?php

namespace Tests\Feature\Mcp;

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\ClientRepository;
use phpseclib4\Crypt\RSA;
use Tests\TestCase;

class AikuMcpOAuthTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://aiku.example.test';
    private const RESOURCE = self::BASE.'/mcp/aiku';
    private const CALLBACK = 'https://chatgpt.com/connector/oauth/test-callback';

    public function test_public_oauth_discovery(): void
    {
        config(['app.url' => self::BASE]);
        $metadata = '/.well-known/oauth-protected-resource/mcp/aiku';

        foreach ([$this->get('/mcp/aiku'), $this->postJson('/mcp/aiku')] as $response) {
            $response->assertUnauthorized();
            $this->assertStringContainsString('resource_metadata="'.self::BASE.$metadata.'"', $response->headers->get('WWW-Authenticate'));
        }

        $this->getJson($metadata)->assertOk()->assertJsonPath('resource', self::RESOURCE)
            ->assertJsonPath('authorization_servers.0', self::BASE);
        $this->getJson('/.well-known/oauth-authorization-server')->assertOk()
            ->assertJsonPath('token_endpoint', self::BASE.'/oauth/token')
            ->assertJsonPath('code_challenge_methods_supported', ['S256'])
            ->assertJsonMissingPath('registration_endpoint');
    }

    public function test_chatgpt_pkce_flow_and_mcp_tool_permissions(): void
    {
        $key = RSA::createKey(2048);
        $privateKey = $key->toString('PKCS8');
        $publicKey = $key->getPublicKey()->toString('PKCS8');
        $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('ChatGPT test', [self::CALLBACK]);
        config([
            'app.url' => self::BASE,
            'passport.private_key' => $privateKey,
            'passport.public_key' => $publicKey,
            'aiku_mcp.oauth_client_id' => (string) $client->getKey(),
        ]);
        $user = User::factory()->create(['role' => 'contributor', 'password' => Hash::make('local-test-password')]);

        $verifier = bin2hex(random_bytes(32));
        $parameters = [
            'client_id' => (string) $client->getKey(),
            'redirect_uri' => self::CALLBACK,
            'response_type' => 'code',
            'scope' => 'mcp:read',
            'resource' => self::RESOURCE,
            'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'state' => 'test-state',
        ];
        $url = '/oauth/authorize?'.http_build_query($parameters);
        $this->get($url)->assertRedirect(route('login'));
        $login = $this->post('/login', ['email' => $user->email, 'password' => 'local-test-password'])
            ->assertRedirect();
        $location = $login->headers->get('Location');
        $this->assertSame('/oauth/authorize', parse_url($location, PHP_URL_PATH));
        parse_str(parse_url($location, PHP_URL_QUERY), $continued);
        $this->assertEquals($parameters, $continued);
        foreach (['resource' => self::BASE.'/other', 'code_challenge_method' => 'plain', 'scope' => 'mcp:write'] as $field => $value) {
            $this->get('/oauth/authorize?'.http_build_query(array_replace($parameters, [$field => $value])))->assertBadRequest();
        }
        $this->getJson('/oauth/authorize?'.http_build_query(array_replace($parameters, ['redirect_uri' => self::CALLBACK.'/other'])))
            ->assertUnauthorized();
        $this->get($url)->assertOk()->assertSessionHas('authToken');
        $approval = $this->post('/oauth/authorize', [
            'auth_token' => session('authToken'),
            'client_id' => $client->getKey(),
            'state' => $parameters['state'],
        ])->assertRedirect();
        $redirect = $approval->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK.'?', $redirect);
        parse_str(parse_url($redirect, PHP_URL_QUERY), $callback);
        $this->assertSame('test-state', $callback['state']);

        Auth::forgetGuards();
        $exchange = [
            'grant_type' => 'authorization_code',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'code' => $callback['code'],
            'code_verifier' => $verifier,
            'redirect_uri' => self::CALLBACK,
            'resource' => self::RESOURCE,
        ];
        $this->post('/oauth/token', [...$exchange, 'resource' => self::BASE.'/other'])->assertBadRequest();
        $this->post('/oauth/token', [...$exchange, 'code_verifier' => str_repeat('x', 64)])->assertBadRequest();
        $tokens = $this->post('/oauth/token', $exchange)->assertOk()->json();
        $token = $tokens['access_token'];
        $this->post('/oauth/token', $exchange)->assertBadRequest();

        $this->rpc($token, 'initialize', [
            'protocolVersion' => '2025-11-25',
            'capabilities' => (object) [],
            'clientInfo' => ['name' => 'test', 'version' => '1'],
        ])->assertOk()->assertJsonPath('result.serverInfo.name', 'AIKu Studio MCP Server');
        $list = $this->rpc($token, 'tools/list')->assertOk();
        $tools = collect($list->json('result.tools'));
        $this->assertNotEmpty($tools);
        $this->assertTrue($tools->every(fn ($tool) => data_get($tool, 'annotations.readOnlyHint') === true));
        $this->assertNotContains('aiku_list_contributors', $tools->pluck('name'));
        $this->rpc($token, 'tools/call', ['name' => 'aiku_get_context'])
            ->assertOk()->assertJsonPath('result.structuredContent.ok', true);
        $this->assertDatabaseHas('mcp_tool_calls', ['user_id' => $user->id, 'tool_name' => 'aiku_get_context']);
        $this->rpc($token, 'tools/call', ['name' => 'aiku_list_contributors'])->assertJsonStructure(['error']);

        config(['aiku_mcp.oauth_client_id' => 'another-client']);
        $this->rpc($token, 'tools/list')->assertUnauthorized();
        config(['aiku_mcp.oauth_client_id' => (string) $client->getKey()]);
        $claims = json_decode(JWT::urlsafeB64Decode(explode('.', $token)[1]), true, flags: JSON_THROW_ON_ERROR);
        $expired = JWT::encode([...$claims, 'iat' => time() - 3600, 'nbf' => time() - 3600, 'exp' => time() - 1], $privateKey, 'RS256');
        $this->rpc($expired, 'tools/list')->assertUnauthorized();
        config(['app.url' => 'https://another.example.test']);
        $this->rpc($token, 'tools/list')->assertUnauthorized();
        config(['app.url' => self::BASE]);

        $refresh = [
            'grant_type' => 'refresh_token',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'refresh_token' => $tokens['refresh_token'],
            'resource' => self::RESOURCE,
        ];
        $refreshed = $this->post('/oauth/token', $refresh)->assertOk()->json('access_token');
        $this->rpc($refreshed, 'tools/list')->assertOk();
        $this->rpc($token, 'tools/list')->assertUnauthorized();
        $user->forceFill(['is_active' => false])->save();
        $this->rpc($refreshed, 'tools/list')->assertUnauthorized();
    }

    private function rpc(string $token, string $method, array $params = [])
    {
        Auth::forgetGuards();

        return $this->withToken($token)->postJson('/mcp/aiku', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params,
        ]);
    }
}

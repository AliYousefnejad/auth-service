<?php

use App\Models\OAuthClient;
use App\Models\User;
use App\Service\Auth\BlockService;
use App\Service\Auth\PasswordService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;

const CALLBACK = 'https://shop.example.com/callback';

beforeEach(function () {
    $key = openssl_pkey_new(['private_key_bits' => 2048]);
    openssl_pkey_export($key, $privateKey);
    config(['passport.private_key' => $privateKey, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);

    $this->user = User::factory()->create(['name' => 'Sam', 'email' => 'sam@example.com', 'phone' => '+491701234567']);
    $this->verifier = Str::random(64);
});

function createClient(bool $confidential = true, ?User $owner = null): OAuthClient
{
    return app(ClientRepository::class)->createAuthorizationCodeGrantClient('Shop', [CALLBACK], $confidential, $owner);
}

function authorizeUrl(OAuthClient $client, array $overrides = []): string
{
    return '/oauth/authorize?'.http_build_query([
        'client_id' => $client->id,
        'redirect_uri' => CALLBACK,
        'response_type' => 'code',
        'scope' => 'profile email',
        'state' => 'state-123',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', test()->verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
        ...$overrides,
    ]);
}

function codeFrom(TestResponse $response): string
{
    parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

    expect($query['state'])->toBe('state-123');

    return $query['code'];
}

function exchange(OAuthClient $client, string $code, array $overrides = []): TestResponse
{
    return test()->postJson('/oauth/token', array_filter([
        'grant_type' => 'authorization_code',
        'client_id' => $client->id,
        'client_secret' => $client->plainSecret,
        'redirect_uri' => CALLBACK,
        'code_verifier' => test()->verifier,
        'code' => $code,
        ...$overrides,
    ]));
}

function userInfo(string $accessToken): TestResponse
{
    app('auth')->forgetGuards();

    return test()->getJson('/api/v1/user', ['Authorization' => "Bearer {$accessToken}"]);
}

it('logs a user in to our own application without a consent page', function () {
    $client = createClient();

    $this->get(authorizeUrl($client))->assertRedirect('/login');
    $tokens = exchange($client, codeFrom($this->actingAs($this->user)->get(authorizeUrl($client))))->assertOk()->json();

    expect($tokens['expires_in'])->toBeLessThanOrEqual(900);
    userInfo($tokens['access_token'])->assertOk()->assertExactJson(['data' => [
        'id' => (string) $this->user->id, 'status' => 'active', 'name' => 'Sam', 'email' => 'sam@example.com', 'email_verified' => true,
    ]]);
});

it('asks for consent for public and third-party clients', function (bool $confidential, bool $hasOwner) {
    $client = createClient($confidential, $hasOwner ? User::factory()->create() : null);

    $this->actingAs($this->user)->get(authorizeUrl($client))->assertOk()->assertSee('Shop')->assertSee('See your email address');

    $code = codeFrom($this->post('/oauth/authorize', ['auth_token' => session('authToken')]));
    exchange($client, $code)->assertOk();
})->with([
    'mobile app' => [false, false],
    'third party' => [true, true],
]);

it('rejects an unregistered callback address', function () {
    $this->actingAs($this->user)
        ->get(authorizeUrl(createClient(), ['redirect_uri' => 'https://evil.example.com']))
        ->assertUnauthorized();
});

it('rejects a stolen code without the verifier and a code that was already used', function () {
    $client = createClient();
    $code = codeFrom($this->actingAs($this->user)->get(authorizeUrl($client)));

    exchange($client, $code, ['code_verifier' => Str::random(64)])->assertBadRequest();
    exchange($client, $code)->assertOk();
    exchange($client, $code)->assertBadRequest();
});

it('returns 401 without a valid token', function () {
    $this->getJson('/api/v1/user')->assertUnauthorized();
    userInfo('forged')->assertUnauthorized();
});

it('ends access for other applications after a block or password change', function (Closure $action) {
    Notification::fake();
    $client = createClient();
    $this->actingAs($this->user);
    $tokens = exchange($client, codeFrom($this->get(authorizeUrl($client))))->json();
    $unusedCode = codeFrom($this->get(authorizeUrl($client)));

    $action($this->user);

    userInfo($tokens['access_token'])->assertUnauthorized();
    exchange($client, $unusedCode)->assertBadRequest();
    $this->postJson('/oauth/token', [
        'grant_type' => 'refresh_token',
        'client_id' => $client->id,
        'client_secret' => $client->plainSecret,
        'refresh_token' => $tokens['refresh_token'],
    ])->assertBadRequest();
})->with([
    'block' => [fn (User $user) => app(BlockService::class)->block(User::factory()->create(), $user)],
    'password change' => [fn (User $user) => app(PasswordService::class)->change($user, 'a-brand-new-password')],
]);

it('does not offer the unsafe or unused grants', function () {
    $this->postJson('/oauth/token', ['grant_type' => 'password'])->assertBadRequest();
    $this->get('/oauth/device')->assertNotFound();
});

<?php

use App\Enums\LoginMethod;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;

beforeEach(function () {
    config(['services.google.client_id' => 'id', 'services.github.client_id' => 'id']);
});

function fakeProvider(string $provider = 'google', array $overrides = []): void
{
    $data = ['id' => '1001', 'name' => 'Sam', 'email' => 'Sam@Example.com', 'email_verified' => true, ...$overrides];

    Socialite::fake($provider, (new ProviderUser)->setRaw($data)->map([
        'id' => $data['id'], 'name' => $data['name'], 'email' => $data['email'],
    ]));
}

it('creates a user on the first login and reuses it afterwards', function (string $provider) {
    fakeProvider($provider);

    $this->get("/auth/{$provider}/callback")->assertRedirect('/dashboard');
    $this->post('/logout');
    $this->get("/auth/{$provider}/callback")->assertRedirect('/dashboard');

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->email)->toBe('sam@example.com')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->loginAttempts()->pluck('method')->unique()->all())->toBe([LoginMethod::from($provider)]);
})->with(['google', 'github']);

it('does not take over an existing account with the same email', function () {
    fakeProvider();
    User::factory()->create(['email' => 'sam@example.com']);

    $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('rejects an unverified or missing email', function (array $overrides) {
    fakeProvider(overrides: $overrides);

    $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('login');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
})->with([
    'unverified' => [['email_verified' => false]],
    'missing' => [['email' => null]],
]);

it('refuses a blocked user', function () {
    fakeProvider();
    $user = User::factory()->create();
    $user->socialAccounts()->create(['provider' => 'google', 'provider_id' => '1001']);
    $user->forceFill(['blocked_at' => now()])->save();

    $this->get('/auth/google/callback')->assertSessionHasErrors(['login' => __('auth.blocked')]);

    $this->assertGuest();
});

it('returns to the login page when the user cancels', function () {
    $this->get('/auth/google/callback?error=access_denied')->assertRedirect('/login')->assertSessionHasErrors('login');
});

it('returns 404 for unknown and unconfigured providers', function () {
    config(['services.github.client_id' => null]);

    $this->get('/auth/facebook/redirect')->assertNotFound();
    $this->get('/auth/github/redirect')->assertNotFound();
    $this->get('/login')->assertSee('Continue with Google')->assertDontSee('Continue with GitHub');
});

it('connects and disconnects a provider on the account page', function () {
    fakeProvider();
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->get('/account/social/google/connect')->assertRedirect();
    $this->get('/auth/google/callback')->assertRedirect('/dashboard');
    expect($user->socialAccounts()->count())->toBe(1);

    $this->delete('/account/social/google')->assertRedirect('/dashboard');
    expect($user->socialAccounts()->count())->toBe(0);
});

it('does not connect a provider without a request from the account page', function () {
    fakeProvider();
    $user = User::factory()->create();

    $this->actingAs($user)->get('/auth/google/callback')->assertRedirect('/dashboard');

    expect($user->socialAccounts()->count())->toBe(0);
});

it('does not connect a provider account that belongs to another user', function () {
    fakeProvider();
    User::factory()->create()->socialAccounts()->create(['provider' => 'google', 'provider_id' => '1001']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['social_connect_user_id' => $user->id])
        ->get('/auth/google/callback')
        ->assertSessionHasErrors('social');
});

it('keeps the last way to log in', function () {
    $user = User::factory()->create(['password' => null]);
    $user->socialAccounts()->create(['provider' => 'google', 'provider_id' => '1001']);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete('/account/social/google')
        ->assertSessionHasErrors('social');

    expect($user->socialAccounts()->count())->toBe(1);
});

it('rejects password login for a user without a password', function () {
    fakeRecaptcha();
    User::factory()->create(['email' => 'sam@example.com', 'password' => null]);

    $this->post('/login', ['login' => 'sam@example.com', 'password' => 'anything', 'g-recaptcha-response' => 'token'])
        ->assertSessionHasErrors('login');
});

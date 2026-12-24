<?php

use App\Enums\LoginMethod;
use App\Enums\LoginStatus;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Service\Auth\RecaptchaVerifier;
use Illuminate\Support\Facades\Http;

function loginData(array $overrides = []): array
{
    return [
        'login' => 'sam@example.com',
        'password' => 'password',
        'g-recaptcha-response' => 'token',
        ...$overrides,
    ];
}

it('shows the login form with a captcha', function () {
    $this->get('/login')->assertOk()->assertSee('g-recaptcha', false);
});

it('logs in with an email or phone in any common format', function (string $login) {
    fakeRecaptcha();
    $user = User::factory()->create(['email' => 'Sam@Example.com', 'phone' => '+491701234567']);

    $this->post('/login', loginData(['login' => $login]))->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
})->with(['sam@example.com', 'SAM@example.com', '+491701234567', '0049 170 123-4567']);

it('changes the session id after login', function () {
    fakeRecaptcha();
    User::factory()->create(['email' => 'sam@example.com']);
    $this->get('/login');
    $sessionId = session()->getId();

    $this->post('/login', loginData());

    expect(session()->getId())->not->toBe($sessionId);
});

it('records the ip address and browser of a successful login', function () {
    fakeRecaptcha();
    $user = User::factory()->create(['email' => 'sam@example.com']);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->withHeader('User-Agent', 'Test Browser')
        ->post('/login', loginData());

    $this->assertDatabaseHas('login_attempts', [
        'user_id' => $user->id,
        'status' => LoginStatus::Succeeded,
        'method' => LoginMethod::Password,
        'ip_address' => '203.0.113.7',
        'user_agent' => 'Test Browser',
    ]);
});

it('ignores a forged forwarded ip address unless the proxy is trusted', function (?string $proxies, string $recordedIp) {
    fakeRecaptcha();
    config(['trustedproxy.proxies' => $proxies]);
    User::factory()->create(['email' => 'sam@example.com']);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
        ->withHeader('X-Forwarded-For', '203.0.113.9')
        ->post('/login', loginData());

    expect(LoginAttempt::sole()->ip_address)->toBe($recordedIp);
})->with([
    'no trusted proxy' => [null, '10.0.0.5'],
    'trusted proxy' => ['10.0.0.0/8', '203.0.113.9'],
]);

it('rejects a wrong password and records the failure', function () {
    fakeRecaptcha();
    $user = User::factory()->create(['email' => 'sam@example.com']);

    $this->post('/login', loginData(['password' => 'wrong']))
        ->assertSessionHasErrors(['login' => __('auth.failed')]);

    $this->assertGuest();
    $this->assertDatabaseHas('login_attempts', ['user_id' => $user->id, 'status' => LoginStatus::Failed]);
});

it('gives an unknown account the same error as a wrong password', function (string $login) {
    fakeRecaptcha();
    User::factory()->create(['phone' => null]);

    $this->post('/login', loginData(['login' => $login]))
        ->assertSessionHasErrors(['login' => __('auth.failed')]);

    $this->assertGuest();
    $this->assertDatabaseHas('login_attempts', ['user_id' => null, 'status' => LoginStatus::Failed]);
})->with(['nobody@example.com', '+491709999999', '---']);

it('rejects a login when google refuses the captcha', function () {
    fakeRecaptcha(success: false);
    User::factory()->create(['email' => 'sam@example.com']);

    $this->post('/login', loginData())->assertSessionHasErrors('g-recaptcha-response');

    $this->assertGuest();
});

it('rejects a login without a captcha', function () {
    User::factory()->create(['email' => 'sam@example.com']);

    $this->post('/login', loginData(['g-recaptcha-response' => null]))
        ->assertSessionHasErrors('g-recaptcha-response');

    $this->assertGuest();
});

it('rejects a login when google is unreachable', function () {
    config(['services.recaptcha.secret_key' => 'test-secret']);
    Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::failedConnection()]);
    User::factory()->create(['email' => 'sam@example.com']);

    $this->post('/login', loginData())->assertSessionHasErrors('g-recaptcha-response');

    $this->assertGuest();
});

it('rejects every login in production while the public test key is configured', function () {
    fakeRecaptcha();
    config(['services.recaptcha.secret_key' => RecaptchaVerifier::TEST_SECRET]);
    $this->app['env'] = 'production';
    User::factory()->create(['email' => 'sam@example.com']);

    expect(app(RecaptchaVerifier::class)->verify('token'))->toBeFalse();
});

it('blocks the sixth attempt from one ip address even with the right password', function () {
    fakeRecaptcha();
    User::factory()->create(['email' => 'sam@example.com']);
    foreach (range(1, 5) as $attempt) {
        $this->post('/login', loginData(['password' => 'wrong']));
    }

    $this->post('/login', loginData())->assertSessionHasErrors('login');
    $this->post('/login', loginData())->assertSessionHasErrors('login');

    $this->assertGuest();
    expect(LoginAttempt::where('status', LoginStatus::Blocked)->count())->toBe(1);

    $this->travel(6)->minutes();
    $this->post('/login', loginData())->assertRedirect('/dashboard');
});

it('returns 429 after thirty form submissions a minute from one ip address', function () {
    foreach (range(1, 30) as $attempt) {
        $this->post('/login');
    }

    $this->post('/login')->assertTooManyRequests();
});

it('logs out and closes the dashboard', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
    $this->get('/dashboard')->assertRedirect('/login');
});

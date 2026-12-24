<?php

use App\Models\User;
use App\Notifications\PasswordChanged;
use App\Notifications\PasswordResetCode;
use App\Notifications\PasswordResetLink;
use App\Service\Sms\LogSmsSender;
use App\Service\Sms\SmsSender;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

const NEW_PASSWORD = ['password' => 'a-brand-new-password', 'password_confirmation' => 'a-brand-new-password'];

function requestReset(string $login): void
{
    test()->post('/forgot-password', ['login' => $login, 'g-recaptcha-response' => 'token']);
}

function sentCode(User $user): string
{
    return Notification::sent($user, PasswordResetCode::class)->last()->code;
}

it('resets a password with an emailed link that works once', function () {
    Notification::fake();
    fakeRecaptcha();
    $user = User::factory()->create(['email' => 'sam@example.com']);
    requestReset('Sam@Example.com');
    $token = Notification::sent($user, PasswordResetLink::class)->sole()->token;
    $data = ['token' => $token, 'email' => 'sam@example.com', ...NEW_PASSWORD];

    $this->get("/reset-password/{$token}?email=sam@example.com")->assertOk();
    $this->post('/reset-password', $data)->assertRedirect('/login');
    $this->post('/reset-password', $data)->assertSessionHasErrors('email');

    expect(Hash::check('a-brand-new-password', $user->fresh()->password))->toBeTrue();
    Notification::assertSentToTimes($user, PasswordChanged::class, 1);
});

it('resets a password with an sms code that works once', function () {
    Notification::fake();
    fakeRecaptcha();
    $user = User::factory()->create(['phone' => '+491701234567']);
    requestReset('0049 170 1234567');
    $code = sentCode($user);

    $this->post('/reset-password-code', ['code' => $code, ...NEW_PASSWORD])->assertRedirect('/login');
    expect(Hash::check('a-brand-new-password', $user->fresh()->password))->toBeTrue();

    $this->withSession(['password_reset_phone' => '+491701234567'])
        ->post('/reset-password-code', ['code' => $code, ...NEW_PASSWORD])
        ->assertSessionHasErrors('code');
});

it('sends the sms code to the phone of the user', function () {
    fakeRecaptcha();
    User::factory()->create(['phone' => '+491701234567']);
    $this->mock(SmsSender::class)
        ->shouldReceive('send')
        ->once()
        ->withArgs(fn (string $phone, string $message): bool => $phone === '+491701234567' && preg_match('/\b\d{6}\b/', $message) === 1);

    requestReset('+491701234567');
});

it('refuses to write sms codes to the log in production', function () {
    $this->app['env'] = 'production';

    (new LogSmsSender)->send('+491701234567', 'code');
})->throws(RuntimeException::class);

it('rejects the right code after five wrong ones', function () {
    Notification::fake();
    fakeRecaptcha();
    $user = User::factory()->create(['phone' => '+491701234567']);
    requestReset('+491701234567');
    $code = sentCode($user);
    $wrongCode = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $attempt) {
        $this->post('/reset-password-code', ['code' => $wrongCode, ...NEW_PASSWORD])->assertSessionHasErrors('code');
    }

    $this->post('/reset-password-code', ['code' => $code, ...NEW_PASSWORD])->assertSessionHasErrors('code');
});

it('rejects an expired code', function () {
    Notification::fake();
    fakeRecaptcha();
    $user = User::factory()->create(['phone' => '+491701234567']);
    requestReset('+491701234567');

    $this->travel(11)->minutes();

    $this->post('/reset-password-code', ['code' => sentCode($user), ...NEW_PASSWORD])->assertSessionHasErrors('code');
});

it('gives known and unknown accounts the same answer', function (string $known, string $unknown) {
    Notification::fake();
    fakeRecaptcha();
    User::factory()->create(['email' => 'sam@example.com', 'phone' => '+491701234567']);
    $answer = fn (string $login): array => [
        ($response = $this->from('/forgot-password')->post('/forgot-password', ['login' => $login, 'g-recaptcha-response' => 'token']))->headers->get('Location'),
        $response->getSession()->get('status'),
    ];

    expect($answer($known))->toBe($answer($unknown));
})->with([
    'email' => ['sam@example.com', 'nobody@example.com'],
    'phone' => ['+491701234567', '+491709999999'],
]);

it('sends at most three messages in fifteen minutes', function () {
    Notification::fake();
    fakeRecaptcha();
    $user = User::factory()->create(['phone' => '+491701234567']);

    foreach (range(1, 4) as $attempt) {
        requestReset('+491701234567');
    }

    Notification::assertSentToTimes($user, PasswordResetCode::class, 3);
});

it('changes the password only with the current one', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->put('/account/password', ['current_password' => 'wrong', ...NEW_PASSWORD])->assertSessionHasErrors('current_password');
    $this->put('/account/password', ['current_password' => 'password', ...NEW_PASSWORD])->assertRedirect('/dashboard');

    $this->get('/dashboard')->assertOk();
    expect(Hash::check('a-brand-new-password', $user->fresh()->password))->toBeTrue();
});

it('logs out other devices after a password change', function () {
    fakeRecaptcha();
    $user = User::factory()->create(['email' => 'sam@example.com']);
    $this->post('/login', ['login' => 'sam@example.com', 'password' => 'password', 'g-recaptcha-response' => 'token']);
    $this->get('/dashboard')->assertOk();

    $user->update(['password' => 'changed-on-another-device']);
    $this->app['auth']->forgetGuards();

    $this->get('/dashboard')->assertRedirect('/login');
});

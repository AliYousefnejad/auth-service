<?php

use App\Enums\LoginMethod;
use App\Enums\LoginStatus;
use App\Models\User;
use App\Service\Auth\TwoFactorService;
use PragmaRX\Google2FA\Google2FA;

function appCode(User $user, int $stepOffset = 0): string
{
    $google2fa = new Google2FA;

    return $google2fa->oathTotp($user->fresh()->two_factor_secret, $google2fa->getTimestamp() + $stepOffset);
}

function wrongAppCode(User $user): string
{
    $validCodes = array_map(fn (int $offset): string => appCode($user, $offset), range(-2, 2));

    return collect(['000000', '111111', '222222', '333333', '444444', '555555'])->diff($validCodes)->first();
}

/**
 * @return array{User, list<string>}
 */
function userWithTwoFactor(): array
{
    $user = User::factory()->create(['email' => 'sam@example.com']);
    $service = app(TwoFactorService::class);
    $service->start($user);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();

    return [$user, $service->replaceRecoveryCodes($user)];
}

function loginWithPassword(): void
{
    fakeRecaptcha();
    test()->post('/login', ['login' => 'sam@example.com', 'password' => 'password', 'g-recaptcha-response' => 'token'])->assertRedirect('/login/two-factor');
    test()->assertGuest();
}

it('turns on only after a valid first code and shows the recovery codes once', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->post('/account/two-factor')->assertRedirect('/account/two-factor');
    $this->get('/account/two-factor')->assertSee('<svg', false)->assertSee($user->fresh()->two_factor_secret);
    $this->post('/account/two-factor/confirm', ['code' => wrongAppCode($user)])->assertSessionHasErrors('code');
    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();

    $this->post('/account/two-factor/confirm', ['code' => appCode($user)])->assertSessionHas('recoveryCodes');
    $recoveryCode = session('recoveryCodes')[0];
    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();

    $this->get('/account/two-factor')->assertSee($recoveryCode);
    $this->get('/account/two-factor')->assertDontSee($recoveryCode)->assertDontSee($user->fresh()->two_factor_secret);
});

it('asks for an app code after the password and records the original method', function () {
    [$user] = userWithTwoFactor();
    loginWithPassword();

    $this->post('/login/two-factor', ['code' => appCode($user)])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->loginAttempts()->sole())->method->toBe(LoginMethod::Password)->status->toBe(LoginStatus::Succeeded);
});

it('rejects a wrong code and records the failure', function () {
    [$user] = userWithTwoFactor();
    loginWithPassword();

    $this->post('/login/two-factor', ['code' => wrongAppCode($user)])->assertSessionHasErrors('code');

    $this->assertGuest();
    expect($user->loginAttempts()->sole())->method->toBe(LoginMethod::TwoFactor)->status->toBe(LoginStatus::Failed);
});

it('accepts each app code and recovery code only once', function (bool $useRecoveryCode) {
    [$user, $recoveryCodes] = userWithTwoFactor();
    $code = $useRecoveryCode ? strtoupper($recoveryCodes[0]) : appCode($user);
    loginWithPassword();
    $this->post('/login/two-factor', ['code' => $code])->assertRedirect('/dashboard');
    $this->post('/logout');

    loginWithPassword();
    $this->post('/login/two-factor', ['code' => $code])->assertSessionHasErrors('code');

    $this->assertGuest();
})->with(['app code' => false, 'recovery code' => true]);

it('keeps the limit when the login is started again', function () {
    [$user] = userWithTwoFactor();
    loginWithPassword();
    foreach (range(1, 5) as $attempt) {
        $this->post('/login/two-factor', ['code' => wrongAppCode($user)]);
    }

    loginWithPassword();
    $this->post('/login/two-factor', ['code' => appCode($user)])->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('also protects login with an sms code', function () {
    [$user] = userWithTwoFactor();
    $user->forceFill(['phone' => '+989121234567', 'phone_verified_at' => now()])->save();
    fakeRecaptcha();
    $sms = fakeSms();
    $this->post('/login/code', ['phone' => '09121234567', 'g-recaptcha-response' => 'token']);

    $this->post('/login/code/verify', ['code' => $sms->lastCode()])->assertRedirect('/login/two-factor');

    $this->assertGuest();
});

it('cannot open the second step without the first or after ten minutes', function () {
    [$user] = userWithTwoFactor();
    $this->get('/login/two-factor')->assertRedirect('/login');
    loginWithPassword();

    $this->travel(11)->minutes();

    $this->post('/login/two-factor', ['code' => appCode($user)])->assertRedirect('/login');
    $this->assertGuest();
});

it('turns off again', function () {
    [$user] = userWithTwoFactor();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])->delete('/account/two-factor');

    expect($user->fresh())->hasTwoFactorEnabled()->toBeFalse()->two_factor_secret->toBeNull();
});

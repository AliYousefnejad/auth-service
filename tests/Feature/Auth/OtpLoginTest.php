<?php

use App\Enums\LoginMethod;
use App\Enums\OtpPurpose;
use App\Models\User;

function requestLoginCode(string $phone): void
{
    test()->post('/login/code', ['phone' => $phone, 'g-recaptcha-response' => 'token'])->assertRedirect('/login/code/verify');
}

beforeEach(function () {
    fakeRecaptcha();
    $this->sms = fakeSms();
});

it('logs in with a code sent to a verified phone', function (string $phone) {
    $user = User::factory()->withVerifiedPhone('+989121234567')->create();

    requestLoginCode($phone);
    expect($this->sms->sent[0])->toMatchArray(['phone' => '+989121234567', 'purpose' => OtpPurpose::Login]);
    $this->post('/login/code/verify', ['code' => $this->sms->lastCode()])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->loginAttempts()->sole()->method)->toBe(LoginMethod::Otp);
})->with(['09121234567', '+989121234567', '۰۹۱۲ ۱۲۳ ۴۵۶۷']);

it('accepts a code typed with persian digits', function () {
    User::factory()->withVerifiedPhone()->create();
    requestLoginCode('09121234567');

    $code = strtr($this->sms->lastCode(), array_combine(range(0, 9), ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹']));

    $this->post('/login/code/verify', ['code' => $code])->assertRedirect('/dashboard');
});

it('gives the same answer but sends nothing for unknown and unverified numbers', function () {
    User::factory()->create(['phone' => '+989121234567']);

    requestLoginCode('09121234567');
    requestLoginCode('09129999999');

    expect($this->sms->sent)->toBe([]);
});

it('does not accept a code that was sent for another purpose', function () {
    User::factory()->withVerifiedPhone()->create();
    $this->post('/forgot-password', ['login' => '09121234567', 'g-recaptcha-response' => 'token']);
    $resetCode = $this->sms->lastCode();

    $this->withSession(['otp_login_phone' => '+989121234567'])
        ->post('/login/code/verify', ['code' => $resetCode])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('refuses a blocked user', function () {
    User::factory()->withVerifiedPhone()->create()->forceFill(['blocked_at' => now()])->save();
    requestLoginCode('09121234567');

    $this->post('/login/code/verify', ['code' => $this->sms->lastCode()])->assertSessionHasErrors(['login' => __('auth.blocked')]);

    $this->assertGuest();
});

it('requires a captcha before sending', function () {
    User::factory()->withVerifiedPhone()->create();

    $this->post('/login/code', ['phone' => '09121234567'])->assertSessionHasErrors('g-recaptcha-response');

    expect($this->sms->sent)->toBe([]);
});

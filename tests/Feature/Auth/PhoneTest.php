<?php

use App\Enums\KycLevel;
use App\Models\User;

beforeEach(function () {
    $this->sms = fakeSms();
    $this->withSession(['auth.password_confirmed_at' => time()]);
});

it('saves a phone number only after the code is confirmed', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/account/phone', ['phone' => '09121234567'])->assertRedirect('/account/phone');
    $this->get('/account/phone')->assertSee('+989121234567');
    $this->post('/account/phone/verify', ['code' => 'abcdef'])->assertSessionHasErrors('code');
    expect($user->fresh()->phone)->toBeNull();

    $this->post('/account/phone/verify', ['code' => $this->sms->lastCode()])->assertRedirect('/dashboard');
    expect($user->fresh())->phone->toBe('+989121234567')->phone_verified_at->not->toBeNull();
});

it('rejects a number that another user has verified', function () {
    User::factory()->withVerifiedPhone()->create();

    $this->actingAs(User::factory()->create())->post('/account/phone', ['phone' => '09121234567'])->assertSessionHasErrors('phone');

    expect($this->sms->sent)->toBe([]);
});

it('gives the number to its real owner when someone else entered it without verifying', function () {
    $other = User::factory()->create(['phone' => '+989121234567']);
    $owner = User::factory()->create();
    $this->actingAs($owner)->post('/account/phone', ['phone' => '09121234567']);

    $this->post('/account/phone/verify', ['code' => $this->sms->lastCode()])->assertRedirect('/dashboard');

    expect($owner->fresh()->phone)->toBe('+989121234567')->and($other->fresh()->phone)->toBeNull();
});

it('does not accept a code that was sent for another user', function () {
    $this->actingAs(User::factory()->create())->post('/account/phone', ['phone' => '09121234567']);
    $attacker = User::factory()->create();

    $this->actingAs($attacker)
        ->withSession(['pending_phone' => '+989121234567'])
        ->post('/account/phone/verify', ['code' => $this->sms->lastCode()])
        ->assertSessionHasErrors('code');

    expect($attacker->fresh()->phone)->toBeNull();
});

it('resets the kyc level when the number changes', function () {
    $user = User::factory()->withVerifiedPhone()->create();
    $user->forceFill(['kyc_level' => KycLevel::Shahkar, 'national_code_verified_at' => now()])->save();
    $this->actingAs($user)->post('/account/phone', ['phone' => '09129999999']);

    $this->post('/account/phone/verify', ['code' => $this->sms->lastCode()]);

    expect($user->fresh())->kyc_level->toBe(KycLevel::Unverified)->national_code_verified_at->toBeNull();
    $this->assertDatabaseHas('kyc_reviews', ['user_id' => $user->id, 'reviewer_id' => null, 'old_level' => 1, 'new_level' => 0]);
});

it('asks for the password before changing the number', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => 0])
        ->post('/account/phone', ['phone' => '09121234567'])
        ->assertRedirect('/confirm-password');
});

<?php

use App\Enums\KycLevel;
use App\Models\User;
use App\Service\Shahkar\FakeShahkarVerifier;
use App\Service\Shahkar\ShahkarException;
use App\Service\Shahkar\ShahkarVerifier;
use Illuminate\Support\Facades\DB;

const NATIONAL_CODE = '0499370899';

it('raises the kyc level when shahkar confirms the national code', function () {
    $user = User::factory()->withVerifiedPhone()->create();
    $this->mock(ShahkarVerifier::class)->shouldReceive('matches')->once()->with('09121234567', NATIONAL_CODE)->andReturnTrue();

    $this->actingAs($user)->post('/account/identity', ['national_code' => '۰۴۹۹۳۷۰۸۹۹'])->assertRedirect('/dashboard');

    expect($user->fresh())->kyc_level->toBe(KycLevel::Shahkar)->national_code->toBe(NATIONAL_CODE);
    $this->assertDatabaseHas('kyc_reviews', ['user_id' => $user->id, 'reviewer_id' => null, 'new_level' => 1]);
});

it('stores the national code encrypted and never sends it to frontends', function () {
    $user = User::factory()->withVerifiedPhone()->create();
    $this->actingAs($user)->post('/account/identity', ['national_code' => NATIONAL_CODE]);

    expect(json_encode(DB::table('users')->find($user->id)))->not->toContain(NATIONAL_CODE)
        ->and($user->fresh()->toJson())->not->toContain('national_code"');
    $this->getJson('/session')->assertJsonPath('user.kyc_level', 1)->assertDontSee(NATIONAL_CODE);
});

it('keeps a higher level that an admin has set', function () {
    $user = User::factory()->withVerifiedPhone()->create();
    $user->forceFill(['kyc_level' => KycLevel::Full])->save();

    $this->actingAs($user)->post('/account/identity', ['national_code' => NATIONAL_CODE])->assertRedirect('/dashboard');

    expect($user->fresh()->kyc_level)->toBe(KycLevel::Full);
});

it('stores nothing when shahkar finds no match', function () {
    config(['services.shahkar.fake_answer' => false]);
    $user = User::factory()->withVerifiedPhone()->create();

    $this->actingAs($user)->post('/account/identity', ['national_code' => NATIONAL_CODE])->assertSessionHasErrors('national_code');

    expect($user->fresh())->kyc_level->toBe(KycLevel::Unverified)->national_code->toBeNull();
});

it('rejects an invalid national code without asking shahkar', function (string $code) {
    $this->mock(ShahkarVerifier::class)->shouldNotReceive('matches');

    $this->actingAs(User::factory()->withVerifiedPhone()->create())
        ->post('/account/identity', ['national_code' => $code])
        ->assertSessionHasErrors('national_code');
})->with(['wrong control digit' => '0499370898', 'repeated digit' => '1111111111', 'too short' => '049937089']);

it('needs a verified iranian phone first', function (array $phone) {
    $this->mock(ShahkarVerifier::class)->shouldNotReceive('matches');

    $this->actingAs(User::factory()->create($phone))
        ->post('/account/identity', ['national_code' => NATIONAL_CODE])
        ->assertSessionHasErrors('national_code');
})->with([
    'no phone' => [[]],
    'unverified' => [['phone' => '+989121234567']],
    'foreign' => [['phone' => '+491701234567', 'phone_verified_at' => '2026-01-01']],
]);

it('allows one account per national code and one national code per account', function () {
    $this->actingAs(User::factory()->withVerifiedPhone()->create())->post('/account/identity', ['national_code' => NATIONAL_CODE])->assertRedirect('/dashboard');
    $this->post('/account/identity', ['national_code' => '0084575948'])->assertSessionHasErrors('national_code');

    $this->actingAs(User::factory()->withVerifiedPhone('+989129999999')->create())
        ->post('/account/identity', ['national_code' => NATIONAL_CODE])
        ->assertSessionHasErrors('national_code');
});

it('allows three checks a day but does not count outages', function () {
    $verifier = $this->mock(ShahkarVerifier::class);
    $verifier->shouldReceive('matches')->twice()->andThrow(new ShahkarException('down'));
    $verifier->shouldReceive('matches')->times(3)->andReturnFalse();
    $this->actingAs(User::factory()->withVerifiedPhone()->create());

    foreach (range(1, 6) as $attempt) {
        $this->post('/account/identity', ['national_code' => NATIONAL_CODE])->assertSessionHasErrors('national_code');
    }
});

it('refuses the fake verifier in production', function () {
    $this->app['env'] = 'production';

    (new FakeShahkarVerifier(true))->matches('09121234567', NATIONAL_CODE);
})->throws(ShahkarException::class);

<?php

use App\Enums\KycLevel;
use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Laravel\Passport\Passport;

it('tells guests that they are not logged in', function () {
    $this->getJson('/session')->assertOk()->assertExactJson(['authenticated' => false, 'user' => null]);
});

it('returns the current user with status, kyc level and permissions', function () {
    $user = User::factory()
        ->hasAttached(Role::factory()->withPermissions(Permission::ViewUsers))
        ->withVerifiedPhone('+491701234567')
        ->create(['name' => 'Sam', 'email' => 'sam@example.com']);
    $user->forceFill(['kyc_level' => KycLevel::Identity])->save();

    $this->actingAs($user)->getJson('/session')->assertOk()->assertExactJson([
        'authenticated' => true,
        'user' => [
            'id' => (string) $user->id,
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'email_verified' => true,
            'phone' => '+491701234567',
            'phone_verified' => true,
            'two_factor_enabled' => false,
            'status' => 'active',
            'kyc_level' => 2,
            'permissions' => ['users.view'],
        ],
    ]);
});

it('returns 403 with the blocked status once, then a guest answer', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->getJson('/session')->assertOk();
    $user->forceFill(['blocked_at' => now()])->save();

    $this->getJson('/session')->assertForbidden()->assertJsonPath('status', 'blocked');
    $this->getJson('/session')->assertOk()->assertJsonPath('authenticated', false);
});

it('shares the kyc level with other applications only with its scope', function () {
    Passport::actingAs(User::factory()->create(), ['kyc']);
    $this->getJson('/api/v1/user')->assertJsonPath('data.kyc_level', 0)->assertJsonPath('data.status', 'active');

    Passport::actingAs(User::factory()->create(), ['email']);
    $this->getJson('/api/v1/user')->assertJsonMissingPath('data.kyc_level');
});

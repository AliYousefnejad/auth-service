<?php

use App\Enums\KycLevel;
use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;

beforeEach(function () {
    $role = Role::factory()->withPermissions(Permission::ViewUsers, Permission::UpdateKyc)->create();
    $this->reviewer = User::factory()->hasAttached($role)->create(['name' => 'Ada']);
    $this->user = User::factory()->create();
});

it('changes the level and records who did it and why', function () {
    $this->actingAs($this->reviewer)
        ->put("/admin/users/{$this->user->id}/kyc", ['kyc_level' => 2, 'note' => 'Passport checked'])
        ->assertRedirect("/admin/users/{$this->user->id}");

    expect($this->user->fresh()->kyc_level)->toBe(KycLevel::Identity);
    $this->assertDatabaseHas('kyc_reviews', [
        'user_id' => $this->user->id, 'reviewer_id' => $this->reviewer->id, 'old_level' => 0, 'new_level' => 2, 'note' => 'Passport checked',
    ]);
    $this->get("/admin/users/{$this->user->id}")->assertSee('0 to 2 by Ada');
});

it('rejects an unknown level or a missing reason', function (array $data, string $field) {
    $this->actingAs($this->reviewer)->put("/admin/users/{$this->user->id}/kyc", $data)->assertSessionHasErrors($field);
})->with([
    'unknown level' => [['kyc_level' => 9, 'note' => 'x'], 'kyc_level'],
    'missing reason' => [['kyc_level' => 1], 'note'],
]);

it('returns 403 without permission or for your own level', function () {
    $data = ['kyc_level' => 3, 'note' => 'x'];

    $this->actingAs($this->user)->put("/admin/users/{$this->reviewer->id}/kyc", $data)->assertForbidden();
    $this->actingAs($this->reviewer)->put("/admin/users/{$this->reviewer->id}/kyc", $data)->assertForbidden();
});

it('ignores a kyc level sent with the registration form', function () {
    fakeRecaptcha();

    $this->post('/register', [
        'name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password',
        'g-recaptcha-response' => 'token', 'kyc_level' => 3,
    ])->assertRedirect('/dashboard');

    expect(User::firstWhere('email', 'eve@example.com')->kyc_level)->toBe(KycLevel::Unverified);
});

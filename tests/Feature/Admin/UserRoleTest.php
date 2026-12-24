<?php

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->adminRole = Role::firstWhere('name', 'admin');
    $this->supportRole = Role::firstWhere('name', 'support');
    $this->admin = User::factory()->hasAttached($this->adminRole)->create();
    $this->user = User::factory()->create();
    $this->withSession(['auth.password_confirmed_at' => time()]);
});

it('adds and removes roles', function () {
    $this->actingAs($this->admin);

    $this->put("/admin/users/{$this->user->id}/roles", ['role_ids' => [$this->supportRole->id]])
        ->assertRedirect("/admin/users/{$this->user->id}");
    expect($this->user->fresh()->hasPermission(Permission::ViewUsers))->toBeTrue();

    $this->put("/admin/users/{$this->user->id}/roles");
    expect($this->user->fresh()->hasPermission(Permission::ViewUsers))->toBeFalse();
});

it('returns 403 for users without the assign permission', function () {
    $supporter = User::factory()->hasAttached($this->supportRole)->create();

    $this->actingAs($supporter)
        ->put("/admin/users/{$this->user->id}/roles", ['role_ids' => [$this->supportRole->id]])
        ->assertForbidden();

    expect($this->user->roles()->count())->toBe(0);
});

it('returns 403 when an admin changes their own roles', function () {
    $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}/roles")->assertForbidden();

    expect($this->admin->roles()->count())->toBe(1);
});

it('returns 403 when giving or taking a role with more access than the actor', function () {
    $managerRole = Role::factory()->withPermissions(Permission::AssignRoles)->create();
    $manager = User::factory()->hasAttached($managerRole)->create();
    $this->actingAs($manager);

    $this->put("/admin/users/{$this->user->id}/roles", ['role_ids' => [$managerRole->id, $this->adminRole->id]])->assertForbidden();
    $this->put("/admin/users/{$this->admin->id}/roles")->assertForbidden();

    expect($this->user->roles()->count())->toBe(0)
        ->and($this->admin->roles()->count())->toBe(1);
});

it('rejects an unknown role', function () {
    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->user->id}/roles", ['role_ids' => [999]])
        ->assertSessionHasErrors('role_ids.0');
});

it('asks for the password before changing roles', function () {
    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => 0])
        ->put("/admin/users/{$this->user->id}/roles")
        ->assertRedirect('/confirm-password');
});

it('makes the first admin from the command line', function () {
    $this->artisan('user:assign-role', ['email' => strtoupper($this->user->email), 'role' => 'admin'])->assertSuccessful();
    $this->artisan('user:assign-role', ['email' => 'nobody@example.com', 'role' => 'admin'])->assertFailed();

    expect($this->user->fresh()->hasPermission(Permission::AssignRoles))->toBeTrue();
});

it('keeps custom support permissions when the seeder runs again', function () {
    $this->supportRole->update(['permissions' => []]);

    $this->seed(RoleSeeder::class);

    expect($this->supportRole->fresh()->permissions)->toBe([]);
});

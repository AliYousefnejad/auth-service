<?php

use App\Enums\Permission;
use App\Models\LoginAttempt;
use App\Models\Role;
use App\Models\User;

function userWith(Permission ...$permissions): User
{
    return User::factory()->hasAttached(Role::factory()->withPermissions(...$permissions))->create();
}

it('sends guests to the login page', function () {
    $this->get('/admin/users')->assertRedirect('/login');
});

it('returns 403 for users without the view permission', function () {
    $user = User::factory()->create();
    $this->actingAs(userWith(Permission::AssignRoles));

    $this->get('/admin/users')->assertForbidden();
    $this->get("/admin/users/{$user->id}")->assertForbidden();
});

it('lists users and finds one by email in any case', function () {
    User::factory()->create(['email' => 'sam@example.com']);
    User::factory()->create(['email' => 'other@example.com']);
    $this->actingAs(userWith(Permission::ViewUsers));

    $this->get('/admin/users')->assertOk()->assertSee('sam@example.com')->assertSee('other@example.com');
    $this->get('/admin/users?email=SAM@example.com')->assertSee('sam@example.com')->assertDontSee('other@example.com');
});

it('shows login attempts only with their own permission', function () {
    $user = User::factory()->create();
    LoginAttempt::factory()->for($user)->create(['ip_address' => '203.0.113.7']);

    $this->actingAs(userWith(Permission::ViewUsers))->get("/admin/users/{$user->id}")->assertDontSee('203.0.113.7');
    $this->actingAs(userWith(Permission::ViewUsers, Permission::ViewLoginAttempts))->get("/admin/users/{$user->id}")->assertSee('203.0.113.7');
});

it('shows the admin link only to users who can open it', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee(route('admin.users.index'));
    $this->actingAs(userWith(Permission::ViewUsers))->get('/dashboard')->assertSee(route('admin.users.index'));
});

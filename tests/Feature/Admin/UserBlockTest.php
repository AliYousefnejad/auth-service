<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Laravel\Passkeys\Passkeys;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->hasAttached(Role::firstWhere('name', 'admin'))->create();
    $this->user = User::factory()->create(['email' => 'sam@example.com']);
});

it('blocks and unblocks a user', function () {
    fakeRecaptcha();
    $login = ['login' => 'sam@example.com', 'password' => 'password', 'g-recaptcha-response' => 'token'];

    $this->actingAs($this->admin)->post("/admin/users/{$this->user->id}/block")->assertRedirect();
    $this->post('/logout');
    $this->post('/login', $login)->assertSessionHasErrors(['login' => __('auth.blocked')]);
    $this->assertGuest();

    $this->actingAs($this->admin)->delete("/admin/users/{$this->user->id}/block")->assertRedirect();
    $this->post('/logout');
    $this->post('/login', $login)->assertRedirect('/dashboard');
});

it('does not reveal a blocked account to someone with a wrong password', function () {
    fakeRecaptcha();
    $this->user->forceFill(['blocked_at' => now()])->save();

    $this->post('/login', ['login' => 'sam@example.com', 'password' => 'wrong', 'g-recaptcha-response' => 'token'])
        ->assertSessionHasErrors(['login' => __('auth.failed')]);
});

it('ends an open session of a blocked user', function () {
    $this->actingAs($this->user)->get('/dashboard')->assertOk();
    $this->user->forceFill(['blocked_at' => now()])->save();

    $this->get('/dashboard')->assertRedirect('/login');

    $this->assertGuest();
});

it('refuses passkey login for a blocked user', function () {
    $passkey = $this->user->passkeys()->create(['name' => 'Phone', 'credential_id' => 'id', 'credential' => []]);
    expect(Passkeys::allowsLogin(request(), $passkey))->toBeTrue();

    $this->user->forceFill(['blocked_at' => now()])->save();

    expect(Passkeys::allowsLogin(request(), $passkey->fresh()))->toBeFalse();
});

it('returns 403 when blocking without permission, yourself or someone with more access', function () {
    $supporter = User::factory()->hasAttached(Role::firstWhere('name', 'support'))->create();
    $blocker = User::factory()->hasAttached(Role::factory()->create(['permissions' => ['users.block']]))->create();

    $this->actingAs($supporter)->post("/admin/users/{$this->user->id}/block")->assertForbidden();
    $this->actingAs($blocker)->post("/admin/users/{$this->admin->id}/block")->assertForbidden();
    $this->actingAs($this->admin)->post("/admin/users/{$this->admin->id}/block")->assertForbidden();

    expect(User::whereNotNull('blocked_at')->exists())->toBeFalse();
});

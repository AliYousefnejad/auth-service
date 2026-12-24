<?php

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\TwoFactorReset;
use App\Service\Auth\TwoFactorService;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->hasAttached(Role::firstWhere('name', 'admin'))->create();
    $this->user = User::factory()->create();
    $this->withSession(['auth.password_confirmed_at' => time()]);

    foreach ([$this->admin, $this->user] as $user) {
        app(TwoFactorService::class)->start($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    }
});

it('turns off two-factor login and tells the user', function () {
    $this->actingAs($this->admin)
        ->delete("/admin/users/{$this->user->id}/two-factor")
        ->assertRedirect("/admin/users/{$this->user->id}");

    expect($this->user->fresh())->hasTwoFactorEnabled()->toBeFalse()->two_factor_secret->toBeNull();
    Notification::assertSentToTimes($this->user, TwoFactorReset::class, 1);
});

it('returns 403 without permission, for yourself or for someone with more access', function () {
    $supporter = User::factory()->hasAttached(Role::firstWhere('name', 'support'))->create();
    $resetter = User::factory()->hasAttached(Role::factory()->withPermissions(Permission::ResetTwoFactor))->create();

    $this->actingAs($supporter)->delete("/admin/users/{$this->user->id}/two-factor")->assertForbidden();
    $this->actingAs($resetter)->delete("/admin/users/{$this->admin->id}/two-factor")->assertForbidden();
    $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}/two-factor")->assertForbidden();

    expect(User::whereNotNull('two_factor_confirmed_at')->count())->toBe(2);
    Notification::assertNothingSent();
});

it('asks for the password first', function () {
    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => 0])
        ->delete("/admin/users/{$this->user->id}/two-factor")
        ->assertRedirect('/confirm-password');

    expect($this->user->fresh()->hasTwoFactorEnabled())->toBeTrue();
});

it('offers the reset only while two-factor login is on', function () {
    $this->actingAs($this->admin)->get("/admin/users/{$this->user->id}")->assertSee('Turn off two-factor login');

    app(TwoFactorService::class)->disable($this->user);

    $this->get("/admin/users/{$this->user->id}")->assertDontSee('Turn off two-factor login');
});

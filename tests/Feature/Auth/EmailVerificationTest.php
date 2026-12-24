<?php

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\EmailVerificationLink;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function verificationUrl(User $user, ?string $email = null): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($email ?? $user->email)]);
}

it('sends a link after registration', function () {
    Notification::fake();
    fakeRecaptcha();

    $this->post('/register', [
        'name' => 'Sam', 'email' => 'sam@example.com', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password', 'g-recaptcha-response' => 'token',
    ]);

    Notification::assertSentTo(User::sole(), EmailVerificationLink::class);
    $this->get('/dashboard')->assertSee('not verified yet');
});

it('verifies the email with a valid link', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(verificationUrl($user))->assertRedirect('/dashboard');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('returns 403 for a changed link, another email or another user', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $this->get(verificationUrl($user).'x')->assertForbidden();
    $this->get(verificationUrl($user, 'other@example.com'))->assertForbidden();
    $this->get(verificationUrl(User::factory()->unverified()->create()))->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('keeps users with an unverified email out of the admin pages', function () {
    $user = User::factory()->unverified()->hasAttached(Role::factory()->withPermissions(Permission::ViewUsers))->create();

    $this->actingAs($user)->get('/admin/users')->assertRedirect('/email/verify');
});

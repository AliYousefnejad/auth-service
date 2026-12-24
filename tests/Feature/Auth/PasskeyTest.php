<?php

use App\Models\User;
use Laravel\Passkeys\Passkey;

function passkeyFor(User $user): Passkey
{
    return $user->passkeys()->create(['name' => 'My phone', 'credential_id' => 'credential-'.$user->id, 'credential' => []]);
}

it('asks for the password before showing passkeys', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/account/passkeys')->assertRedirect('/confirm-password');
    $this->post('/confirm-password', ['password' => 'wrong'])->assertSessionHasErrors('password');
    $this->post('/confirm-password', ['password' => 'password'])->assertRedirect('/account/passkeys');
    $this->get('/account/passkeys')->assertOk();
});

it('returns 423 for registration options until the password is confirmed', function () {
    $this->actingAs(User::factory()->create())->getJson('/user/passkeys/options')->assertStatus(423);
});

it('requires a fingerprint, face or pin check from the device', function () {
    $this->getJson('/passkeys/login/options')->assertOk()->assertJsonPath('options.userVerification', 'required');

    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson('/user/passkeys/options')
        ->assertOk()
        ->assertJsonPath('options.authenticatorSelection.userVerification', 'required');
});

it('rejects a forged passkey login', function () {
    $this->getJson('/passkeys/login/options');

    $this->postJson('/passkeys/login', ['credential' => [
        'id' => 'Zm9yZ2Vk', 'rawId' => 'Zm9yZ2Vk', 'type' => 'public-key', 'response' => ['clientDataJSON' => 'e30'],
    ]])->assertUnprocessable();

    $this->assertGuest();
});

it('removes only the passkeys of the current user', function () {
    [$user, $otherUser] = User::factory()->count(2)->create();
    $ownPasskey = passkeyFor($user);
    $otherPasskey = passkeyFor($otherUser);
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->delete("/user/passkeys/{$otherPasskey->id}")->assertForbidden();
    $this->delete("/user/passkeys/{$ownPasskey->id}")->assertRedirect();

    $this->assertModelExists($otherPasskey);
    $this->assertModelMissing($ownPasskey);
});

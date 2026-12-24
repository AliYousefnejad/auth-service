<?php

use App\Enums\LoginMethod;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function registrationData(array $overrides = []): array
{
    return [
        'name' => 'Sam',
        'email' => 'Sam@Example.com',
        'phone' => '0049 170 1234567',
        'password' => 'a-long-password',
        'password_confirmation' => 'a-long-password',
        'g-recaptcha-response' => 'token',
        ...$overrides,
    ];
}

it('creates an account, logs the user in and records the ip address', function () {
    fakeRecaptcha();

    $this->post('/register', registrationData())->assertRedirect('/dashboard');

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->email)->toBe('sam@example.com')
        ->and($user->phone)->toBe('+491701234567')
        ->and(Hash::check('a-long-password', $user->password))->toBeTrue();
    $this->assertDatabaseHas('login_attempts', [
        'user_id' => $user->id,
        'method' => LoginMethod::Registration,
        'ip_address' => '127.0.0.1',
    ]);
});

it('creates several accounts without a phone number', function () {
    fakeRecaptcha();
    User::factory()->create(['phone' => null]);

    $this->post('/register', registrationData(['phone' => '']))->assertRedirect('/dashboard');

    expect(User::whereNull('phone')->count())->toBe(2);
});

it('rejects invalid details', function (array $overrides, string $field) {
    fakeRecaptcha();
    User::factory()->create(['email' => 'taken@example.com', 'phone' => '+491700000000']);

    $this->post('/register', registrationData($overrides))->assertSessionHasErrors($field);

    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
})->with([
    'taken email in another case' => [['email' => 'TAKEN@example.com'], 'email'],
    'taken phone in another format' => [['phone' => '0049 170 0000000'], 'phone'],
    'phone without a country code' => [['phone' => '01701234567'], 'phone'],
    'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'different confirmation' => [['password_confirmation' => 'something-else'], 'password'],
    'missing captcha' => [['g-recaptcha-response' => ''], 'g-recaptcha-response'],
]);

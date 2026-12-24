<?php

use App\Models\LoginAttempt;
use App\Models\User;

it('shows only the login history of the current user', function () {
    $user = User::factory()->create();
    LoginAttempt::factory()->for($user)->create(['ip_address' => '203.0.113.7']);
    LoginAttempt::factory()->create(['ip_address' => '198.51.100.4']);

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee('203.0.113.7')
        ->assertDontSee('198.51.100.4');
});

it('deletes login attempts older than ninety days', function () {
    $recentAttempt = LoginAttempt::factory()->create(['created_at' => now()->subDays(89)]);
    $oldAttempt = LoginAttempt::factory()->create(['created_at' => now()->subDays(91)]);

    $this->artisan('model:prune', ['--model' => [LoginAttempt::class]])->assertSuccessful();

    $this->assertModelExists($recentAttempt);
    $this->assertModelMissing($oldAttempt);
});

<?php

use App\Models\User;

test('clients are redirected to the client dashboard', function () {
    $user = User::factory()->create(['role' => 'client']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect(route('client.dashboard'));

    $this->get(route('client.dashboard'))
        ->assertOk();
});

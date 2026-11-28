<?php

use App\Models\User;

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

it('shows a logout form to authenticated visitors on the welcome page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk()
        ->assertSee('Log out')
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('name="_token"', false);
});

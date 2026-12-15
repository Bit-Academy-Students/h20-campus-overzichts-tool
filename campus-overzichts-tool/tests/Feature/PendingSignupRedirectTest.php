<?php

use App\Models\User;

test('pending users are redirected to the review page after login', function () {
    $user = User::factory()->create([
        'email' => 'pending@example.com',
        'password' => 'secret123',
        'role' => 'pending',
    ]);

    $response = $this->postJson('/login', [
        'email' => 'pending@example.com',
        'password' => 'secret123',
    ]);

    $response->assertOk()
        ->assertJson(['redirect' => route('signupredirect')]);
    $this->assertAuthenticatedAs($user);
});

test('pending users can view the review page', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $this->actingAs($user)
        ->get(route('signupredirect'))
        ->assertOk()
        ->assertSee('Je account wordt gereviewd. Neem contact op met een administrator om je account goedgekeurd te krijgen.')
        ->assertSee('Terug naar inloggen')
        ->assertSee(route('loginpage'));
});

test('approved roles cannot view the pending review page', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('signupredirect'))
        ->assertForbidden();
})->with(['municipality', 'admin']);

<?php

use App\Models\User;

test('municipality can access client, contractor, and contact person APIs', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    foreach (['clients', 'contractors', 'contact-persons'] as $resource) {
        $this->actingAs($user)
            ->getJson("/api/{$resource}")
            ->assertOk();
    }
});

test('client and contractor tag association APIs are registered', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $this->actingAs($user)
        ->postJson('/api/client-tags', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['client_id', 'tag_id']);

    $this->actingAs($user)
        ->postJson('/api/contractor-tags', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['contractor_id', 'tag_id']);
});

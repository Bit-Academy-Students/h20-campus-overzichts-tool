<?php

// User favorite controller tests
// volgorde:
// - toegang
// - index
// - store (+ niet dubbel, validatie)
// - destroy

use App\Models\Assignment;
use App\Models\User;

// toegang tests

test('not logged in user cannot view favorites', function () {
    $user = User::factory()->create();

    $response = $this->getJson("/api/users/{$user->id}/favorites");

    $response->assertUnauthorized();
});

test('pending user cannot view favorites', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->getJson("/api/users/{$user->id}/favorites");

    $response->assertForbidden();
});

test('pending user cannot add a favorite', function () {
    $user = User::factory()->create(['role' => 'pending']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->postJson("/api/users/{$user->id}/favorites", [
        'assignment_id' => $assignment->id,
    ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('assignment_favorites', 0);
});

test('admin can view favorites', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->getJson("/api/users/{$admin->id}/favorites");

    $response->assertOk();
});

test('user cannot view favorites of another user', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $otherUser = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->getJson("/api/users/{$otherUser->id}/favorites");

    $response->assertForbidden();
});

test('admin cannot view favorites of another user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $otherUser = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($admin)->getJson("/api/users/{$otherUser->id}/favorites");

    $response->assertForbidden();
});

test('user cannot add a favorite for another user', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $otherUser = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->postJson("/api/users/{$otherUser->id}/favorites", [
        'assignment_id' => $assignment->id,
    ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('assignment_favorites', 0);
});

test('user cannot remove a favorite of another user', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $otherUser = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();
    $otherUser->favorites()->attach($assignment);

    $response = $this->actingAs($user)->deleteJson("/api/users/{$otherUser->id}/favorites/{$assignment->id}");

    $response->assertForbidden();
    $this->assertDatabaseCount('assignment_favorites', 1);
});

// index tests

test('municipality can view a list of their favorites', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignments = Assignment::factory()->count(3)->create();
    $user->favorites()->attach($assignments);

    $response = $this->actingAs($user)->getJson("/api/users/{$user->id}/favorites");

    $response->assertOk();
    $response->assertJsonCount(3);
});

test('favorites of other users are not shown', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $otherUser = User::factory()->create(['role' => 'municipality']);
    $otherUser->favorites()->attach(Assignment::factory()->create());

    $response = $this->actingAs($user)->getJson("/api/users/{$user->id}/favorites");

    $response->assertOk();
    $response->assertJsonCount(0);
});

test('favorites are sorted by title', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $user->favorites()->attach([
        Assignment::factory()->create(['title' => 'Waterberging'])->id,
        Assignment::factory()->create(['title' => 'Bouwproject'])->id,
        Assignment::factory()->create(['title' => 'Groenstrook'])->id,
    ]);

    $response = $this->actingAs($user)->getJson("/api/users/{$user->id}/favorites");

    expect($response->json('*.title'))->toBe(['Bouwproject', 'Groenstrook', 'Waterberging']);
});

// store tests

test('municipality can add a favorite', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->postJson("/api/users/{$user->id}/favorites", [
        'assignment_id' => $assignment->id,
    ]);

    $response->assertCreated();
    $response->assertJsonCount(1);
    $response->assertJsonPath('0.id', $assignment->id);
    $this->assertDatabaseHas('assignment_favorites', [
        'user_id' => $user->id,
        'assignment_id' => $assignment->id,
    ]);
});

test('adding the same favorite twice does not create a duplicate', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();
    $user->favorites()->attach($assignment);

    $response = $this->actingAs($user)->postJson("/api/users/{$user->id}/favorites", [
        'assignment_id' => $assignment->id,
    ]);

    $response->assertOk();
    $response->assertJsonCount(1);
    $this->assertDatabaseCount('assignment_favorites', 1);
});

test('favorite cannot be added without an assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson("/api/users/{$user->id}/favorites", []);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('assignment_id');
});

test('favorite cannot be added for a non-existing assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson("/api/users/{$user->id}/favorites", [
        'assignment_id' => 999,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('assignment_id');
    $this->assertDatabaseCount('assignment_favorites', 0);
});

// destroy tests

test('municipality can remove a favorite', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();
    $user->favorites()->attach($assignment);

    $response = $this->actingAs($user)->deleteJson("/api/users/{$user->id}/favorites/{$assignment->id}");

    $response->assertNoContent();
    $this->assertDatabaseMissing('assignment_favorites', [
        'user_id' => $user->id,
        'assignment_id' => $assignment->id,
    ]);
    $this->assertModelExists($assignment);
});

test('removing an assignment that is not a favorite returns 404', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/users/{$user->id}/favorites/{$assignment->id}");

    $response->assertNotFound();
});

test('removing a non-existing assignment returns 404', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->deleteJson("/api/users/{$user->id}/favorites/999");

    $response->assertNotFound();
});

test('pending user cannot remove a favorite', function () {
    $user = User::factory()->create(['role' => 'pending']);
    $assignment = Assignment::factory()->create();
    $user->favorites()->attach($assignment);

    $response = $this->actingAs($user)->deleteJson("/api/users/{$user->id}/favorites/{$assignment->id}");

    $response->assertForbidden();
    $this->assertDatabaseCount('assignment_favorites', 1);
});

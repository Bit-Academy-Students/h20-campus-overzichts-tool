<?php

use App\Models\Assignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('favorites can be listed with optional filters', function () {
    $user = User::factory()->create();
    $assignment = Assignment::factory()->create();
    $user->favorites()->attach($assignment);

    $this->actingAs($user)
        ->getJson("/api/assignment-favorites?user_id={$user->id}")
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment([
            'user_id' => $user->id,
            'assignment_id' => $assignment->id,
        ]);
});

test('a favorite can be added idempotently and removed', function () {
    $user = User::factory()->create();
    $assignment = Assignment::factory()->create();
    $favorite = [
        'user_id' => $user->id,
        'assignment_id' => $assignment->id,
    ];

    $this->actingAs($user)
        ->postJson('/api/assignment-favorites', $favorite)
        ->assertCreated()
        ->assertExactJson($favorite);

    $this->postJson('/api/assignment-favorites', $favorite)
        ->assertOk()
        ->assertExactJson($favorite);

    $this->assertDatabaseCount('assignment_favorites', 1);

    $this->deleteJson("/api/assignment-favorites/{$user->id}/{$assignment->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('assignment_favorites', $favorite);
});

test('database seeder creates assignment favorites', function () {
    $this->seed();

    expect(DB::table('assignment_favorites')->count())->toBeGreaterThan(0);
});

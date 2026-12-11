<?php

// Assignment controller tests
// volgorde:
// - toegang
// - index
// - store (+ validatie)
// - show
// - update (+ validatie)
// - destroy

use App\Models\Assignment;
use App\Models\Client;
use App\Models\Tag;
use App\Models\User;

use function Pest\Laravel\assertModelMissing;

// toegang tests

test('not logged in user cannot view assignments', function () {
    $response = $this->getJson('/api/assignments');

    $response->assertUnauthorized();
});

test('pending user cannot view assignments', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->getJson('/api/assignments');

    $response->assertForbidden();
});

test('admin can view assignments', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->getJson('/api/assignments');

    $response->assertOk();
});

// index tests

test('municipality can view a list of assignments', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Assignment::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/assignments');

    $response->assertOk();
    $response->assertJsonCount(3, 'data');
});

test('assignments can be filtered by status', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Assignment::factory()->count(2)->create(['status' => 'new']);
    Assignment::factory()->create(['status' => 'accepted']);

    $response = $this->actingAs($user)->getJson('/api/assignments?status=accepted');

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.status', 'accepted');
});

test('assignments can be searched by title', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Assignment::factory()->create(['title' => 'Website bouwen']);
    Assignment::factory()->create(['title' => 'Logo ontwerpen']);

    $response = $this->actingAs($user)->getJson('/api/assignments?search=Website');

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.title', 'Website bouwen');
});

test('index rejects an invalid status filter', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->getJson('/api/assignments?status=banaan');

    $response->assertJsonValidationErrors('status');
});

// store tests

test('municipality can create an assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/assignments', [
        'title' => 'Nieuwe opdracht',
        'priority' => 'high',
    ]);

    $response->assertCreated();
    $response->assertJsonPath('title', 'Nieuwe opdracht');
    $this->assertDatabaseHas('assignments', ['title' => 'Nieuwe opdracht', 'priority' => 'high']);
});

test('assignment can be created with a client and tags', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $client = Client::factory()->create();
    $tags = Tag::factory()->count(2)->create();

    $response = $this->actingAs($user)->postJson('/api/assignments', [
        'title' => 'Opdracht met tags',
        'client_id' => $client->id,
        'tags' => $tags->pluck('id')->all(),
    ]);

    $response->assertCreated();
    $response->assertJsonPath('client.id', $client->id);
    $response->assertJsonCount(2, 'tags');
});

test('assignment cannot be created without a title', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/assignments', [
        'description' => 'Geen titel',
    ]);

    $response->assertJsonValidationErrors('title');
    $this->assertDatabaseCount('assignments', 0);
});

test('assignment cannot be created with an invalid status', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/assignments', [
        'title' => 'Opdracht',
        'status' => 'banaan',
    ]);

    $response->assertJsonValidationErrors('status');
});

test('assignment cannot be created with an invalid priority', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/assignments', [
        'title' => 'Opdracht',
        'priority' => 'super-hoog',
    ]);

    $response->assertJsonValidationErrors('priority');
});

test('assignment cannot be created with a duplicate source_url', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Assignment::factory()->create(['source_url' => 'https://example.com/opdracht']);

    $response = $this->actingAs($user)->postJson('/api/assignments', [
        'title' => 'Opdracht',
        'source_url' => 'https://example.com/opdracht',
    ]);

    $response->assertJsonValidationErrors('source_url');
});

test('assignment cannot be created with a non-existing client', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/assignments', [
        'title' => 'Opdracht',
        'client_id' => 999,
    ]);

    $response->assertJsonValidationErrors('client_id');
});

test('pending user cannot create an assignment', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->postJson('/api/assignments', [
        'title' => 'Opdracht',
    ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('assignments', 0);
});

// show tests

test('municipality can view an assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/assignments/{$assignment->id}");

    $response->assertOk();
    $response->assertJson([
        'id' => $assignment->id,
        'title' => $assignment->title,
        'status' => $assignment->status,
        'priority' => $assignment->priority,
    ]);
});

test('viewing a non-existing assignment returns 404', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->getJson('/api/assignments/999');

    $response->assertNotFound();
});

// update tests

test('municipality can update an assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create(['title' => 'Oude titel']);

    $response = $this->actingAs($user)->patchJson("/api/assignments/{$assignment->id}", [
        'title' => 'Nieuwe titel',
        'status' => 'accepted',
    ]);

    $response->assertOk();
    $response->assertJsonPath('title', 'Nieuwe titel');
    expect($assignment->refresh())
        ->title->toBe('Nieuwe titel')
        ->status->toBe('accepted');
});

test('updating tags replaces the old tags', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();
    $oldTag = Tag::factory()->create();
    $newTag = Tag::factory()->create();
    $assignment->tags()->attach($oldTag);

    $response = $this->actingAs($user)->patchJson("/api/assignments/{$assignment->id}", [
        'tags' => [$newTag->id],
    ]);

    $response->assertOk();
    expect($assignment->refresh()->tags->pluck('id')->all())->toBe([$newTag->id]);
});

test('assignment can keep its own source_url when updating', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create(['source_url' => 'https://example.com/opdracht']);

    $response = $this->actingAs($user)->patchJson("/api/assignments/{$assignment->id}", [
        'source_url' => 'https://example.com/opdracht',
    ]);

    $response->assertOk();
});

test('assignment cannot be updated with an invalid status', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create(['status' => 'new']);

    $response = $this->actingAs($user)->patchJson("/api/assignments/{$assignment->id}", [
        'status' => 'banaan',
    ]);

    $response->assertJsonValidationErrors('status');
    expect($assignment->refresh()->status)->toBe('new');
});

test('assignment cannot be updated with a title that is too long', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->patchJson("/api/assignments/{$assignment->id}", [
        'title' => str_repeat('a', 201),
    ]);

    $response->assertJsonValidationErrors('title');
});

// destroy tests

test('municipality can delete an assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/assignments/{$assignment->id}");

    $response->assertNoContent();
    assertModelMissing($assignment);
});

test('pending user cannot delete an assignment', function () {
    $user = User::factory()->create(['role' => 'pending']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/assignments/{$assignment->id}");

    $response->assertForbidden();
    $this->assertModelExists($assignment);
});

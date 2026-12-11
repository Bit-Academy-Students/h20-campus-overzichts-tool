<?php

// Tag controller tests
// volgorde:
// - toegang
// - index
// - store (+ validatie)
// - show
// - update (+ validatie)
// - destroy

use App\Models\Assignment;
use App\Models\Client;
use App\Models\Contractor;
use App\Models\Tag;
use App\Models\User;

use function Pest\Laravel\assertModelMissing;

// toegang tests

test('not logged in user cannot view tags', function () {
    $response = $this->getJson('/api/tags');

    $response->assertUnauthorized();
});

test('pending user cannot view tags', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->getJson('/api/tags');

    $response->assertForbidden();
});

test('admin can view tags', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->getJson('/api/tags');

    $response->assertOk();
});

// index tests

test('municipality can view a list of tags', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Tag::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/tags');

    $response->assertOk();
    $response->assertJsonCount(3);
});

test('tags are sorted by name', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Tag::factory()->create(['name' => 'water']);
    Tag::factory()->create(['name' => 'bouw']);
    Tag::factory()->create(['name' => 'groen']);

    $response = $this->actingAs($user)->getJson('/api/tags');

    expect($response->json('*.name'))->toBe(['bouw', 'groen', 'water']);
});

// store tests

test('municipality can create a tag', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/tags', ['name' => 'duurzaam']);

    $response->assertCreated();
    $response->assertJsonPath('name', 'duurzaam');
    $this->assertDatabaseHas('tags', ['name' => 'duurzaam']);
});

test('tag cannot be created without a name', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/tags', []);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('name');
});

test('tag cannot be created with a name that is too long', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/tags', ['name' => str_repeat('a', 51)]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('name');
});

test('tag cannot be created with a duplicate name', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Tag::factory()->create(['name' => 'duurzaam']);

    $response = $this->actingAs($user)->postJson('/api/tags', ['name' => 'duurzaam']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('name');
    $this->assertDatabaseCount('tags', 1);
});

test('pending user cannot create a tag', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->postJson('/api/tags', ['name' => 'duurzaam']);

    $response->assertForbidden();
    $this->assertDatabaseCount('tags', 0);
});

// show tests

test('municipality can view a tag', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $tag = Tag::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/tags/{$tag->id}");

    $response->assertOk();
    $response->assertJsonPath('id', $tag->id);
    $response->assertJsonPath('name', $tag->name);
});

test('viewing a non-existing tag returns 404', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->getJson('/api/tags/999');

    $response->assertNotFound();
});

// update tests

test('municipality can update a tag', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $tag = Tag::factory()->create(['name' => 'oud']);

    $response = $this->actingAs($user)->patchJson("/api/tags/{$tag->id}", ['name' => 'nieuw']);

    $response->assertOk();
    $response->assertJsonPath('name', 'nieuw');
    $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'nieuw']);
});

test('tag can keep its own name when updating', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $tag = Tag::factory()->create(['name' => 'duurzaam']);

    $response = $this->actingAs($user)->patchJson("/api/tags/{$tag->id}", ['name' => 'duurzaam']);

    $response->assertOk();
});

test('tag cannot be updated to the name of another tag', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Tag::factory()->create(['name' => 'water']);
    $tag = Tag::factory()->create(['name' => 'groen']);

    $response = $this->actingAs($user)->patchJson("/api/tags/{$tag->id}", ['name' => 'water']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('name');
    $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'groen']);
});

test('tag cannot be updated with an empty name', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $tag = Tag::factory()->create();

    $response = $this->actingAs($user)->patchJson("/api/tags/{$tag->id}", ['name' => '']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('name');
});

// destroy tests

test('municipality can delete a tag', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $tag = Tag::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/tags/{$tag->id}");

    $response->assertNoContent();
    assertModelMissing($tag);
});

test('deleting a tag removes it from assignments, clients and contractors', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $tag = Tag::factory()->create();
    $assignment = Assignment::factory()->create();
    $client = Client::factory()->create();
    $contractor = Contractor::factory()->create();
    $tag->assignments()->attach($assignment);
    $tag->clients()->attach($client);
    $tag->contractors()->attach($contractor);

    $this->actingAs($user)->deleteJson("/api/tags/{$tag->id}")->assertNoContent();

    $this->assertDatabaseMissing('assignment_tags', ['tag_id' => $tag->id]);
    $this->assertDatabaseMissing('client_tags', ['tag_id' => $tag->id]);
    $this->assertDatabaseMissing('contractor_tags', ['tag_id' => $tag->id]);
    $this->assertModelExists($assignment);
    $this->assertModelExists($client);
    $this->assertModelExists($contractor);
});

test('pending user cannot delete a tag', function () {
    $user = User::factory()->create(['role' => 'pending']);
    $tag = Tag::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/tags/{$tag->id}");

    $response->assertForbidden();
    $this->assertModelExists($tag);
});

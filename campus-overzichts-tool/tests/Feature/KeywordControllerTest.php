<?php

// Keyword controller tests
// volgorde:
// - toegang
// - index
// - store (+ validatie)
// - show
// - update (+ validatie)
// - destroy

use App\Models\Keyword;
use App\Models\User;

use function Pest\Laravel\assertModelMissing;

// toegang tests

test('not logged in user cannot view keywords', function () {
    $response = $this->getJson('/api/keywords');

    $response->assertUnauthorized();
});

test('pending user cannot view keywords', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->getJson('/api/keywords');

    $response->assertForbidden();
});

test('admin can view keywords', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->getJson('/api/keywords');

    $response->assertOk();
});

// index tests

test('municipality can view a list of keywords', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Keyword::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/keywords');

    $response->assertOk();
    $response->assertJsonCount(3);
});

test('keywords are sorted alphabetically', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Keyword::factory()->create(['word' => 'riolering']);
    Keyword::factory()->create(['word' => 'asfalt']);
    Keyword::factory()->create(['word' => 'dijk']);

    $response = $this->actingAs($user)->getJson('/api/keywords');

    expect($response->json('*.word'))->toBe(['asfalt', 'dijk', 'riolering']);
});

// store tests

test('municipality can create a keyword', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/keywords', ['word' => 'dijkversterking']);

    $response->assertCreated();
    $response->assertJsonPath('word', 'dijkversterking');
    $this->assertDatabaseHas('keywords', ['word' => 'dijkversterking']);
});

test('keyword cannot be created without a word', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/keywords', []);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('word');
});

test('keyword cannot be created with a word that is too long', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/keywords', ['word' => str_repeat('a', 51)]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('word');
});

test('keyword cannot be created with a duplicate word', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Keyword::factory()->create(['word' => 'dijk']);

    $response = $this->actingAs($user)->postJson('/api/keywords', ['word' => 'dijk']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('word');
    $this->assertDatabaseCount('keywords', 1);
});

test('pending user cannot create a keyword', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->postJson('/api/keywords', ['word' => 'dijk']);

    $response->assertForbidden();
    $this->assertDatabaseCount('keywords', 0);
});

// show tests

test('municipality can view a keyword', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $keyword = Keyword::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/keywords/{$keyword->id}");

    $response->assertOk();
    $response->assertJsonPath('id', $keyword->id);
    $response->assertJsonPath('word', $keyword->word);
});

test('viewing a non-existing keyword returns 404', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->getJson('/api/keywords/999');

    $response->assertNotFound();
});

// update tests

test('municipality can update a keyword', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $keyword = Keyword::factory()->create(['word' => 'oud']);

    $response = $this->actingAs($user)->patchJson("/api/keywords/{$keyword->id}", ['word' => 'nieuw']);

    $response->assertOk();
    $response->assertJsonPath('word', 'nieuw');
    $this->assertDatabaseHas('keywords', ['id' => $keyword->id, 'word' => 'nieuw']);
});

test('keyword can keep its own word when updating', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $keyword = Keyword::factory()->create(['word' => 'dijk']);

    $response = $this->actingAs($user)->patchJson("/api/keywords/{$keyword->id}", ['word' => 'dijk']);

    $response->assertOk();
});

test('keyword cannot be updated to the word of another keyword', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Keyword::factory()->create(['word' => 'dijk']);
    $keyword = Keyword::factory()->create(['word' => 'brug']);

    $response = $this->actingAs($user)->patchJson("/api/keywords/{$keyword->id}", ['word' => 'dijk']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('word');
    $this->assertDatabaseHas('keywords', ['id' => $keyword->id, 'word' => 'brug']);
});

test('keyword cannot be updated with a word that is too long', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $keyword = Keyword::factory()->create();

    $response = $this->actingAs($user)->patchJson("/api/keywords/{$keyword->id}", ['word' => str_repeat('a', 51)]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('word');
});

// destroy tests

test('municipality can delete a keyword', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $keyword = Keyword::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/keywords/{$keyword->id}");

    $response->assertNoContent();
    assertModelMissing($keyword);
});

test('pending user cannot delete a keyword', function () {
    $user = User::factory()->create(['role' => 'pending']);
    $keyword = Keyword::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/keywords/{$keyword->id}");

    $response->assertForbidden();
    $this->assertModelExists($keyword);
});

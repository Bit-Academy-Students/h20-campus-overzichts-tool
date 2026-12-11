<?php

// Source controller tests
// volgorde:
// - toegang
// - index (+ filter)
// - store (+ validatie)
// - show
// - update (+ validatie)
// - destroy

use App\Models\Source;
use App\Models\User;

use function Pest\Laravel\assertModelMissing;

// toegang tests

test('not logged in user cannot view sources', function () {
    $response = $this->getJson('/api/sources');

    $response->assertUnauthorized();
});

test('pending user cannot view sources', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->getJson('/api/sources');

    $response->assertForbidden();
});

test('admin can view sources', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->getJson('/api/sources');

    $response->assertOk();
});

// index tests

test('municipality can view a list of sources', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Source::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/sources');

    $response->assertOk();
    $response->assertJsonCount(3);
});

test('sources can be filtered on active', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Source::factory()->count(2)->create();
    Source::factory()->inactive()->create();

    $this->actingAs($user)->getJson('/api/sources?active=1')->assertJsonCount(2);
    $this->actingAs($user)->getJson('/api/sources?active=0')->assertJsonCount(1);
});

test('index rejects an invalid active filter', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->getJson('/api/sources?active=misschien');

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('active');
});

// store tests

test('municipality can create a source', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/sources', [
        'name' => 'TenderNed',
        'url' => 'https://www.tenderned.nl',
    ]);

    $response->assertCreated();
    $response->assertJsonPath('name', 'TenderNed');
    $this->assertDatabaseHas('sources', ['url' => 'https://www.tenderned.nl']);
});

test('new source is active by default', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/sources', [
        'name' => 'TenderNed',
        'url' => 'https://www.tenderned.nl',
    ]);

    $response->assertJsonPath('active', true);
    $this->assertDatabaseHas('sources', ['url' => 'https://www.tenderned.nl', 'active' => true]);
});

test('source can be created as inactive', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/sources', [
        'name' => 'TenderNed',
        'url' => 'https://www.tenderned.nl',
        'active' => false,
    ]);

    $response->assertCreated();
    $response->assertJsonPath('active', false);
});

test('source cannot be created without a name and url', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/sources', []);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['name', 'url']);
});

test('source cannot be created with an invalid url', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/sources', [
        'name' => 'TenderNed',
        'url' => 'geen-url',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('url');
});

test('source cannot be created with a duplicate url', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Source::factory()->create(['url' => 'https://www.tenderned.nl']);

    $response = $this->actingAs($user)->postJson('/api/sources', [
        'name' => 'TenderNed 2',
        'url' => 'https://www.tenderned.nl',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('url');
    $this->assertDatabaseCount('sources', 1);
});

test('source cannot be created with a name that is too long', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/sources', [
        'name' => str_repeat('a', 101),
        'url' => 'https://www.tenderned.nl',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('name');
});

test('pending user cannot create a source', function () {
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($user)->postJson('/api/sources', [
        'name' => 'TenderNed',
        'url' => 'https://www.tenderned.nl',
    ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('sources', 0);
});

// show tests

test('municipality can view a source', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $source = Source::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/sources/{$source->id}");

    $response->assertOk();
    $response->assertJsonPath('id', $source->id);
    $response->assertJsonPath('url', $source->url);
});

test('viewing a non-existing source returns 404', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->getJson('/api/sources/999');

    $response->assertNotFound();
});

// update tests

test('municipality can update a source', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $source = Source::factory()->create(['name' => 'Oud']);

    $response = $this->actingAs($user)->patchJson("/api/sources/{$source->id}", ['name' => 'Nieuw']);

    $response->assertOk();
    $response->assertJsonPath('name', 'Nieuw');
    $this->assertDatabaseHas('sources', ['id' => $source->id, 'name' => 'Nieuw']);
});

test('municipality can deactivate and activate a source', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $source = Source::factory()->create();

    $this->actingAs($user)->patchJson("/api/sources/{$source->id}", ['active' => false])
        ->assertJsonPath('active', false);
    $this->actingAs($user)->patchJson("/api/sources/{$source->id}", ['active' => true])
        ->assertJsonPath('active', true);
});

test('source can keep its own url when updating', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $source = Source::factory()->create(['url' => 'https://www.tenderned.nl']);

    $response = $this->actingAs($user)->patchJson("/api/sources/{$source->id}", [
        'url' => 'https://www.tenderned.nl',
    ]);

    $response->assertOk();
});

test('source cannot be updated to the url of another source', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    Source::factory()->create(['url' => 'https://www.tenderned.nl']);
    $source = Source::factory()->create(['url' => 'https://www.mercell.com']);

    $response = $this->actingAs($user)->patchJson("/api/sources/{$source->id}", [
        'url' => 'https://www.tenderned.nl',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('url');
});

test('source cannot be updated with an invalid url', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $source = Source::factory()->create();

    $response = $this->actingAs($user)->patchJson("/api/sources/{$source->id}", ['url' => 'geen-url']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('url');
});

test('source cannot be updated with an invalid active value', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $source = Source::factory()->create();

    $response = $this->actingAs($user)->patchJson("/api/sources/{$source->id}", ['active' => 'misschien']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('active');
});

// destroy tests

test('municipality can delete a source', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $source = Source::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/sources/{$source->id}");

    $response->assertNoContent();
    assertModelMissing($source);
});

test('pending user cannot delete a source', function () {
    $user = User::factory()->create(['role' => 'pending']);
    $source = Source::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/sources/{$source->id}");

    $response->assertForbidden();
    $this->assertModelExists($source);
});

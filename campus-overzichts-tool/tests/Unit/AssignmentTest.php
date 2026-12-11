<?php

use App\Models\Assignment;
use App\Models\AssignmentClaim;
use App\Models\Client;
use App\Models\ContactPerson;
use App\Models\Tag;
use App\Models\User;

// Relaties

test('assignment heeft een client', function () {
    $client = Client::factory()->create();
    $assignment = Assignment::factory()->create(['client_id' => $client->id]);

    expect($assignment->client->is($client))->toBeTrue();
});

test('assignment heeft een contactpersoon', function () {
    $contactPerson = ContactPerson::factory()->create();
    $assignment = Assignment::factory()->create(['contact_person_id' => $contactPerson->id]);

    expect($assignment->contactPerson->is($contactPerson))->toBeTrue();
});

test('assignment heeft tags', function () {
    $assignment = Assignment::factory()->create();
    $tags = Tag::factory()->count(2)->create();

    $assignment->tags()->attach($tags);

    expect($assignment->tags->pluck('id'))->toEqualCanonicalizing($tags->pluck('id'));
});

test('assignment heeft een claim', function () {
    $assignment = Assignment::factory()->create();
    $claim = AssignmentClaim::factory()->create(['assignment_id' => $assignment->id]);

    expect($assignment->claim->is($claim))->toBeTrue();
});

test('assignment kan door gebruikers als favoriet gemarkeerd worden', function () {
    $assignment = Assignment::factory()->create();
    $users = User::factory()->count(2)->create();

    $assignment->favoritedBy()->attach($users);

    expect($assignment->favoritedBy->pluck('id'))->toEqualCanonicalizing($users->pluck('id'));
});

test('lege relaties geven null of een lege lijst terug', function () {
    $assignment = Assignment::factory()->create([
        'client_id' => null,
        'contact_person_id' => null,
    ]);

    expect($assignment->client)->toBeNull()
        ->and($assignment->contactPerson)->toBeNull()
        ->and($assignment->claim)->toBeNull()
        ->and($assignment->tags)->toBeEmpty()
        ->and($assignment->favoritedBy)->toBeEmpty();
});

// Scopes

test('withTag geeft alleen assignments met die tag terug', function () {
    $tag = Tag::factory()->create();
    $metTag = Assignment::factory()->create();
    Assignment::factory()->create();

    $metTag->tags()->attach($tag);

    expect(Assignment::withTag($tag->id)->pluck('id')->all())->toBe([$metTag->id]);
});

test('search zoekt in titel en beschrijving', function () {
    $inTitel = Assignment::factory()->create(['title' => 'Website bouwen', 'description' => 'Iets']);
    $inBeschrijving = Assignment::factory()->create(['title' => 'Opdracht', 'description' => 'Een nieuwe website']);
    Assignment::factory()->create(['title' => 'Logo ontwerpen', 'description' => 'Huisstijl']);

    expect(Assignment::search('website')->pluck('id')->all())
        ->toEqualCanonicalizing([$inTitel->id, $inBeschrijving->id]);
});

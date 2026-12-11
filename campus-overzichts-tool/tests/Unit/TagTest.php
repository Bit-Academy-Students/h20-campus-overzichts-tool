<?php

use App\Models\Assignment;
use App\Models\Client;
use App\Models\Contractor;
use App\Models\Tag;

// Relaties

test('tag hoort bij assignments', function () {
    $tag = Tag::factory()->create();
    $assignments = Assignment::factory()->count(2)->create();

    $tag->assignments()->attach($assignments);

    expect($tag->assignments->pluck('id'))->toEqualCanonicalizing($assignments->pluck('id'));
});

test('tag hoort bij clients', function () {
    $tag = Tag::factory()->create();
    $clients = Client::factory()->count(2)->create();

    $tag->clients()->attach($clients);

    expect($tag->clients->pluck('id'))->toEqualCanonicalizing($clients->pluck('id'));
});

test('tag hoort bij contractors', function () {
    $tag = Tag::factory()->create();
    $contractors = Contractor::factory()->count(2)->create();

    $tag->contractors()->attach($contractors);

    expect($tag->contractors->pluck('id'))->toEqualCanonicalizing($contractors->pluck('id'));
});

// Verwijderen

test('verwijderen van een tag haalt alle koppelingen weg', function () {
    $tag = Tag::factory()->create();
    $tag->assignments()->attach(Assignment::factory()->create());
    $tag->clients()->attach(Client::factory()->create());
    $tag->contractors()->attach(Contractor::factory()->create());

    $tag->delete();

    $this->assertDatabaseEmpty('assignment_tags');
    $this->assertDatabaseEmpty('client_tags');
    $this->assertDatabaseEmpty('contractor_tags');
});

// Model-instellingen

test('tag heeft geen timestamps', function () {
    expect((new Tag)->timestamps)->toBeFalse();
});

test('alleen name is invulbaar', function () {
    expect((new Tag)->getFillable())->toBe(['name']);
});

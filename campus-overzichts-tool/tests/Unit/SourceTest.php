<?php

use App\Models\Source;
use Illuminate\Database\UniqueConstraintViolationException;

// Model-instellingen

test('source heeft geen timestamps', function () {
    expect((new Source)->timestamps)->toBeFalse();
});

test('name, url en active zijn invulbaar', function () {
    expect((new Source)->getFillable())->toBe(['name', 'url', 'active']);
});

test('active wordt als boolean teruggegeven', function () {
    $source = Source::factory()->create(['active' => 1]);

    expect($source->fresh()->active)->toBeTrue();
});

// Factory

test('factory maakt standaard een actieve source', function () {
    expect(Source::factory()->create()->active)->toBeTrue();
});

test('inactive state maakt een inactieve source', function () {
    expect(Source::factory()->inactive()->create()->active)->toBeFalse();
});

// Database

test('source is standaard actief als active niet wordt meegegeven', function () {
    $source = Source::create(['name' => 'TenderNed', 'url' => 'https://www.tenderned.nl']);

    expect($source->fresh()->active)->toBeTrue();
});

test('twee sources kunnen niet dezelfde url hebben', function () {
    Source::factory()->create(['url' => 'https://www.tenderned.nl']);

    Source::factory()->create(['url' => 'https://www.tenderned.nl']);
})->throws(UniqueConstraintViolationException::class);

<?php

use App\Models\Keyword;
use Illuminate\Database\UniqueConstraintViolationException;

// Model-instellingen

test('keyword heeft geen timestamps', function () {
    expect((new Keyword)->timestamps)->toBeFalse();
});

test('alleen word is invulbaar', function () {
    expect((new Keyword)->getFillable())->toBe(['word']);
});

// Database

test('keyword wordt opgeslagen met het woord', function () {
    $keyword = Keyword::create(['word' => 'dijk']);

    expect($keyword->fresh()->word)->toBe('dijk');
});

test('twee keywords kunnen niet hetzelfde woord hebben', function () {
    Keyword::factory()->create(['word' => 'dijk']);

    Keyword::factory()->create(['word' => 'dijk']);
})->throws(UniqueConstraintViolationException::class);

<?php

use Illuminate\Support\Facades\Schema;

test('relational table migrations create their tables and foreign keys when missing', function () {
    foreach (['contact_persons', 'contractor_tags', 'client_tags', 'clients', 'contractors'] as $table) {
        Schema::dropIfExists($table);
    }

    foreach ([
        '2026_12_10_130021_contractorcontroller.php',
        '2026_12_10_130031_contractortagcontroller.php',
        '2026_12_10_130045_clientcontroller.php',
        '2026_12_10_130050_clienttagcontroller.php',
        '2026_12_10_130108_contactpersoncontroller.php',
    ] as $migrationFile) {
        $migration = require database_path("migrations/{$migrationFile}");
        $migration->up();
    }

    foreach (['contractors', 'contractor_tags', 'clients', 'client_tags', 'contact_persons'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    expect(Schema::getForeignKeys('contractor_tags'))->toHaveCount(2)
        ->and(Schema::getForeignKeys('client_tags'))->toHaveCount(2)
        ->and(Schema::getForeignKeys('contact_persons'))->toHaveCount(2);
});

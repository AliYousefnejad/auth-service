<?php

use App\Enums\Permission;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

test('the ERD contains every table and column', function () {
    $erd = File::get(base_path('docs/ERD.md'));

    foreach (Schema::getTableListing(schemaQualified: false) as $table) {
        expect(preg_match("/^    {$table} \\{\\n(.*?)^    \\}/ms", $erd, $entity))->toBe(1, "docs/ERD.md has no table {$table}.");

        preg_match_all('/^        \\w+ (\\w+)/m', $entity[1], $columns);

        expect($columns[1])->toEqualCanonicalizing(Schema::getColumnListing($table), "docs/ERD.md has outdated columns for {$table}.");
    }
});

test('the TAD contains every permission', function () {
    expect(File::get(base_path('docs/TAD.md')))
        ->toContain(...array_column(Permission::cases(), 'value'));
});

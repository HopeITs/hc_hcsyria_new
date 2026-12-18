<?php

use Illuminate\Support\Facades\Schema;

/*
 * The columns a project keeps about the Micro story it came from. The Micro
 * reads micro_return_note and micro_return_at by these exact names.
 */
const MICRO_COLUMNS = ['micro_imported_at', 'micro_text_hash', 'micro_return_note', 'micro_return_at'];

it('keeps the Micro story columns on projects, empty for every project that was not imported', function () {
    expect(Schema::hasColumns('projects', MICRO_COLUMNS))->toBeTrue();

    $nullable = collect(Schema::getColumns('projects'))->whereIn('name', MICRO_COLUMNS)->pluck('nullable', 'name');

    expect($nullable)->toHaveCount(4)->and($nullable->every(fn ($isNull) => $isNull))->toBeTrue();
});

it('can be run again over columns that are already there', function () {
    $migration = require base_path('database/cutover/2026_12_18_000001_add_micro_columns_to_projects_table.php');

    $migration->up();

    expect(Schema::hasColumns('projects', MICRO_COLUMNS))->toBeTrue();
});

it('keeps a fingerprint of the Micro names, and lets a log row belong to no one (the sync wrote it)', function () {
    expect(Schema::hasColumn('projects', 'micro_names_hash'))->toBeTrue()
        ->and(collect(Schema::getColumns('logs'))->firstWhere('name', 'user_id')['nullable'])->toBeTrue();

    $migration = require base_path('database/cutover/2026_12_19_000001_micro_sync_columns.php');
    $migration->up();

    expect(Schema::hasColumn('projects', 'micro_names_hash'))->toBeTrue();
});

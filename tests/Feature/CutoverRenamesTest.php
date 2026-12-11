<?php

/*
 * The cutover's rename migration writes each rename out with its names (so that
 * Larastan can follow them) and keeps the same pairs in RENAMES for down(). The
 * two must not drift apart.
 */

it('renames in up() exactly the tables RENAMES lists, in the same order', function () {
    $path = base_path('database/cutover/2026_10_21_000002_rename_tables.php');
    $migration = require $path;

    $renames = (new ReflectionClassConstant($migration, 'RENAMES'))->getValue();
    $source = file_get_contents($path);
    $body = substr($source, strpos($source, 'public function up(): void'), strpos($source, 'private function due(') - strpos($source, 'public function up(): void'));

    preg_match_all("/if \\(\\\$this->due\\('(\\w+)', '(\\w+)'\\)\\) \\{\\s*Schema::rename\\('(\\w+)', '(\\w+)'\\);/", $body, $found, PREG_SET_ORDER);

    $pairs = [];
    foreach ($found as [, $checkOld, $checkNew, $old, $new]) {
        expect([$checkOld, $checkNew])->toBe([$old, $new]);
        $pairs[$old] = $new;
    }

    expect($pairs)->toBe($renames)
        ->and(substr_count($body, 'Schema::rename('))->toBe(count($renames));
});

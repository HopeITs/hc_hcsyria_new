<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The Micro's view, stood in for by a table in a throwaway SQLite database, so
 * nothing here needs the Micro's server. The 'micro' connection is pointed at it
 * for the test only.
 */
function fakeMicro(array $rows = []): void
{
    config(['database.connections.micro' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'host' => 'memory']]);
    DB::purge('micro');

    Schema::connection('micro')->create('website_story_export', function (Blueprint $table): void {
        foreach (['project_id', 'project_number', 'family_members', 'is_funded'] as $column) {
            $table->integer($column)->nullable();
        }
        foreach ([
            'city_code', 'governorate', 'project_name_ar', 'beneficiary_first_name_ar', 'beneficiary_father_name_ar',
            'beneficiary_last_name_ar', 'birth_year', 'category_ar', 'category_en', 'donor_ar', 'donor_en',
            'project_state', 'funded_on', 'story_ar', 'skills_ar', 'latitude', 'longitude', 'sent_at', 'updated_at',
            'national_id', 'mobile',
        ] as $column) {
            $table->string($column)->nullable();
        }
    });

    foreach ($rows as $row) {
        DB::connection('micro')->table('website_story_export')->insert($row);
    }
}

/** A sent story as the Micro's view gives it, with the fields a test does not care about filled in. */
function microStory(array $attributes = []): array
{
    static $id = 0;
    $id++;

    return [
        'project_id' => $id,
        'city_code' => 'HMS',
        'project_number' => 700000 + $id,
        'project_name_ar' => 'مشروع '.$id,
        'beneficiary_first_name_ar' => 'أحمد',
        'beneficiary_father_name_ar' => 'محمد',
        'beneficiary_last_name_ar' => 'الحمصي',
        'is_funded' => 1,
        'project_state' => 'Financed',
        'sent_at' => '2026-12-01',
        ...$attributes,
    ];
}

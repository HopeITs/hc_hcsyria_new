<?php

use App\Exceptions\MicroUnavailable;
use App\Queries\MicroStoryExportQuery;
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

afterEach(fn () => DB::purge('micro'));

it('knows whether the Micro connection is set up on this host', function () {
    config(['database.connections.micro.host' => null]);
    expect(MicroStoryExportQuery::configured())->toBeFalse();

    config(['database.connections.micro.host' => 'micro.example', 'database.connections.micro.database' => 'micro_db']);
    expect(MicroStoryExportQuery::configured())->toBeTrue();
});

it('says so in plain words, and does not fail, when the connection is not set up', function () {
    config(['database.connections.micro.host' => null]);

    expect(fn () => MicroStoryExportQuery::stories())
        ->toThrow(MicroUnavailable::class, 'not set up');
});

it('says so in plain words, and logs the cause, when the Micro cannot be reached', function () {
    config(['database.connections.micro' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '1', 'database' => 'x', 'username' => 'x', 'password' => '', 'options' => [PDO::ATTR_TIMEOUT => 1]]]);
    DB::purge('micro');
    Log::spy();

    expect(fn () => MicroStoryExportQuery::stories())->toThrow(MicroUnavailable::class, 'cannot be reached');

    Log::shouldHaveReceived('warning')->once();
});

it('reads the sent stories oldest first, filtered by city, and never a column it was not asked for', function () {
    fakeMicro([
        ['project_id' => 2, 'city_code' => 'HMS', 'sent_at' => '2026-12-02', 'national_id' => '01234', 'mobile' => '0999', 'story_ar' => 'ب'],
        ['project_id' => 1, 'city_code' => 'ALP', 'sent_at' => '2026-12-01', 'story_ar' => 'أ'],
        ['project_id' => 3, 'city_code' => 'ALP', 'sent_at' => '2026-12-03', 'story_ar' => 'ج'],
    ]);

    expect(MicroStoryExportQuery::stories()->pluck('project_id')->all())->toBe([1, 2, 3])
        ->and(MicroStoryExportQuery::stories('ALP')->pluck('project_id')->all())->toBe([1, 3])
        ->and(MicroStoryExportQuery::stories('atlantis'))->toBeEmpty()
        ->and(MicroStoryExportQuery::stories()->first())->not->toHaveProperties(['national_id', 'mobile'])
        ->and(MicroStoryExportQuery::stories()->first()->story_ar)->toBe('أ');
});

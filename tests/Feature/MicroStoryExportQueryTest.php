<?php

use App\Exceptions\MicroUnavailable;
use App\Queries\MicroStoryExportQuery;
use Illuminate\Support\Facades\DB;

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

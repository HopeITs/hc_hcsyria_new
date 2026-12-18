<?php

use App\Actions\Admin\ReviewMicroChanges;
use App\Actions\Admin\SyncMicroStories;
use App\Exceptions\MicroUnavailable;
use App\Models\Log;
use App\Models\Project;
use App\Support\Admin\MicroStoryText;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * Keeping the projects that came from the Micro in step with it. The Micro is a table in SQLite
 * (tests/Support/micro.php); the donor and category tables are set for the test, and the keys that
 * need the live lookup rows are not checked inside a test, as in ImportMicroStoryTest.
 */
beforeEach(function () {
    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    DB::table('donors')->insert(['id' => 9001, 'name' => 'Zqx Donor', 'code' => 'ZQX', 'abb_name' => 'ZQX', 'logo' => '', 'is_micro' => 1, 'rank' => 1]);
    DB::table('donors')->insert(['id' => 9002, 'name' => 'Zqx Other', 'code' => 'ZQY', 'abb_name' => 'ZQY', 'logo' => '', 'is_micro' => 1, 'rank' => 2]);
    DB::table('project_types')->insertOrIgnore(['id' => 9001, 'name' => 'Zqx type']);
    DB::table('project_sub_categories')->insertOrIgnore(['ID' => 9001, 'Name' => 'Zqx sub', 'Category_ID' => 1]);

    config([
        'micro_story_mapping.donors' => ['Zqx Donor' => 9001, 'Zqx Other' => 9002],
        'micro_story_mapping.categories' => ['Zqx category' => ['type' => 9001, 'sub_category' => 9001]],
    ]);
});

afterEach(function () {
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
    DB::purge('micro');
});

/** A project that was imported from the Micro, online, with the texts as they were then. */
function syncedProject(array $attributes = []): Project
{
    $project = adminProject([
        'MicroProject_ID' => 830001, 'MPE_City' => 1, 'projecttype_id' => 9001, 'MPE_Donor' => 9001, 'SubCategory_ID' => 9001,
        'MPE_Published' => 1, 'DOB' => 1980, 'FamilyMembers' => 4, 'MPE_FundedDate' => '2026-05-01',
        ...$attributes,
    ], photos: 0);

    $project->forceFill([
        'micro_imported_at' => now()->subDays(3),
        'micro_text_hash' => MicroStoryText::fingerprint('القصة', 'المهارات'),
        'micro_names_hash' => MicroStoryText::namesFingerprint('مشروع', 'أحمد محمد الحمصي'),
    ])->save();

    return $project;
}

/** What the Micro says of that project: as imported, unless a test changes something. */
function sameStory(array $attributes = []): array
{
    return microStory([
        'project_number' => 830001, 'city_code' => 'HMS', 'donor_en' => 'Zqx Donor', 'category_en' => 'Zqx category',
        'project_name_ar' => 'مشروع', 'story_ar' => 'القصة', 'skills_ar' => 'المهارات',
        'birth_year' => '1980', 'family_members' => 4, 'funded_on' => '2026-05-01',
        'latitude' => '36.2', 'longitude' => '37.1',
        ...$attributes,
    ]);
}

function sync(): array
{
    return app(SyncMicroStories::class)->handle();
}

it('updates the facts by itself, even when the project is online, and writes each change to the log from the Micro', function () {
    $project = syncedProject();
    fakeMicro([sameStory(['family_members' => 7, 'birth_year' => '1975', 'donor_en' => 'Zqx Other', 'funded_on' => '2026-06-10'])]);

    $summary = sync();
    $project->refresh();

    expect($summary['checked'])->toBe(1)->and($summary['updated'])->toBe(1)->and($summary['facts'])->toBe(4)
        ->and((int) $project->FamilyMembers)->toBe(7)
        ->and((int) $project->DOB)->toBe(1975)
        ->and((int) $project->MPE_Donor)->toBe(9002)
        ->and($project->MPE_FundedDate->toDateString())->toBe('2026-06-10')
        ->and((string) $project->MPE_Published)->toBe('1');

    $row = Log::query()->where('project_id', $project->id)->where('operation', 'Family Members Edited (from Micro)')->first();

    expect($row->previous_data)->toBe('4')->and($row->current_data)->toBe('7')->and($row->user_id)->toBeNull();
});

it('does nothing, and logs nothing, when nothing changed', function () {
    $project = syncedProject();
    fakeMicro([sameStory()]);

    $summary = sync();

    expect($summary['updated'])->toBe(0)->and($summary['facts'])->toBe(0)
        ->and(Log::query()->where('project_id', $project->id)->count())->toBe(0);
});

it('never empties a fact the Micro leaves out, and leaves a donor or category it has no match for', function () {
    $project = syncedProject();
    fakeMicro([sameStory(['family_members' => null, 'birth_year' => null, 'funded_on' => null, 'donor_en' => 'Somebody New'])]);

    $summary = sync();
    $project->refresh();

    expect($summary['updated'])->toBe(0)->and($summary['unmatched'])->toBe(1)
        ->and((int) $project->FamilyMembers)->toBe(4)->and((int) $project->DOB)->toBe(1980)
        ->and((int) $project->MPE_Donor)->toBe(9001);
});

it('never writes over the story, the skills or the names, and points at them', function () {
    $project = syncedProject();
    fakeMicro([sameStory(['story_ar' => 'قصة جديدة', 'project_name_ar' => 'مشروع جديد'])]);

    $summary = sync();

    expect($summary['texts'])->toBe(1)->and($summary['names'])->toBe(1)->and($summary['updated'])->toBe(0)
        ->and($project->refresh()->micro_text_hash)->toBe(MicroStoryText::fingerprint('القصة', 'المهارات'))
        ->and($project->content->MPE_Suffering)->not->toBe('قصة جديدة');
});

it('fills a map place the site lacks, and only points at one the site has', function () {
    $empty = syncedProject(['latitude' => '0', 'longtitude' => '0']);
    $placed = syncedProject(['MicroProject_ID' => 830002, 'latitude' => '33.5', 'longtitude' => '36.3']);

    fakeMicro([
        sameStory(['latitude' => '34.1', 'longitude' => '36.7']),
        sameStory(['project_number' => 830002, 'latitude' => '35.9', 'longitude' => '38.0']),
    ]);

    $summary = sync();

    expect($summary['coordinates'])->toBe(1)
        ->and((string) $empty->refresh()->latitude)->toBe('34.1')->and((string) $empty->longtitude)->toBe('36.7')
        ->and((string) $placed->refresh()->latitude)->toBe('33.5');
});

it('leaves a project alone while its story is open for editing in the Micro, and the ones that did not come from it', function () {
    $open = syncedProject();
    $own = adminProject(['MicroProject_ID' => 830009, 'MPE_City' => 1, 'projecttype_id' => 9001, 'MPE_Donor' => 9001, 'SubCategory_ID' => 9001, 'FamilyMembers' => 2], photos: 0);
    fakeMicro([sameStory(['project_number' => 830009, 'family_members' => 9])]);

    $summary = sync();

    expect($summary['checked'])->toBe(1)->and($summary['open'])->toBe(1)
        ->and((int) $own->refresh()->FamilyMembers)->toBe(2)->and((int) $open->refresh()->FamilyMembers)->toBe(4);
});

it('says the Micro cannot be read, and changes nothing', function () {
    $project = syncedProject();
    config(['database.connections.micro.host' => null]);

    expect(fn () => sync())->toThrow(MicroUnavailable::class);
    expect(Log::query()->where('project_id', $project->id)->count())->toBe(0);

    $this->artisan('micro:sync-stories')->expectsOutputToContain('not set up')->assertFailed();
});

it('runs from the command, and from the button on the incoming stories page', function () {
    $project = syncedProject();
    fakeMicro([sameStory(['family_members' => 6])]);

    $this->artisan('micro:sync-stories')->expectsOutputToContain('1 project(s) checked, 1 updated (1 fact(s))')->assertSuccessful();
    expect((int) $project->refresh()->FamilyMembers)->toBe(6);

    DB::connection('micro')->table('website_story_export')->update(['family_members' => 8]);

    Livewire::actingAs(staff('English Editor'))->test('pages::admin.micro-stories.index')->call('syncNow')
        ->assertDispatched('admin-alert', fn (string $event, array $params): bool => $params['type'] === 'success' && str_contains($params['message'], '1 updated (1 facts changed)'));

    expect((int) $project->refresh()->FamilyMembers)->toBe(8);

    Livewire::actingAs(staff('Viewer'))->test('pages::admin.micro-stories.index')->assertForbidden();
});

it('shows the project page what to look at, and "Done" makes the Micro\'s text the new reference', function () {
    $project = syncedProject();
    fakeMicro([sameStory(['story_ar' => 'قصة جديدة', 'skills_ar' => 'مهارة جديدة', 'latitude' => '40.0', 'longitude' => '40.0'])]);
    $project->forceFill(['latitude' => '36.2', 'longtitude' => '37.1'])->save();

    $page = Livewire::actingAs(staff('English Editor'))->test('pages::admin.projects.show', ['project' => $project])
        ->assertSee('Story edited in the Micro')->assertSee('قصة جديدة')->assertSee('مهارة جديدة')
        ->assertSee('The Micro has other coordinates')->assertSee('Done: the English follows it');

    $page->call('reviewMicroChanges')
        ->assertDispatched('admin-alert', fn (string $event, array $params): bool => $params['type'] === 'success')
        ->assertDontSee('Story edited in the Micro');

    expect($project->refresh()->micro_text_hash)->toBe(MicroStoryText::fingerprint('قصة جديدة', 'مهارة جديدة'))
        ->and(Log::query()->where('project_id', $project->id)->where('operation', 'Micro changes reviewed')->exists())->toBeTrue();
});

it('gives "Done" only to those who may edit the project, and says when the story is open for editing', function () {
    $project = syncedProject();
    fakeMicro([sameStory(['story_ar' => 'قصة جديدة'])]);

    Livewire::actingAs(staff('Viewer'))->test('pages::admin.projects.show', ['project' => $project])
        ->assertSee('Story edited in the Micro')->assertDontSee('Done: the English follows it');

    expect(fn () => app(ReviewMicroChanges::class)->handle($project, staff('Viewer')))->toThrow(AuthorizationException::class)
        ->and($project->refresh()->micro_text_hash)->toBe(MicroStoryText::fingerprint('القصة', 'المهارات'));

    fakeMicro([]);
    Livewire::actingAs(staff('Admin'))->test('pages::admin.projects.show', ['project' => $project])->assertSee('open for editing in the Micro');
});

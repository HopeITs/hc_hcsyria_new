<?php

use App\Actions\Admin\ImportMicroStory;
use App\Exceptions\AdminActionRefused;
use App\Models\Log;
use App\Models\Project;
use App\Models\ProjectContent;
use App\Queries\MicroStoryExportQuery;
use App\Support\Admin\MicroStoryText;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * Importing a story the Micro sent. The Micro is a table in SQLite (tests/Support/micro.php); the donor and
 * category tables are set for the test, and the keys that need the live lookup rows are not checked
 * inside a test, as in IncomingMicroStoriesTest.
 */
beforeEach(function () {
    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    DB::table('donors')->insert(['id' => 9001, 'name' => 'Zqx Donor', 'code' => 'ZQX', 'abb_name' => 'ZQX', 'logo' => '', 'is_micro' => 1, 'rank' => 1]);
    DB::table('project_types')->insertOrIgnore(['id' => 9001, 'name' => 'Zqx type']);
    DB::table('project_sub_categories')->insertOrIgnore(['ID' => 9001, 'Name' => 'Zqx sub', 'Category_ID' => 1]);

    config([
        'micro_story_mapping.donors' => ['Zqx Donor' => 9001],
        'micro_story_mapping.categories' => ['Zqx category' => ['type' => 9001, 'sub_category' => 9001]],
    ]);
});

afterEach(function () {
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
    DB::purge('micro');
});

/** A funded story the table can match. */
function importable(array $attributes = []): array
{
    return microStory([
        'donor_en' => 'Zqx Donor',
        'category_en' => 'Zqx category',
        'funded_on' => '2026-11-03',
        'birth_year' => '1985',
        'family_members' => 5,
        'story_ar' => "كان يعمل في ورشة.\n\nفقد عمله بعد الحرب.",
        'skills_ar' => 'نجارة',
        'latitude' => '36.2021',
        'longitude' => '37.1343',
        ...$attributes,
    ]);
}

function importer(): ImportMicroStory
{
    return app(ImportMicroStory::class);
}

it('turns a story into a project that waits to be translated and published', function () {
    fakeMicro([importable(['project_number' => 810001, 'city_code' => 'ALP', 'governorate' => 'idleb'])]);
    $by = staff('English Editor');

    $project = importer()->handle(MicroStoryExportQuery::stories()->first(), $by);
    $content = ProjectContent::query()->where('project_id', $project->id)->first();

    expect($project->MicroProject_ID)->toBe(810001)
        ->and((int) $project->MPE_City)->toBe(8)
        ->and((string) $project->MPE_Published)->toBe('0')
        ->and((string) $project->MPE_Done)->toBe('1')
        ->and((int) $project->english_check)->toBe(0)
        ->and((string) $project->MPE_French)->toBe('0')
        ->and((string) $project->Mobile)->toBe('0')
        ->and((string) $project->MPE_Video)->toBe('0')
        ->and($project->MPE_BeneficiaryName)->toBe('أحمد محمد الحمصي')
        ->and((int) $project->DOB)->toBe(1985)
        ->and((int) $project->FamilyMembers)->toBe(5)
        ->and((int) $project->MPE_Donor)->toBe(9001)
        ->and((int) $project->projecttype_id)->toBe(9001)
        ->and((int) $project->SubCategory_ID)->toBe(9001)
        ->and(substr((string) $project->MPE_FundedDate, 0, 10))->toBe('2026-11-03')
        ->and(substr((string) $project->MPE_PublishDate, 0, 10))->toBe('2026-11-03')
        ->and((string) $project->latitude)->toBe('36.2021')
        ->and($project->micro_imported_at)->not->toBeNull()
        ->and($project->micro_text_hash)->toBe(MicroStoryText::fingerprint("كان يعمل في ورشة.\n\nفقد عمله بعد الحرب.", 'نجارة'))
        ->and($content->MPE_Name)->toBe('مشروع '.MicroStoryExportQuery::stories()->first()->project_id)
        ->and($content->MPE_Suffering)->toBe('<p>كان يعمل في ورشة.</p><p>فقد عمله بعد الحرب.</p>')
        ->and($content->MPE_ExpSkill)->toBe('نجارة')
        ->and((string) $content->MPE_SuccessStory)->toBe('0')
        ->and(Log::query()->where('project_id', $project->id)->pluck('operation')->all())->toContain('Imported from Micro');
});

it('refuses a story that was imported already, and writes nothing the second time', function () {
    fakeMicro([importable(['project_number' => 810002])]);
    $by = staff('Admin');
    $story = MicroStoryExportQuery::stories()->first();

    importer()->handle($story, $by);

    expect(fn () => importer()->handle($story, $by))->toThrow(AdminActionRefused::class)
        ->and(Project::query()->where('MicroProject_ID', 810002)->count())->toBe(1);
});

it('stops with the reason, and no half-written project, when the donor or the category has no match', function () {
    fakeMicro([
        importable(['project_number' => 810003, 'donor_en' => 'Somebody New']),
        importable(['project_number' => 810004, 'category_en' => 'Something New']),
        importable(['project_number' => 810005, 'is_funded' => 0]),
        importable(['project_number' => 810006, 'city_code' => 'ALP', 'governorate' => null]),
    ]);
    $by = staff('Admin');

    $reasons = MicroStoryExportQuery::stories()->map(function ($story) use ($by) {
        try {
            importer()->handle($story, $by);
        } catch (AdminActionRefused $refused) {
            return $refused->key;
        }
    })->all();

    expect($reasons)->toBe(['micro_donor_unmatched', 'micro_category_unmatched', 'micro_not_funded', 'micro_city_unknown'])
        ->and(Project::query()->whereIn('MicroProject_ID', [810003, 810004, 810005, 810006])->count())->toBe(0);
});

it('writes nothing when the matched rows are not on the site any more', function () {
    config(['micro_story_mapping.donors' => ['Zqx Donor' => 987654]]);
    fakeMicro([importable(['project_number' => 810007])]);

    expect(fn () => importer()->handle(MicroStoryExportQuery::stories()->first(), staff('Admin')))
        ->toThrow(AdminActionRefused::class);
    expect(Project::query()->where('MicroProject_ID', 810007)->exists())->toBeFalse();
});

it('keeps what the Micro lacks as the site does: zero for a year, a size and a place', function () {
    fakeMicro([importable(['project_number' => 810008, 'birth_year' => null, 'family_members' => null, 'latitude' => null, 'longitude' => 'abc'])]);

    $project = importer()->handle(MicroStoryExportQuery::stories()->first(), staff('Admin'));

    expect((int) $project->DOB)->toBe(0)
        ->and((int) $project->FamilyMembers)->toBe(0)
        ->and((string) $project->latitude)->toBe('0')
        ->and((string) $project->longtitude)->toBe('0');
});

it('cannot be done by a role that does not receive stories, or for a city that is not the account\'s', function () {
    fakeMicro([importable(['project_number' => 810009, 'city_code' => 'HMS'])]);
    $story = MicroStoryExportQuery::stories()->first();

    expect(fn () => importer()->handle($story, staff('Viewer')))->toThrow(AuthorizationException::class)
        ->and(fn () => importer()->handle($story, staff('English Editor', [2])))->toThrow(AuthorizationException::class)
        ->and(Project::query()->where('MicroProject_ID', 810009)->exists())->toBeFalse();
});

it('keeps plain text as plain text, and cuts a text that has tags to the ones the editor makes', function () {
    expect(MicroStoryText::story("a < b و ب & ج\nسطر\n\nفقرة"))->toBe('<p>a &lt; b و ب &amp; ج<br>سطر</p><p>فقرة</p>')
        ->and(MicroStoryText::story('<p onclick="x">نص</p><script>y</script>'))->toBe('<p>نص</p>y')
        ->and(MicroStoryText::story("  \n "))->toBe('');
});

it('imports one story or a selection from the page, and tells the ones it could not apart', function () {
    fakeMicro([
        importable(['project_number' => 810010]),
        importable(['project_number' => 810011]),
        importable(['project_number' => 810012, 'donor_en' => 'Somebody New']),
    ]);
    $ids = MicroStoryExportQuery::stories()->pluck('project_id', 'project_number');

    $page = Livewire::actingAs(staff('Admin'))->test('pages::admin.micro-stories.index')
        ->call('import', $ids[810010])
        ->assertDispatched('admin-alert', fn (string $event, array $params): bool => $params['type'] === 'success' && str_contains($params['message'], 'Story #810010 is now a project'));

    expect(Project::query()->where('MicroProject_ID', 810010)->exists())->toBeTrue();

    $page->call('importMany', [$ids[810011], $ids[810012], 999999])
        ->assertDispatched('admin-alert', fn (string $event, array $params): bool => $params['type'] === 'warning' && str_contains($params['message'], '1 of 3 stories imported') && str_contains($params['message'], 'Somebody New'));

    expect(Project::query()->where('MicroProject_ID', 810011)->exists())->toBeTrue()
        ->and(Project::query()->where('MicroProject_ID', 810012)->exists())->toBeFalse();
});

it('shows a ready story with an Import button, and none for a story that waits', function () {
    fakeMicro([importable(['project_number' => 810013]), importable(['project_number' => 810014, 'is_funded' => 0])]);

    $page = Livewire::actingAs(staff('Admin'))->test('pages::admin.micro-stories.index');

    $page->assertSee('Import selected')->assertSeeHtml('wire:click="import(')
        ->assertSee('Awaiting funding');
});

<?php

use App\Queries\IncomingMicroStoriesQuery;
use App\Support\Admin\MicroStoryCities;
use App\Support\Admin\Navigation;
use Illuminate\Support\Facades\DB;

/*
 * /admin/micro-stories. The Micro is stood in for by a table in SQLite (tests/Support/micro.php);
 * the projects it is matched against are the site's own.
 */
/*
 * Only numbers, cities and roles matter here, not the lookup rows (types, donors, cities) a test database
 * without the live data lacks, so the keys that would need them are not checked inside a test.
 */
beforeEach(fn () => DB::statement('SET FOREIGN_KEY_CHECKS=0'));
afterEach(function () {
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
    DB::purge('micro');
});

it('places a story in the site city its code and governorate name', function () {
    expect(MicroStoryCities::placeId('HMS', null))->toBe(1)
        ->and(MicroStoryCities::placeId('DAM', ''))->toBe(2)
        ->and(MicroStoryCities::placeId('ALP', 'aleppo'))->toBe(3)
        ->and(MicroStoryCities::placeId('ALP', 'idleb'))->toBe(8)
        ->and(MicroStoryCities::placeId('LAT', 'latakia'))->toBe(4)
        ->and(MicroStoryCities::placeId('LAT', 'tartus'))->toBe(6)
        ->and(MicroStoryCities::placeId('WAD', null))->toBe(7)
        ->and(MicroStoryCities::placeId('ALP', null))->toBeNull()
        ->and(MicroStoryCities::placeId('XXX', 'aleppo'))->toBeNull();
});

it('lists the stories that have no project in their city, and keeps the ones another city numbered the same', function () {
    $taken = adminProject(['MPE_City' => 1, 'projecttype_id' => 1, 'MPE_Donor' => 1, 'SubCategory_ID' => 1], photos: 0);

    fakeMicro([
        microStory(['project_number' => $taken->MicroProject_ID, 'city_code' => 'HMS']),
        microStory(['project_number' => $taken->MicroProject_ID, 'city_code' => 'DAM']),
        microStory(['project_number' => 800001, 'city_code' => 'HMS']),
    ]);

    $rows = IncomingMicroStoriesQuery::make()->paginate(15, 1);

    expect($rows->pluck('place_id')->all())->toBe([2, 1])
        ->and($rows->pluck('project_number')->all())->toBe([$taken->MicroProject_ID, 800001]);
});

it('keeps a story waiting until its project is funded, and one whose city the site does not know cannot be imported', function () {
    fakeMicro([
        microStory(['is_funded' => 1]),
        microStory(['is_funded' => 0, 'project_state' => 'Accepted']),
        microStory(['is_funded' => 1, 'city_code' => 'ALP', 'governorate' => null]),
    ]);

    $query = IncomingMicroStoriesQuery::make();

    expect($query->counts())->toBe(['all' => 3, 'ready' => 1, 'awaiting' => 1])
        ->and(IncomingMicroStoriesQuery::make()->tab('ready')->paginate(15, 1)->total())->toBe(1)
        ->and(IncomingMicroStoriesQuery::make()->tab('awaiting')->paginate(15, 1)->first()->importable)->toBeFalse();
});

it('narrows the stories by city, by search in Arabic and by the cities of the account', function () {
    fakeMicro([
        microStory(['city_code' => 'HMS', 'project_name_ar' => 'بقالة الأمل']),
        microStory(['city_code' => 'DAM', 'project_name_ar' => 'ورشة النجار']),
        microStory(['city_code' => 'ALP', 'governorate' => 'aleppo', 'project_name_ar' => 'محل خياطة', 'beneficiary_first_name_ar' => 'ليلى']),
    ]);

    $names = fn (IncomingMicroStoriesQuery $query): array => $query->paginate(15, 1)->pluck('project_name_ar')->all();

    expect($names(IncomingMicroStoriesQuery::make()->inCity('2')))->toBe(['ورشة النجار'])
        ->and($names(IncomingMicroStoriesQuery::make()->search('الأمل')))->toBe(['بقالة الأمل'])
        ->and($names(IncomingMicroStoriesQuery::make()->search('ليلى')))->toBe(['محل خياطة'])
        ->and($names(IncomingMicroStoriesQuery::make()->limitedTo([1, 2])))->toBe(['بقالة الأمل', 'ورشة النجار'])
        ->and(IncomingMicroStoriesQuery::make()->limitedTo([1])->search('الأمل')->counts()['all'])->toBe(1)
        ->and(IncomingMicroStoriesQuery::make()->limitedTo([7])->counts()['all'])->toBe(0);
});

it('shows the page to the roles that receive stories, with the stories of their cities only', function () {
    fakeMicro([
        microStory(['city_code' => 'HMS', 'project_name_ar' => 'بقالة الأمل']),
        microStory(['city_code' => 'DAM', 'project_name_ar' => 'ورشة النجار']),
        microStory(['city_code' => 'HMS', 'is_funded' => 0, 'project_name_ar' => 'مخبز البلد']),
    ]);

    $this->actingAs(staff('Admin'))->get('/admin/micro-stories')->assertOk()
        ->assertSee('Stories from the Micro')->assertSee('بقالة الأمل')->assertSee('ورشة النجار')
        ->assertSee('Ready to import')->assertSee('Awaiting funding');

    $this->actingAs(staff('English Editor', [2]))->get('/admin/micro-stories')->assertOk()
        ->assertSee('ورشة النجار')->assertDontSee('بقالة الأمل');

    $this->actingAs(staff('Publisher'))->get('/admin/micro-stories')->assertOk();
});

it('refuses the page to the roles that do not receive stories, and leaves them out of the menu', function () {
    fakeMicro([microStory()]);

    foreach (['Viewer', 'English Checker', 'Photos Editor'] as $role) {
        $this->actingAs(staff($role))->get('/admin/micro-stories')->assertForbidden();
    }

    $labels = fn (string $role): array => collect(Navigation::groups(staff($role)))->flatMap(fn (array $group) => $group['items'])->pluck('label')->all();

    expect($labels('Viewer'))->not->toContain('Micro stories')
        ->and($labels('English Editor'))->toContain('Micro stories');

    auth()->logout();
    $this->get('/admin/micro-stories')->assertRedirect('/login');
});

it('says the Micro cannot be read, on the page, when its connection is not set up', function () {
    config(['database.connections.micro.host' => null]);

    $this->actingAs(staff('Admin'))->get('/admin/micro-stories')->assertOk()
        ->assertSee('The Micro cannot be read')->assertSee('not set up on this server');
});

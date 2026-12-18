<?php

use App\Actions\Admin\ReturnMicroStory;
use App\Exceptions\AdminActionRefused;
use App\Models\Log;
use App\Models\Project;
use App\Queries\MicroReturnQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * Sending an imported story back to the Micro, from the project's page. The keys that need the live lookup
 * rows are not checked inside a test, as in ImportMicroStoryTest.
 */
beforeEach(fn () => DB::statement('SET FOREIGN_KEY_CHECKS=0'));
afterEach(function () {
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
    DB::purge('micro');
});

/** A project that came from the Micro (or, with $imported false, one an editor made), online and as it was. */
function microProject(array $attributes = [], bool $imported = true): Project
{
    $project = adminProject(['MPE_City' => 1, 'projecttype_id' => 1, 'MPE_Donor' => 1, 'SubCategory_ID' => 1, 'MPE_Published' => 1, ...$attributes], photos: 0);

    if ($imported) {
        $project->forceFill(['micro_imported_at' => now()->subDay()])->save();
    }

    return $project;
}

function returner(): ReturnMicroStory
{
    return app(ReturnMicroStory::class);
}

it('writes the reason and the time the Micro reads, logs it, and leaves the project as it is', function () {
    $project = microProject();
    $by = staff('English Editor');

    returner()->handle($project, "  The date is wrong.\r\nPlease check it.  ", $by);
    $project->refresh();

    expect($project->micro_return_note)->toBe("The date is wrong.\nPlease check it.")
        ->and($project->micro_return_at->diffInSeconds(now(), true))->toBeLessThan(5)
        ->and((string) $project->MPE_Published)->toBe('1')
        ->and($project->micro_imported_at)->not->toBeNull()
        ->and(Log::query()->where('project_id', $project->id)->where('operation', 'Returned to Micro')->value('current_data'))->toBe("The date is wrong.\nPlease check it.");
});

it('replaces the reason and the time when a story is returned again', function () {
    $project = microProject();
    $by = staff('Publisher');

    returner()->handle($project, 'First reason', $by);
    $this->travel(2)->minutes();
    returner()->handle($project->refresh(), 'Second reason', $by);

    expect($project->refresh()->micro_return_note)->toBe('Second reason')
        ->and(Log::query()->where('project_id', $project->id)->where('operation', 'Returned to Micro')->count())->toBe(2);
});

it('wants a reason, and a project that came from the Micro', function () {
    $by = staff('Admin');
    $imported = microProject();
    $own = microProject(imported: false);

    expect(fn () => returner()->handle($imported, "  \n ", $by))->toThrow(AdminActionRefused::class)
        ->and(fn () => returner()->handle($own, 'Why', $by))->toThrow(AdminActionRefused::class)
        ->and($imported->refresh()->micro_return_at)->toBeNull()
        ->and($own->refresh()->micro_return_at)->toBeNull();
});

it('is for the roles that may, within their own cities', function () {
    $project = microProject();

    foreach (['Viewer', 'English Checker', 'Photos Editor'] as $role) {
        expect(fn () => returner()->handle($project, 'Why', staff($role)))->toThrow(AuthorizationException::class);
    }

    expect(fn () => returner()->handle($project, 'Why', staff('English Editor', [2])))->toThrow(AuthorizationException::class)
        ->and($project->refresh()->micro_return_at)->toBeNull();

    returner()->handle($project, 'Why', staff('English Editor', [1]));

    expect($project->refresh()->micro_return_at)->not->toBeNull();
});

it('sends a story back from the project page, and does not offer it for a project of the site\'s own', function () {
    $project = microProject();

    $page = Livewire::actingAs(staff('English Editor'))->test('pages::admin.projects.show', ['project' => $project])
        ->assertSee('From the Micro')->assertSee('Return to the Micro')
        ->call('returnToMicro')
        ->assertDispatched('admin-alert', fn (string $event, array $params): bool => $params['type'] === 'error' && str_contains($params['message'], 'Write why'));

    expect($project->refresh()->micro_return_at)->toBeNull();

    $page->set('returnNote', 'Fix the name')->call('returnToMicro')
        ->assertDispatched('admin-alert', fn (string $event, array $params): bool => $params['type'] === 'success' && str_contains($params['message'], 'sent back to the Micro'))
        ->assertSet('returnNote', '')
        ->assertSee('Returned, waiting for the Micro')->assertSee('Fix the name');

    $own = microProject(imported: false);
    Livewire::actingAs(staff('English Editor'))->test('pages::admin.projects.show', ['project' => $own])->assertDontSee('From the Micro');
});

it('shows a viewer the return but gives them no way to make one', function () {
    $project = microProject();
    returner()->handle($project, 'Fix the name', staff('Admin'));

    Livewire::actingAs(staff('Viewer'))->test('pages::admin.projects.show', ['project' => $project->refresh()])
        ->assertSee('From the Micro')->assertSee('Fix the name')->assertDontSee('Why is it sent back?')
        ->set('returnNote', 'sneaky')->call('returnToMicro');

    expect($project->refresh()->micro_return_note)->toBe('Fix the name');
});

it('tells a story that the Micro sent again after the return from one that is still waiting', function () {
    $project = microProject(['MicroProject_ID' => 820001]);
    returner()->handle($project, 'Fix it', staff('Admin'));
    $project->refresh();

    fakeMicro([microStory(['project_number' => 820001, 'city_code' => 'HMS', 'sent_at' => $project->micro_return_at->copy()->subHour()->toDateTimeString()])]);
    expect(MicroReturnQuery::sentAgainAt($project))->toBeNull();

    DB::connection('micro')->table('website_story_export')->update(['sent_at' => $project->micro_return_at->copy()->addHour()->toDateTimeString()]);
    expect(MicroReturnQuery::sentAgainAt($project))->not->toBeNull();

    Livewire::actingAs(staff('Admin'))->test('pages::admin.projects.show', ['project' => $project])->assertSee('Edited after the return');
});

it('does not fail the page when the Micro cannot be read', function () {
    $project = microProject();
    returner()->handle($project, 'Fix it', staff('Admin'));
    config(['database.connections.micro.host' => null]);

    expect(MicroReturnQuery::sentAgainAt($project->refresh()))->toBeNull();

    Livewire::actingAs(staff('Admin'))->test('pages::admin.projects.show', ['project' => $project])->assertOk()->assertSee('Returned, waiting for the Micro');
});

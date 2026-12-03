<?php

use App\Models\HopeProject;
use App\Models\HopeProjectMedia;
use Illuminate\Support\Facades\Blade;

/*
 * A programme page must still load when part of what it draws is missing from
 * the database: a programme with no row in hope_projects, or Study Zone with no
 * centre. The missing section is left out; the rest of the page stays.
 */

it('draws no brief for a programme with no row in hope_projects', function () {
    expect(trim(Blade::render('<x-site.project-brief :project="null"/>')))->toBe('');
});

it('draws no spread when there is no centre', function () {
    expect(trim(Blade::render('<x-site.centre-spread :groups="[]" :initial="0" tiles=""/>')))->toBe('');
});

it('still shows a programme page whose brief is missing', function () {
    $briefs = HopeProject::query()->where('what_category_id', 5)->pluck('id');
    HopeProjectMedia::query()->whereIn('project_id', $briefs)->delete();
    HopeProject::query()->whereKey($briefs)->delete();

    $this->get('/projects/disc')
        ->assertOk()
        ->assertDontSee('Project Brief')
        ->assertSee('Essential Programs');
});

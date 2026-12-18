<?php

use App\Actions\Admin\ReturnMicroStory;
use App\Actions\Admin\ReviewMicroChanges;
use App\Enums\AdminCapability;
use App\Enums\ProjectStatus;
use App\Exceptions\AdminActionRefused;
use App\Livewire\Concerns\ManagesContent;
use App\Models\Project;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use App\Queries\AdminAccessQuery;
use App\Queries\AdminProjectQuery;
use App\Exceptions\MicroUnavailable;
use App\Queries\MicroReturnQuery;
use App\Queries\MicroStoryExportQuery;
use App\Support\Admin\MicroChanges;
use Illuminate\Support\Facades\Auth;
use App\Support\Admin\ProjectReadiness;
use App\Support\SafeHtml;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/*
 * /admin/projects/{id}: one micro-project, everything the staff need to judge
 * it: its details and story, its photos, what it still needs before it can go
 * online (the same checks the Publish button enforces) and what was done to it.
 * Replaces legacy's project-view. The buttons are the shared ones.
 *
 * A project that came from the Micro also shows where it came from, and lets the account that may
 * (Admin, Publisher, English Editor, within their cities) send the story back with a reason; the
 * project itself stays as it is. The sync with the Micro only points at what a person has to look at
 * (the story, skills or names edited there, other coordinates, a story open for editing); "Done" says
 * the English Editor has looked at the story and the names.
 */
new #[Layout('layouts::admin', ['title' => 'Micro project'])] class extends Component
{
    use ManagesContent;

    #[Locked]
    public int $projectId;

    /** Why the story is sent back to the Micro. */
    public string $returnNote = '';

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);
        $this->projectId = $project->getKey();
    }

    /** The photos panel changed them: this page's checklist reads them again on its next render. */
    #[On('photos-changed')]
    public function photosChanged(): void {}

    /** Sends the story back to the Micro with the reason typed. */
    public function returnToMicro(ReturnMicroStory $return): void
    {
        $project = Project::query()->findOrFail($this->projectId);

        try {
            $return->handle($project, $this->returnNote, Auth::user());
        } catch (AdminActionRefused $refused) {
            $this->alert($refused->alertKey(), $refused->params, 'error');

            return;
        } catch (AuthorizationException) {
            $this->alert('refusals.micro_gone', [], 'error');

            return;
        }

        $this->returnNote = '';
        $this->alert('micro_returned', ['number' => $project->MicroProject_ID]);
    }

    /** "Done": the story and names edited in the Micro have been looked at. */
    public function reviewMicroChanges(ReviewMicroChanges $review): void
    {
        try {
            $review->handle(Project::query()->findOrFail($this->projectId), Auth::user());
        } catch (AdminActionRefused $refused) {
            $this->alert($refused->alertKey(), $refused->params, 'error');

            return;
        } catch (AuthorizationException) {
            $this->alert('refusals.micro_gone', [], 'error');

            return;
        }

        $this->alert('micro_reviewed');
    }

    /** The project is gone: back to the list, with the alert waiting there. */
    protected function afterDeleted(Model $item): void
    {
        $this->flashAlert('deleted', ['number' => $this->contentKind()->number($item)]);
        $this->redirectRoute('admin.projects.index', navigate: true);
    }

    /**
     * What the Micro says now about an imported project, read once; null when it cannot be read (the
     * page then just leaves it out).
     *
     * @return array{story: ?stdClass, sentAgainAt: ?\Illuminate\Support\Carbon, changes: ?array{texts: bool, names: bool, coordinates: ?array{latitude: string, longitude: string}}}|null
     */
    private function microState(Project $project): ?array
    {
        if (! MicroStoryExportQuery::configured()) {
            return null;
        }

        try {
            $story = MicroStoryExportQuery::forProject($project);
        } catch (MicroUnavailable) {
            return null;
        }

        return [
            'story' => $story,
            'sentAgainAt' => MicroReturnQuery::after($project, $story),
            'changes' => $story ? MicroChanges::of($project, $story) : null,
        ];
    }

    public function with(): array
    {
        $project = AdminProjectQuery::find($this->projectId);

        if ($project === null) {
            $this->flashAlert('gone', type: 'error');
            $this->redirectRoute('admin.projects.index', navigate: true);

            return ['project' => null, 'fromMicro' => false, 'mayReturn' => false, 'sentAgainAt' => null, 'micro' => null, 'mayReview' => false];
        }

        $user = Auth::user();
        $model = $project->micro_imported_at ? Project::query()->find($this->projectId) : null;
        $micro = $model ? $this->microState($model) : null;

        return [
            'fromMicro' => $project->micro_imported_at !== null,
            'mayReturn' => $project->micro_imported_at !== null
                && AdminAccessQuery::can($user, AdminCapability::ReturnMicroStories) && AdminAccessQuery::mayUsePlace($user, (int) $project->city_id),
            'sentAgainAt' => $micro['sentAgainAt'] ?? null,
            'micro' => $micro,
            'mayReview' => $micro !== null && Auth::user()->can('update', $model),
            'project' => $project,
            'status' => ProjectStatus::of($project->published, $project->done, $project->hidden),
            'checks' => ProjectReadiness::checks($project),
            'blocking' => ProjectReadiness::BLOCKING,
            'history' => AdminProjectQuery::history($this->projectId),
        ];
    }
};
?>

<div class="stack">
    @if ($project)
        <x-admin.page-header :title="$project->name" :crumbs="['Dashboard' => route('admin.dashboard'), 'Micro projects' => route('admin.projects.index'), '#'.$project->number => null]">
            <x-slot:actions>
                <a href="{{ route('admin.projects.index') }}" wire:navigate class="btn btn-o"><x-admin.icon name="chev" class="i16" />Back</a>
                @if ($status === ProjectStatus::Online)
                    <a href="/projects/micro-projects?projectDetailsModal={{ $project->id }}" target="_blank" rel="noopener" class="btn btn-o"><x-admin.icon name="ext" />View on the site</a>
                @endif
                <x-admin.content-actions :item="$project" size="" />
            </x-slot:actions>
        </x-admin.page-header>

        <div class="row-s">
            <x-admin.status-pill :status="$status" />
            <span class="muted">{{ $project->kind }} · {{ $project->city }} · {{ $project->category }} / {{ $project->sub_category }}</span>
        </div>

        <div class="cols">
            <div class="stack">
                <x-admin.panel title="Details">
                    <dl class="facts" style="margin: 0">
                        @foreach ([
                            'Project number' => '#'.$project->number,
                            'Beneficiary' => $project->beneficiary,
                            'Year of birth' => $project->birth_year,
                            'Family members' => $project->family_members,
                            'Fund date' => $project->funded ? \Illuminate\Support\Carbon::parse($project->funded)->format('j M Y') : '—',
                            'Donor' => $project->donor ?? '—',
                            'Partner' => $project->partner !== '0' ? $project->partner : '—',
                            'Second partner' => $project->partner2 !== '0' ? $project->partner2 : '—',
                            'Mobile' => $project->mobile !== '0' ? $project->mobile : '—',
                            'Video' => $project->video !== '0' ? $project->video : '—',
                            'Location' => $checks['location'] ? $project->latitude.', '.$project->longitude : 'Not set',
                            'Last published' => $project->published_at ? \Illuminate\Support\Carbon::parse($project->published_at)->format('j M Y') : '—',
                        ] as $label => $value)
                            <div class="fact"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                </x-admin.panel>

                <x-admin.panel title="Suffering and need">
                    <div class="story">{!! SafeHtml::text($project->story) !!}</div>
                    @if (trim((string) $project->skills) !== '')
                        <div class="story" style="border-top: 1px solid var(--line)"><b>Skills and experience.</b> {{ $project->skills }}</div>
                    @endif
                </x-admin.panel>

                <livewire:admin.content-photos kind="project" :item-id="$project->id" :key="'photos-'.$project->id" />
            </div>

            <aside class="stack" aria-label="Status">
                <x-admin.panel title="Ready to go online?">
                    @php $blockers = ProjectReadiness::blockers($project); @endphp
                    <x-slot:toolbar><x-admin.status-pill :tone="$blockers === [] ? 'good' : 'warn'" :label="$blockers === [] ? 'Ready' : count($blockers).' to fix'" /></x-slot:toolbar>
                    <ul class="chk">
                        @foreach ($checks as $key => $met)
                            <li class="{{ $met ? 'ok' : 'no' }}">
                                <span class="m"><x-admin.icon :name="$met ? 'check' : 'warn'" /></span>
                                <span>{{ __('admin.checks.'.$key) }}@if (! in_array($key, $blocking, true)) <span class="faint">(optional)</span>@endif</span>
                            </li>
                        @endforeach
                    </ul>
                </x-admin.panel>

                @if ($fromMicro)
                    <x-admin.panel title="From the Micro">
                        <div style="padding: 16px; display: grid; gap: 12px">
                            <p class="muted" style="margin: 0">Imported {{ \Illuminate\Support\Carbon::parse($project->micro_imported_at)->format('j M Y, H:i') }}.</p>

                            @if ($project->micro_return_at)
                                <div>
                                    <x-admin.status-pill :tone="$sentAgainAt ? 'good' : 'warn'" :label="$sentAgainAt ? 'Edited after the return' : 'Returned, waiting for the Micro'" />
                                    <p style="margin: 8px 0 0; overflow-wrap: anywhere; white-space: pre-line">{{ $project->micro_return_note }}</p>
                                    <p class="faint" style="margin: 4px 0 0; font-size: 12px">
                                        Returned {{ \Illuminate\Support\Carbon::parse($project->micro_return_at)->format('j M Y, H:i') }}@if ($sentAgainAt); sent again {{ $sentAgainAt->format('j M Y, H:i') }}@endif
                                    </p>
                                </div>
                            @endif

                            @if ($micro && $micro['story'] === null)
                                <p class="muted" style="margin: 0"><x-admin.icon name="warn" class="i16" /> The story is open for editing in the Micro right now. Nothing is changed here until it is sent again.</p>
                            @endif

                            @if ($micro['changes']['texts'] ?? false)
                                <div>
                                    <x-admin.status-pill tone="warn" label="Story edited in the Micro" />
                                    <p class="muted" style="margin: 8px 0 4px">The Arabic now reads:</p>
                                    <div dir="rtl" lang="ar" style="white-space: pre-line; overflow-wrap: anywhere">{{ $micro['story']->story_ar }}</div>
                                    @if (trim((string) $micro['story']->skills_ar) !== '')
                                        <div dir="rtl" lang="ar" style="margin-top: 8px; white-space: pre-line; overflow-wrap: anywhere"><b>المهارات.</b> {{ $micro['story']->skills_ar }}</div>
                                    @endif
                                </div>
                            @endif

                            @if ($micro['changes']['names'] ?? false)
                                <div>
                                    <x-admin.status-pill tone="warn" label="Names edited in the Micro" />
                                    <div dir="rtl" lang="ar" style="margin-top: 8px"><b>{{ $micro['story']->project_name_ar }}</b> · {{ \App\Support\Admin\MicroChanges::beneficiary($micro['story']) }}</div>
                                </div>
                            @endif

                            @if ($mayReview && (($micro['changes']['texts'] ?? false) || ($micro['changes']['names'] ?? false)))
                                <div><button type="button" class="btn btn-p" wire:click="reviewMicroChanges" wire:loading.attr="disabled" wire:target="reviewMicroChanges"><x-admin.icon name="check" />Done: the English follows it</button></div>
                            @endif

                            @if ($micro['changes']['coordinates'] ?? null)
                                <p class="muted" style="margin: 0"><x-admin.icon name="pin" class="i16" /> The Micro has other coordinates ({{ $micro['changes']['coordinates']['latitude'] }}, {{ $micro['changes']['coordinates']['longitude'] }}); the site keeps its own.</p>
                            @endif

                            @if ($mayReturn)
                                <form wire:submit="returnToMicro" style="display: grid; gap: 8px">
                                    <x-admin.field label="Why is it sent back?" name="returnNote" required help="The person who wrote the story sees this in the Micro.">
                                        <textarea id="f-returnNote" class="ta" wire:model="returnNote" maxlength="{{ \App\Actions\Admin\ReturnMicroStory::NOTE_MAX }}" rows="4"></textarea>
                                    </x-admin.field>
                                    <div><button type="submit" class="btn btn-o" wire:loading.attr="disabled" wire:target="returnToMicro"><x-admin.icon name="out" />{{ $project->micro_return_at ? 'Return again' : 'Return to the Micro' }}</button></div>
                                </form>
                            @endif
                        </div>
                    </x-admin.panel>
                @endif

                <x-admin.panel title="History">
                    <x-admin.history :entries="$history" />
                </x-admin.panel>
            </aside>
        </div>
    @endif
</div>

<?php

use App\Actions\Admin\ImportMicroStory;
use App\Actions\Admin\SyncMicroStories;
use App\Enums\AdminCapability;
use App\Exceptions\AdminActionRefused;
use App\Exceptions\MicroUnavailable;
use App\Livewire\Concerns\SendsAlerts;
use App\Queries\AdminAccessQuery;
use App\Queries\ContentLookups;
use App\Queries\IncomingMicroStoriesQuery;
use App\Queries\MicroStoryExportQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/*
 * /admin/micro-stories: the stories the Micro's data entry staff have sent that have no project
 * on the site yet, read from the Micro's database (read-only). A story whose project has not been
 * funded yet waits, greyed, since a project of the site is a funded one. Each account sees the
 * stories of its own cities. The Micro writes in Arabic only; the text is shown as it came. When
 * the Micro cannot be reached the page says so and nothing else on the dashboard is affected.
 *
 * A ready story is imported one at a time or several at once (ImportMicroStory): it becomes a project
 * that waits to be translated and published, never an online one. The story is read from the Micro
 * again at the moment of the import, not taken from the page, and every action asks for the permission
 * again. A story that cannot be imported says why; the others of a selection still go in.
 */
new #[Layout('layouts::admin', ['title' => 'Stories from the Micro'])] class extends Component
{
    use SendsAlerts;
    use WithPagination;

    private const PER_PAGE = 15;

    /** The most stories one selection imports: each is a project with its own log rows. */
    private const MOST_AT_ONCE = 50;

    #[Url(history: true, except: '')]
    public string $search = '';

    #[Url(history: true, except: '')]
    public string $city = '';

    #[Url(history: true, except: 'all')]
    public string $tab = 'all';

    public function mount(): void
    {
        $this->authorize('admin.'.AdminCapability::ReceiveMicroStories->value);
        $this->search = mb_substr(trim($this->search), 0, 100);
        $this->tab = in_array($this->tab, IncomingMicroStoriesQuery::TABS, true) ? $this->tab : 'all';
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'city', 'tab'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'city');
        $this->resetPage();
    }

    /** Brings the projects that came from the Micro up to date with it now, as the nightly run does. */
    public function syncNow(SyncMicroStories $sync): void
    {
        $this->authorize('admin.'.AdminCapability::ReceiveMicroStories->value);

        try {
            $summary = $sync->handle();
        } catch (MicroUnavailable $unavailable) {
            $this->alert('refusals.micro_unavailable', ['reason' => $unavailable->getMessage()], 'error');

            return;
        }

        $this->alert('micro_synced', $summary);
    }

    /** Imports one story. */
    public function import(int $id, ImportMicroStory $import): void
    {
        $this->authorize('admin.'.AdminCapability::ReceiveMicroStories->value);

        $done = $this->importStories([$id], $import);

        if ($done['imported'] === 1) {
            $this->alert('micro_imported', ['number' => $done['numbers'][0]]);
        } else {
            $this->alert('refusals.'.$done['refusals'][0]['key'], $done['refusals'][0]['params'], 'error');
        }
    }

    /** Imports the selected stories; the ones that cannot be imported are told apart from the others. @param  list<int|string>  $ids */
    public function importMany(array $ids, ImportMicroStory $import): void
    {
        $this->authorize('admin.'.AdminCapability::ReceiveMicroStories->value);

        $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, self::MOST_AT_ONCE);
        $done = $this->importStories($ids, $import);
        $count = count($ids);

        if ($count === 0) {
            return;
        }

        $first = $done['refusals'] === [] ? '' : __('admin.refusals.'.$done['refusals'][0]['key'], $done['refusals'][0]['params']);

        match (true) {
            $done['imported'] === $count => $this->alert('micro_imported_many.done', ['count' => $count]),
            $done['imported'] === 0 => $this->alert('micro_imported_many.none', ['count' => $count, 'first' => $first], 'error'),
            default => $this->alert('micro_imported_many.partly', ['done' => $done['imported'], 'count' => $count, 'first' => $first], 'warning'),
        };
    }

    /**
     * Imports each story, none stopping the others.
     *
     * @param  list<int>  $ids
     * @return array{imported: int, numbers: list<int>, refusals: list<array{key: string, params: array<string, scalar>}>}
     */
    private function importStories(array $ids, ImportMicroStory $import): array
    {
        $done = ['imported' => 0, 'numbers' => [], 'refusals' => []];

        try {
            $sent = MicroStoryExportQuery::stories()->keyBy('project_id');
        } catch (MicroUnavailable $unavailable) {
            $done['refusals'][] = ['key' => 'micro_unavailable', 'params' => ['reason' => $unavailable->getMessage()]];

            return $done;
        }

        foreach ($ids as $id) {
            $story = $sent->get($id);

            try {
                if ($story === null) {
                    throw new AdminActionRefused('micro_gone');
                }

                $project = $import->handle($story, Auth::user());
                $done['imported']++;
                $done['numbers'][] = $project->MicroProject_ID;
            } catch (AdminActionRefused $refused) {
                $done['refusals'][] = ['key' => $refused->key, 'params' => $refused->params];
            } catch (AuthorizationException) {
                $done['refusals'][] = ['key' => 'micro_gone', 'params' => []];
            }
        }

        return $done;
    }

    public function with(): array
    {
        $this->authorize('admin.'.AdminCapability::ReceiveMicroStories->value);

        $places = AdminAccessQuery::placeIds(Auth::user());
        $cities = ContentLookups::cities($places);
        $base = ['cities' => $cities, 'cityNames' => $cities->pluck('name', 'id'), 'filtered' => $this->search !== '' || $this->city !== '', 'unavailable' => null];

        try {
            $query = IncomingMicroStoriesQuery::make()->limitedTo($places)->search($this->search)->inCity($this->city)->tab($this->tab);

            return $base + ['rows' => $query->paginate(self::PER_PAGE, $this->getPage()), 'counts' => $query->counts()];
        } catch (MicroUnavailable $e) {
            return ['unavailable' => $e->getMessage(), 'rows' => null, 'counts' => ['all' => 0, 'ready' => 0, 'awaiting' => 0]] + $base;
        }
    }
};
?>

<div class="stack">
    <x-admin.page-header title="Stories from the Micro" :count="$unavailable ? null : number_format($counts['all'])" subtitle="Stories the Micro's data entry staff have sent that have no project on the site yet.">
        <x-slot:actions>
            <button type="button" class="btn btn-o" wire:click="syncNow" wire:loading.attr="disabled" wire:target="syncNow" title="Bring the projects that came from the Micro up to date with it, as it is done every night"><x-admin.icon name="up" />Sync now</button>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($unavailable)
        <x-admin.panel>
            <x-admin.empty-state icon="warn" title="The Micro cannot be read">{{ $unavailable }}</x-admin.empty-state>
        </x-admin.panel>
    @else
        <x-admin.panel x-data="{ selected: [] }">
            <x-admin.tabs :tabs="IncomingMicroStoriesQuery::TABS" :counts="$counts" :current="$tab" />

            <x-admin.filter-bar placeholder="Number, project or beneficiary (in Arabic)" :$filtered>
                <x-admin.select-field label="City" name="city" :options="$cities" all="All cities" />
            </x-admin.filter-bar>

            @if ($rows->isEmpty())
                <x-admin.empty-state icon="search" title="No stories">
                    {{ $filtered ? 'Try removing a filter.' : 'Nothing waiting in this tab.' }}
                    @if ($filtered)<div style="margin-top: 14px"><button type="button" class="btn btn-o" wire:click="clearFilters">Clear filters</button></div>@endif
                </x-admin.empty-state>
            @else
                <div class="tbl-wrap">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th style="width: 36px">
                                    @if ($rows->contains('importable', true))
                                        <input type="checkbox" class="cb" aria-label="Select every story that is ready on this page"
                                            x-on:change="selected = $event.target.checked ? @js($rows->where('importable', true)->pluck('project_id')->all()) : []" x-bind:checked="selected.length === {{ $rows->where('importable', true)->count() }}">
                                    @endif
                                </th>
                                <th>No.</th><th>Project</th><th class="hide-s">City</th><th class="hide-m">Category</th><th class="hide-m">Donor</th><th class="hide-m">Funded</th><th class="hide-m">Sent</th><th>Status</th><th style="text-align: end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $story)
                                <tr wire:key="story-{{ $story->project_id }}" @class(['muted' => ! $story->funded]) x-bind:class="{ sel: selected.includes({{ $story->project_id }}) }">
                                    <td>
                                        @if ($story->importable)
                                            <input type="checkbox" class="cb" value="{{ $story->project_id }}" x-model.number="selected" aria-label="Select story #{{ $story->project_number }}">
                                        @endif
                                    </td>
                                    <td class="id">{{ $story->project_number }}</td>
                                    <td>
                                        <div class="nm" dir="rtl" lang="ar">{{ $story->project_name_ar }}</div>
                                        <div class="muted" style="font-size: 12px" dir="rtl" lang="ar">{{ $story->beneficiary }}</div>
                                    </td>
                                    <td class="hide-s">{{ $story->place_id ? ($cityNames[$story->place_id] ?? '—') : '—' }}</td>
                                    <td class="hide-s hide-m" dir="rtl" lang="ar">{{ $story->category_ar }}</td>
                                    <td class="hide-s hide-m" dir="rtl" lang="ar">{{ $story->donor_ar }}</td>
                                    <td class="hide-s hide-m tnum">{{ $story->funded_on ? \Illuminate\Support\Carbon::parse($story->funded_on)->format('j M Y') : '—' }}</td>
                                    <td class="hide-s hide-m tnum">{{ $story->sent_at ? \Illuminate\Support\Carbon::parse($story->sent_at)->format('j M Y') : '—' }}</td>
                                    <td>
                                        @if ($story->place_id === null)
                                            <x-admin.status-pill tone="crit" label="City not recognised" />
                                        @elseif (! $story->funded)
                                            <x-admin.status-pill tone="grey" label="Awaiting funding" />
                                        @else
                                            <x-admin.status-pill tone="good" label="Ready to import" />
                                        @endif
                                    </td>
                                    <td class="acell">
                                        @if ($story->importable)
                                            <button type="button" class="btn btn-o s" wire:click="import({{ $story->project_id }})" wire:loading.attr="disabled" wire:target="import({{ $story->project_id }}), importMany">
                                                <x-admin.icon name="plus" />Import
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <x-admin.pager :paginator="$rows" noun="stories" />

            <div class="bulk" x-bind:class="{ on: selected.length > 0 }" role="region" aria-label="Actions for the selection">
                <b x-text="selected.length + ' selected'"></b><span class="sp"></span>
                <button type="button" class="btn btn-g s" x-on:click="selected = []">Clear</button>
                <button type="button" class="btn btn-p s" wire:loading.attr="disabled" wire:target="import, importMany" x-on:click="$wire.importMany(selected).then(() => selected = [])">
                    <x-admin.icon name="plus" />Import selected
                </button>
            </div>
        </x-admin.panel>
    @endif
</div>

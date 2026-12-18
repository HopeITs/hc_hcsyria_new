<?php

use App\Enums\AdminCapability;
use App\Exceptions\MicroUnavailable;
use App\Queries\AdminAccessQuery;
use App\Queries\ContentLookups;
use App\Queries\IncomingMicroStoriesQuery;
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
 */
new #[Layout('layouts::admin', ['title' => 'Stories from the Micro'])] class extends Component
{
    use WithPagination;

    private const PER_PAGE = 15;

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
    <x-admin.page-header title="Stories from the Micro" :count="$unavailable ? null : number_format($counts['all'])" subtitle="Stories the Micro's data entry staff have sent that have no project on the site yet." />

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
                            <tr><th>No.</th><th>Project</th><th class="hide-s">City</th><th class="hide-m">Category</th><th class="hide-m">Donor</th><th class="hide-m">Funded</th><th class="hide-m">Sent</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $story)
                                <tr wire:key="story-{{ $story->project_id }}" @class(['muted' => ! $story->funded])>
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
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <x-admin.pager :paginator="$rows" noun="stories" />
        </x-admin.panel>
    @endif
</div>

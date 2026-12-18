<?php

namespace App\Queries;

use App\Exceptions\MicroUnavailable;
use App\Models\Project;
use App\Support\Admin\MicroStoryCities;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use stdClass;

/*
 * /admin/micro-stories: the stories the Micro has sent that have no project on
 * the site yet. A story has a project once one has its number (MicroProject_ID)
 * in its city (MPE_City); the number alone is not enough, since each city
 * numbers its own projects.
 *
 * Each story carries the site's city (place_id; null when the Micro's code or
 * governorate is not one the site knows), the beneficiary's three names as one,
 * and whether it can be imported: a project of the site is a funded one, so a
 * story whose project has not been funded yet waits.
 *
 * Filters and counts are done here over the rows the Micro sent, which are
 * few (the stories not imported yet), not in SQL: the rows live in another
 * database than the projects they are matched against.
 */
final class IncomingMicroStoriesQuery
{
    public const TABS = ['all', 'ready', 'awaiting'];

    private string $search = '';

    private ?int $place = null;

    private string $tab = 'all';

    /** @var list<int>|null */
    private ?array $limit = null;

    /** @var Collection<int, stdClass>|null */
    private ?Collection $stories = null;

    public static function make(): self
    {
        return new self;
    }

    /**
     * Only the stories of these cities (an account's own); one with no known city only for an account with every city.
     *
     * @param  list<int>|null  $placeIds
     */
    public function limitedTo(?array $placeIds): self
    {
        $this->limit = $placeIds;

        return $this;
    }

    public function search(string $search): self
    {
        $this->search = mb_strtolower(trim($search));

        return $this;
    }

    public function inCity(string $placeId): self
    {
        $this->place = ctype_digit($placeId) ? (int) $placeId : null;

        return $this;
    }

    public function tab(string $tab): self
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'all';

        return $this;
    }

    /**
     * One count per tab, with the search and the city applied.
     *
     * @return array{all: int, ready: int, awaiting: int}
     *
     * @throws MicroUnavailable
     */
    public function counts(): array
    {
        $rows = $this->filtered();

        return [
            'all' => $rows->count(),
            'ready' => $rows->filter(fn (stdClass $story): bool => $story->importable)->count(),
            'awaiting' => $rows->filter(fn (stdClass $story): bool => ! $story->funded)->count(),
        ];
    }

    /**
     * @return LengthAwarePaginator<int, stdClass>
     *
     * @throws MicroUnavailable
     */
    public function paginate(int $perPage, int $page): LengthAwarePaginator
    {
        $rows = $this->filtered()->filter(fn (stdClass $story): bool => match ($this->tab) {
            'ready' => $story->importable,
            'awaiting' => ! $story->funded,
            default => true,
        })->values();

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    /**
     * The stories of the account's cities, narrowed by the search and the city.
     *
     * @return Collection<int, stdClass>
     */
    private function filtered(): Collection
    {
        return $this->all()->filter(function (stdClass $story): bool {
            if ($this->limit !== null && ! in_array($story->place_id, $this->limit, true)) {
                return false;
            }

            if ($this->place !== null && $story->place_id !== $this->place) {
                return false;
            }

            return $this->search === '' || str_contains($story->haystack, $this->search);
        })->values();
    }

    /**
     * Every sent story with no project yet, annotated.
     *
     * @return Collection<int, stdClass>
     */
    private function all(): Collection
    {
        if ($this->stories !== null) {
            return $this->stories;
        }

        $sent = MicroStoryExportQuery::stories();

        $taken = Project::query()->whereIn('MicroProject_ID', $sent->pluck('project_number')->filter()->map(fn ($number): int => (int) $number)->all())
            ->get(['MicroProject_ID', 'MPE_City'])
            ->map(fn (Project $project): string => $project->MicroProject_ID.'-'.$project->MPE_City)
            ->all();

        return $this->stories = $sent
            ->each(function (stdClass $story): void {
                $story->place_id = MicroStoryCities::placeId($story->city_code, $story->governorate);
                $story->beneficiary = trim(implode(' ', array_filter([$story->beneficiary_first_name_ar, $story->beneficiary_father_name_ar, $story->beneficiary_last_name_ar])));
                $story->funded = (int) $story->is_funded === 1;
                $story->importable = $story->funded && $story->place_id !== null;
                $story->haystack = mb_strtolower($story->project_number.' '.$story->project_name_ar.' '.$story->beneficiary);
            })
            ->reject(fn (stdClass $story): bool => $story->place_id !== null && in_array((int) $story->project_number.'-'.$story->place_id, $taken, true))
            ->values();
    }
}

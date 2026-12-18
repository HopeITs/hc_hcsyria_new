<?php

namespace App\Queries;

use App\Exceptions\MicroUnavailable;
use App\Models\Project;
use App\Support\Admin\MicroStoryCities;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use stdClass;
use Throwable;

/*
 * The stories the Micro programme's data entry staff have sent, read from its
 * view website_story_export (config/database.php, 'micro'): one row per story
 * in the state "sent", in Arabic only. The connection is read-only and holds
 * SELECT on that view alone; nothing is ever written through it. The view
 * carries no national number, mobile or address.
 *
 * An unset, unreachable or broken Micro database throws MicroUnavailable with
 * a message the page can show as it is, and logs the cause, so the page answers
 * with a clear message instead of a 500.
 */
final class MicroStoryExportQuery
{
    private const VIEW = 'website_story_export';

    /** The cities the view names, by the code it uses. */
    public const CITY_CODES = ['ALP', 'DAM', 'HMS', 'LAT', 'WAD'];

    /** Every column read, so a column added to the view later never reaches a page unasked. */
    private const COLUMNS = [
        'project_id', 'city_code', 'project_number', 'governorate', 'project_name_ar',
        'beneficiary_first_name_ar', 'beneficiary_father_name_ar', 'beneficiary_last_name_ar',
        'birth_year', 'family_members', 'category_ar', 'category_en', 'donor_ar', 'donor_en',
        'project_state', 'is_funded', 'funded_on', 'story_ar', 'skills_ar',
        'latitude', 'longitude', 'sent_at', 'updated_at',
    ];

    /** Whether this host has the Micro connection set up at all. */
    public static function configured(): bool
    {
        $connection = config('database.connections.micro');

        return filled($connection['host'] ?? null) && filled($connection['database'] ?? null);
    }

    /**
     * The sent stories, oldest first, optionally of one city.
     *
     * @param  string|null  $cityCode  one of CITY_CODES; any other text is no city
     * @return Collection<int, stdClass>
     *
     * @throws MicroUnavailable
     */
    public static function stories(?string $cityCode = null): Collection
    {
        if (! self::configured()) {
            throw new MicroUnavailable('The Micro database is not set up on this server, so no stories can be received.');
        }

        try {
            return DB::connection('micro')->table(self::VIEW)
                ->select(self::COLUMNS)
                ->when($cityCode !== null, fn ($query) => $query->whereIn('city_code', in_array($cityCode, self::CITY_CODES, true) ? [$cityCode] : []))
                ->orderBy('sent_at')
                ->orderBy('project_id')
                ->get();
        } catch (Throwable $e) {
            Log::warning('Micro stories unavailable: '.$e->getMessage());

            throw new MicroUnavailable('The Micro database cannot be reached right now, so the stories cannot be shown. Try again in a few minutes.', previous: $e);
        }
    }

    /**
     * One sent story, by its id in the Micro; null when it is no longer sent (imported elsewhere,
     * opened again for editing).
     *
     * @throws MicroUnavailable
     */
    public static function find(int $projectId): ?stdClass
    {
        return self::stories()->firstWhere('project_id', $projectId);
    }

    /**
     * The story the Micro has sent for a project of the site (same number, same city); null when it has
     * sent none, which is also the case while the story is open for editing in the Micro.
     *
     * @throws MicroUnavailable
     */
    public static function forProject(Project $project): ?stdClass
    {
        return self::stories()->first(fn (stdClass $story): bool => (int) $story->project_number === (int) $project->MicroProject_ID
            && MicroStoryCities::placeId($story->city_code, $story->governorate) === (int) $project->MPE_City);
    }
}

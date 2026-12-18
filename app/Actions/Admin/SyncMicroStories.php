<?php

namespace App\Actions\Admin;

use App\Exceptions\AdminActionRefused;
use App\Exceptions\MicroUnavailable;
use App\Models\Project;
use App\Queries\MicroStoryExportQuery;
use App\Support\Admin\MicroChanges;
use App\Support\Admin\MicroStoryCities;
use App\Support\Admin\MicroStoryMatches;
use Illuminate\Support\Facades\DB;
use stdClass;

/*
 * Keeps the projects that came from the Micro in step with it, once a night and when someone asks
 * ("Sync now"). Each project that was imported is looked up in the Micro's view; what it finds is
 * handled by what kind of information it is:
 *
 *  - Facts (the year of birth, the number in the family, the donor, the type and sub-category, the
 *    fund date) are updated by themselves, even when the project is online, and each change is written to
 *    the activity log with the old and the new value and "from Micro". A fact the Micro leaves empty
 *    never empties the site's; a donor or category the table has no match for is left as it is.
 *  - The map place is filled when the site has none. A place the site has is never replaced.
 *  - The story, the skills and the names are never written over (they are translated); they are only
 *    counted here, and pointed at on the project's page (MicroChanges).
 *  - A project the Micro does not send now (its story is open for editing there) is left alone.
 */
class SyncMicroStories
{
    public function __construct(private readonly WriteActivityLog $log) {}

    /**
     * @return array{checked: int, updated: int, facts: int, texts: int, names: int, coordinates: int, open: int, unmatched: int}
     *
     * @throws MicroUnavailable
     */
    public function handle(): array
    {
        $sent = MicroStoryExportQuery::stories();
        $byProject = [];

        foreach ($sent as $story) {
            $place = MicroStoryCities::placeId($story->city_code, $story->governorate);

            if ($place !== null) {
                $byProject[(int) $story->project_number.'-'.$place] = $story;
            }
        }

        $summary = ['checked' => 0, 'updated' => 0, 'facts' => 0, 'texts' => 0, 'names' => 0, 'coordinates' => 0, 'open' => 0, 'unmatched' => 0];

        foreach (Project::query()->whereNotNull('micro_imported_at')->orderBy('id')->get() as $project) {
            $summary['checked']++;
            $story = $byProject[(int) $project->MicroProject_ID.'-'.(int) $project->MPE_City] ?? null;

            if ($story === null) {
                $summary['open']++;

                continue;
            }

            $changes = MicroChanges::of($project, $story);
            $summary['texts'] += $changes['texts'] ? 1 : 0;
            $summary['names'] += $changes['names'] ? 1 : 0;
            $summary['coordinates'] += $changes['coordinates'] !== null ? 1 : 0;

            [$written, $unmatched] = DB::transaction(fn (): array => $this->updateFacts($project, $story));
            $summary['unmatched'] += $unmatched ? 1 : 0;
            $summary['facts'] += $written;
            $summary['updated'] += $written > 0 ? 1 : 0;
        }

        return $summary;
    }

    /**
     * Writes the facts that differ; returns how many, and whether the donor or category had no match.
     *
     * @return array{int, bool}
     */
    private function updateFacts(Project $project, stdClass $story): array
    {
        $changes = [];
        $unmatched = false;

        if (preg_match('/^\d{4}$/', (string) $story->birth_year) && (int) $story->birth_year >= 1900 && (int) $story->birth_year <= now()->year) {
            $changes[] = ['DOB', 'DOB Edited', (int) $story->birth_year];
        }

        if (ctype_digit((string) $story->family_members)) {
            $changes[] = ['FamilyMembers', 'Family Members Edited', (int) $story->family_members];
        }

        if ($story->funded_on && strtotime((string) $story->funded_on) !== false) {
            $changes[] = ['MPE_FundedDate', 'Funded Date Edited', date('Y-m-d', (int) strtotime((string) $story->funded_on))];
        }

        try {
            $match = MicroStoryMatches::for($story);
            $changes[] = ['MPE_Donor', 'Donor Edited', $match['donor']];
            $changes[] = ['projecttype_id', 'Project Type Edited', $match['type']];
            $changes[] = ['SubCategory_ID', 'Project Sub Type Edited', $match['sub_category']];
        } catch (AdminActionRefused) {
            $unmatched = true;
        }

        $latitude = MicroChanges::coordinate($story->latitude, 90);
        $longitude = MicroChanges::coordinate($story->longitude, 180);

        if ($latitude !== null && $longitude !== null && ! MicroChanges::hasPlace($project)) {
            $changes[] = ['latitude', 'Location Latitude Edited', $latitude];
            $changes[] = ['longtitude', 'Location Longtitude Edited', $longitude];
        }

        $written = 0;

        foreach ($changes as [$column, $operation, $new]) {
            $old = $project->getAttribute($column);
            $oldText = $old instanceof \DateTimeInterface ? $old->format('Y-m-d') : (string) $old;

            if ($oldText === (string) $new) {
                continue;
            }

            $project->setAttribute($column, $new);
            $this->log->fromMicro($project->getKey(), $operation, $oldText, $new);
            $written++;
        }

        if ($written > 0) {
            $project->save();
        }

        return [$written, $unmatched];
    }
}

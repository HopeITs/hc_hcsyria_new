<?php

namespace App\Queries;

use App\Exceptions\MicroUnavailable;
use App\Models\Project;
use App\Support\Admin\MicroStoryCities;
use Illuminate\Support\Carbon;

/*
 * Whether the Micro has sent a returned story again. A returned story is edited there and sent
 * once more; its sent date is then later than the return (micro_return_at). It is matched to its
 * project by number and city, as any story is. An unreadable Micro answers null: this is a
 * hint on a project's page, not a reason to fail the page.
 */
final class MicroReturnQuery
{
    /** When the Micro sent the story again after it was returned, or null when it has not (or cannot be told). */
    public static function sentAgainAt(Project $project): ?Carbon
    {
        if ($project->micro_return_at === null || ! MicroStoryExportQuery::configured()) {
            return null;
        }

        try {
            $story = MicroStoryExportQuery::stories()->first(fn ($story): bool => (int) $story->project_number === (int) $project->MicroProject_ID
                && MicroStoryCities::placeId($story->city_code, $story->governorate) === (int) $project->MPE_City);
        } catch (MicroUnavailable) {
            return null;
        }

        $sent = $story?->sent_at ? Carbon::parse($story->sent_at) : null;

        return $sent !== null && $sent->greaterThan($project->micro_return_at) ? $sent : null;
    }
}

<?php

namespace App\Queries;

use App\Exceptions\MicroUnavailable;
use App\Models\Project;
use Illuminate\Support\Carbon;
use stdClass;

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
            return self::after($project, MicroStoryExportQuery::forProject($project));
        } catch (MicroUnavailable) {
            return null;
        }
    }

    /** The same, for a story already read: the Micro's story for the project, or null when it sent none. */
    public static function after(Project $project, ?stdClass $story): ?Carbon
    {
        $sent = $story?->sent_at ? Carbon::parse($story->sent_at) : null;

        return $project->micro_return_at !== null && $sent !== null && $sent->greaterThan($project->micro_return_at) ? $sent : null;
    }
}

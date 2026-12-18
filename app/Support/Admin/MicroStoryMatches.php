<?php

namespace App\Support\Admin;

use App\Exceptions\AdminActionRefused;
use App\Queries\ContentLookups;
use stdClass;

/*
 * The donor, the project type and the sub-category of the site that a story from the Micro stands for,
 * by the table the team keeps by hand (config/micro_story_mapping.php, keyed by the Micro's English names).
 * Nothing is guessed: a name that is not in the table, or whose row is no longer on the site, is refused
 * with the reason. Used by the import and by the sync, so both read the table the same way.
 */
final class MicroStoryMatches
{
    /**
     * @return array{donor: int, type: int, sub_category: int}
     *
     * @throws AdminActionRefused
     */
    public static function for(stdClass $story): array
    {
        $number = (int) $story->project_number;
        $donor = trim((string) $story->donor_en);
        $category = trim((string) $story->category_en);

        // The whole table, not a dotted key: a name may have a dot in it.
        $donorId = (config('micro_story_mapping.donors') ?? [])[$donor] ?? null;
        $match = (config('micro_story_mapping.categories') ?? [])[$category] ?? null;

        if (! is_int($donorId)) {
            throw new AdminActionRefused('micro_donor_unmatched', ['number' => $number, 'name' => $donor]);
        }

        if (! is_array($match) || ! is_int($match['type'] ?? null) || ! is_int($match['sub_category'] ?? null)) {
            throw new AdminActionRefused('micro_category_unmatched', ['number' => $number, 'name' => $category]);
        }

        if (! ContentLookups::donors()->contains('id', $donorId)
            || ! ContentLookups::types()->contains('id', $match['type'])
            || ! ContentLookups::subCategories()->contains('id', $match['sub_category'])) {
            throw new AdminActionRefused('micro_match_missing', ['number' => $number]);
        }

        return ['donor' => $donorId, 'type' => $match['type'], 'sub_category' => $match['sub_category']];
    }
}

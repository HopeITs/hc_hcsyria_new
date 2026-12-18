<?php

namespace App\Support\Admin;

use App\Models\Project;
use stdClass;

/*
 * What the Micro now says about an imported project that a person has to look at, as against what the
 * project remembers of the story when it was imported or last reviewed. Nothing here is written: the
 * story and skills, and the names, are translated on the site, so a change of them is only pointed at
 * (by fingerprint, micro_text_hash and micro_names_hash) and the English Editor reviews it. A
 * fingerprint the project does not have (an import from before it existed) points at nothing.
 *
 * The coordinates are another matter: an empty place on the site is filled by the sync; a place the site
 * has and the Micro does not agree with is pointed at, as an editor may have corrected it.
 */
final class MicroChanges
{
    /** Two map points closer than this (in degrees, about a metre) are the same point. */
    private const SAME_POINT = 0.00001;

    /** @return array{texts: bool, names: bool, coordinates: ?array{latitude: string, longitude: string}} */
    public static function of(Project $project, stdClass $story): array
    {
        return [
            'texts' => $project->micro_text_hash !== null
                && $project->micro_text_hash !== MicroStoryText::fingerprint($story->story_ar, $story->skills_ar),
            'names' => $project->micro_names_hash !== null
                && $project->micro_names_hash !== MicroStoryText::namesFingerprint($story->project_name_ar, self::beneficiary($story)),
            'coordinates' => self::coordinatesThatDiffer($project, $story),
        ];
    }

    /** The beneficiary's three names as one. */
    public static function beneficiary(stdClass $story): string
    {
        return trim(implode(' ', array_filter([$story->beneficiary_first_name_ar, $story->beneficiary_father_name_ar, $story->beneficiary_last_name_ar])));
    }

    /** A map coordinate the Micro sent, or null when it is missing, not a number, zero or off the earth. */
    public static function coordinate(mixed $value, int $limit): ?string
    {
        $text = trim((string) $value);

        return is_numeric($text) && abs((float) $text) <= $limit && (float) $text !== 0.0 ? $text : null;
    }

    /** Whether the site holds a place: the columns hold text, and '0' and '' are none. */
    public static function hasPlace(Project $project): bool
    {
        return (float) $project->latitude !== 0.0 && (float) $project->longtitude !== 0.0;
    }

    /** @return array{latitude: string, longitude: string}|null */
    private static function coordinatesThatDiffer(Project $project, stdClass $story): ?array
    {
        $latitude = self::coordinate($story->latitude, 90);
        $longitude = self::coordinate($story->longitude, 180);

        if ($latitude === null || $longitude === null || ! self::hasPlace($project)) {
            return null;
        }

        $same = abs((float) $project->latitude - (float) $latitude) < self::SAME_POINT
            && abs((float) $project->longtitude - (float) $longitude) < self::SAME_POINT;

        return $same ? null : ['latitude' => $latitude, 'longitude' => $longitude];
    }
}

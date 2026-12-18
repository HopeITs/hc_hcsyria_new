<?php

namespace App\Actions\Admin;

use App\Enums\AdminCapability;
use App\Exceptions\AdminActionRefused;
use App\Models\Project;
use App\Models\User;
use App\Queries\AdminAccessQuery;
use App\Queries\ContentLookups;
use App\Support\Admin\MicroStoryCities;
use App\Support\Admin\MicroStoryText;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use stdClass;

/*
 * Makes a project of the site from a story the Micro sent (a row of its view
 * website_story_export). The project is made the way an editor's New project is
 * (SaveProject): funded, waiting to be published, English not checked. An import
 * never publishes. What differs:
 *
 *  - The Arabic is kept where the English goes: the name, the story and the skills go into the English text
 *    as they came, for the English Editor to translate; the beneficiary's three names are one name.
 *  - The mobile number stays "0": the Micro does not send one.
 *  - The project remembers when it was imported and a fingerprint of the two texts (micro_imported_at,
 *    micro_text_hash), so a later edit in the Micro can be told apart.
 *
 * Nothing is guessed: a donor or a category with no match in config/micro_story_mapping.php, a story whose
 * project has not been funded, or a city the site does not know stops the import with a reason, and
 * nothing is written (one transaction).
 */
class ImportMicroStory
{
    public function __construct(private readonly SaveProject $save, private readonly WriteActivityLog $log) {}

    /**
     * @param  stdClass  $story  a row of MicroStoryExportQuery
     *
     * @throws AdminActionRefused
     * @throws AuthorizationException
     */
    public function handle(stdClass $story, User $by): Project
    {
        $number = (int) $story->project_number;
        $placeId = MicroStoryCities::placeId($story->city_code, $story->governorate);

        if ($placeId === null) {
            throw new AdminActionRefused('micro_city_unknown', ['number' => $number]);
        }

        if (! AdminAccessQuery::can($by, AdminCapability::ReceiveMicroStories) || ! AdminAccessQuery::mayUsePlace($by, $placeId)) {
            throw new AuthorizationException;
        }

        if ((int) $story->is_funded !== 1) {
            throw new AdminActionRefused('micro_not_funded', ['number' => $number]);
        }

        [$donorId, $kindId, $subCategoryId] = $this->matches($story, $number);

        return DB::transaction(function () use ($story, $by, $number, $placeId, $donorId, $kindId, $subCategoryId): Project {
            $project = $this->save->handle([
                'number' => $number,
                'city_id' => $placeId,
                'kind_id' => $kindId,
                'sub_category_id' => $subCategoryId,
                'name' => mb_substr(trim((string) $story->project_name_ar), 0, 200),
                'beneficiary' => mb_substr(trim(implode(' ', array_filter([$story->beneficiary_first_name_ar, $story->beneficiary_father_name_ar, $story->beneficiary_last_name_ar]))), 0, 200),
                'birth_year' => $this->birthYear($story->birth_year),
                'family_members' => ctype_digit((string) $story->family_members) ? (int) $story->family_members : 0,
                'skills' => trim((string) $story->skills_ar),
                'story' => MicroStoryText::story($story->story_ar),
                'partner' => null,
                'partner2' => null,
                'funded' => $story->funded_on ? substr((string) $story->funded_on, 0, 10) : null,
                'donor_id' => $donorId,
                'mobile' => null,
                'video' => null,
                'latitude' => $this->coordinate($story->latitude, 90),
                'longitude' => $this->coordinate($story->longitude, 180),
            ], $by);

            $project->forceFill([
                'micro_imported_at' => now(),
                'micro_text_hash' => MicroStoryText::fingerprint($story->story_ar, $story->skills_ar),
            ])->save();

            $this->log->project($by, $project->getKey(), 'Imported from Micro');

            return $project;
        });
    }

    /**
     * The donor, the type and the sub-category the table matches to the story's.
     *
     * @return array{int, int, int}
     *
     * @throws AdminActionRefused
     */
    private function matches(stdClass $story, int $number): array
    {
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

        return [$donorId, $match['type'], $match['sub_category']];
    }

    /** The year of birth, or 0 when the Micro sent none or one that cannot be. */
    private function birthYear(mixed $year): int
    {
        return preg_match('/^\d{4}$/', (string) $year) && (int) $year >= 1900 && (int) $year <= now()->year ? (int) $year : 0;
    }

    /** A map coordinate, or null (stored as "0") when it is missing, not a number, or off the earth. */
    private function coordinate(mixed $value, int $limit): ?string
    {
        $text = trim((string) $value);

        return is_numeric($text) && abs((float) $text) <= $limit && (float) $text !== 0.0 ? $text : null;
    }
}

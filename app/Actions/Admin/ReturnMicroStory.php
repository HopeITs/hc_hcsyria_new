<?php

namespace App\Actions\Admin;

use App\Enums\AdminCapability;
use App\Exceptions\AdminActionRefused;
use App\Models\Project;
use App\Models\User;
use App\Queries\AdminAccessQuery;
use Illuminate\Auth\Access\AuthorizationException;

/*
 * Sends a project's story back to the Micro, with the reason. The Micro reads
 * micro_return_note and micro_return_at from this project, within about five
 * minutes, marks the story "returned" and shows the person who wrote it a card
 * with the note; when they send it again, its sent date is later than the
 * return. Nothing is deleted here: the project stays on the site as it is,
 * hidden or online, and the editor decides what becomes of it.
 *
 * Only a project that came from the Micro (micro_imported_at) can be returned.
 * The reason is required. Returning again replaces the reason and the time.
 */
class ReturnMicroStory
{
    /** The reason's length: it is shown on a card in the Micro. */
    public const NOTE_MAX = 1000;

    public function __construct(private readonly WriteActivityLog $log) {}

    /**
     * @throws AdminActionRefused
     * @throws AuthorizationException
     */
    public function handle(Project $project, string $note, User $by): Project
    {
        if (! AdminAccessQuery::can($by, AdminCapability::ReturnMicroStories) || ! AdminAccessQuery::mayUsePlace($by, (int) $project->MPE_City)) {
            throw new AuthorizationException;
        }

        if ($project->micro_imported_at === null) {
            throw new AdminActionRefused('micro_return_not_micro', ['number' => $project->MicroProject_ID]);
        }

        $note = trim(str_replace(["\r\n", "\r"], "\n", $note));

        if ($note === '') {
            throw new AdminActionRefused('micro_return_note_needed');
        }

        $note = mb_substr($note, 0, self::NOTE_MAX);

        $project->forceFill(['micro_return_note' => $note, 'micro_return_at' => now()])->save();
        $this->log->project($by, $project->getKey(), 'Returned to Micro', null, $note);

        return $project;
    }
}

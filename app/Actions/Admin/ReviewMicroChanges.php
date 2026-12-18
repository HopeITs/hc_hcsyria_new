<?php

namespace App\Actions\Admin;

use App\Exceptions\AdminActionRefused;
use App\Models\Project;
use App\Models\User;
use App\Queries\MicroStoryExportQuery;
use App\Support\Admin\MicroChanges;
use App\Support\Admin\MicroStoryText;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/*
 * The English Editor's "Done" on a story that was edited in the Micro: the translation now follows the
 * Micro's text, so the project takes the Micro's story, skills and names as the new reference
 * (micro_text_hash, micro_names_hash) and stops pointing at them. The English itself is edited as
 * any project's is; this only says it has been looked at. Needs the right to edit the project.
 */
class ReviewMicroChanges
{
    public function __construct(private readonly WriteActivityLog $log) {}

    /**
     * @throws AdminActionRefused
     * @throws AuthorizationException
     */
    public function handle(Project $project, User $by): Project
    {
        Gate::forUser($by)->authorize('update', $project);

        $story = MicroStoryExportQuery::forProject($project);

        if ($story === null) {
            throw new AdminActionRefused('micro_gone');
        }

        $project->forceFill([
            'micro_text_hash' => MicroStoryText::fingerprint($story->story_ar, $story->skills_ar),
            'micro_names_hash' => MicroStoryText::namesFingerprint($story->project_name_ar, MicroChanges::beneficiary($story)),
        ])->save();

        $this->log->project($by, $project->getKey(), 'Micro changes reviewed');

        return $project;
    }
}

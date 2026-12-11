<?php

namespace App\Http\Controllers;

use App\Queries\TeamMemberQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/*
 * One person's card, the page the QR code on their printed business card
 * opens: /team/{id}, /homs/hope/team/{id}, /projects/disc/team/{id}, ...
 * Ported from new/public/team.blade.php and PublicController::show_team(),
 * show_homs_hope_team(), show_damascus_hope_team(), show_latakia_hope_team(),
 * studyzone_team(), disc_team(), children_team() and leap_team() at legacy
 * commit 6d45ef9: eight copies of one lookup, told apart only by the team
 * they search (the route's `groups`, in the order legacy tried them).
 *
 * The {id} is the person's e-mail name, without @hcsyria.org. People who have
 * left are shown too, with the date they left, since their cards are still
 * out there. An unknown name is sent to the home page, as in legacy.
 *
 * Not ported: the French position, the unused Edition lookup, and the dozen
 * stylesheets and scripts the page loaded for nothing it drew.
 */
final class ShowTeamCard
{
    public function __invoke(Request $request, string $id): View|RedirectResponse
    {
        /** @var list<string> $groups */
        $groups = (array) $request->route('groups');

        foreach ($groups as $group) {
            $profile = TeamMemberQuery::make()->inGroup($group)->includingFormer()->withEmail($id)->first();

            if ($profile !== null) {
                return view('qr.team-member', ['profile' => $profile]);
            }
        }

        return redirect('/home');
    }
}

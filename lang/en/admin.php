<?php

/*
 * Every word the staff dashboard says that is not drawn by a page itself: the
 * alert messages (toasts), the reasons an action is refused, and the labels the
 * shared components share. One place, so a message is worded once.
 *
 * Alerts are sent with App\Livewire\Concerns\SendsAlerts::alert('key', [...]),
 * which looks the key up under 'alerts'.
 */
return [
    'alerts' => [
        // Moving a project between states (ChangeContentState).
        'state' => [
            'publish' => ':Noun #:number is online.',
            'unpublish' => ':Noun #:number is offline and waits to be published.',
            'hide' => ':Noun #:number is hidden.',
            'unhide' => ':Noun #:number is back in the pending list.',
            'check-english' => 'English of :noun #:number is marked as checked.',
        ],
        'state_many' => [
            'done' => ':count :nouns updated.',
            'partly' => ':done of :count :nouns updated; :skipped could not be (not allowed, or not ready).',
            'none' => 'None of the :count :nouns could be updated.',
        ],
        'saved' => ':Noun #:number saved.',
        'micro_reviewed' => 'Marked as looked at: the English follows the Micro\'s text now.',
        'micro_synced' => ':checked imported projects checked, :updated updated (:facts facts changed); :texts with an edited story, :names with edited names, :open open for editing in the Micro.',
        'micro_returned' => 'Story #:number is sent back to the Micro. The person who wrote it will see why within a few minutes.',
        'micro_imported' => 'Story #:number is now a project. It waits to be translated and published.',
        'micro_imported_many' => [
            'done' => ':count stories are now projects. They wait to be translated and published.',
            'partly' => ':done of :count stories imported; the others were not (:first).',
            'none' => 'None of the :count stories could be imported (:first).',
        ],
        'created' => ':Noun #:number created. It waits to be published.',
        'deleted' => ':Noun #:number deleted.',
        // Photos (ManageProjectPhotos).
        'photos' => [
            'added' => ':count photo added to :noun #:number.|:count photos added to :noun #:number.',
            'added_offline' => ':count photo added to :noun #:number. It went back to the pending list because its photos changed.|:count photos added to :noun #:number. It went back to the pending list because its photos changed.',
            'removed' => 'Photo removed from :noun #:number.',
            'removed_offline' => 'Photo removed from :noun #:number. It went back to the pending list because its photos changed.',
            'rejected' => 'Not saved: :reason',
            'unavailable' => 'Photos cannot be processed on this server: the GD image extension is not enabled.',
        ],
        'logo' => [
            'saved' => 'Logo saved for initiative #:number.',
            'removed' => 'Logo removed from initiative #:number.',
        ],
        'pairs' => [
            'added' => 'Before and after pair added to initiative #:number.',
            'removed' => 'Before and after pair removed from initiative #:number.',
        ],
        'testimonies' => [
            'created' => 'Testimony added to initiative #:number.',
            'saved' => 'Testimony saved.',
            'deleted' => 'Testimony removed from initiative #:number.',
        ],
        'news_pictures' => [
            'saved' => ':label saved for news #:number.',
            'removed' => ':label removed from news #:number.',
            'priority' => 'News #:number is now :priority.',
        ],
        'tags' => [
            'created' => 'Tag “:name” created.',
            'renamed' => 'Tag renamed to “:name”.',
            'deleted' => 'Tag “:name” deleted and taken off its news items.',
        ],
        'editions' => [
            'created' => 'Edition “:name” created. It is offline until you put it online.',
            'online' => 'Edition “:name” is online.',
            'offline' => 'Edition “:name” is offline.',
            'deleted' => 'Edition “:name” deleted.',
        ],
        'subscribers' => [
            'deleted' => 'Subscriber removed from the list.',
            'gone' => 'That subscriber is no longer on the list.',
        ],
        'users' => [
            'created' => 'User “:name” created.',
            'saved' => 'User “:name” saved.',
            'activated' => 'User “:name” is active again.',
            'deactivated' => 'User “:name” is deactivated and can no longer sign in.',
            'deleted' => 'User “:name” deleted.',
        ],
        'site' => [
            'image' => 'Picture changed. The page shows it now.',
            'video' => 'Film changed. The page shows it now.',
            'text' => 'Text changed. The page shows it now.',
            'reset' => 'Back to the original.',
            'order' => 'New order saved. The page shows it now.',
            'proposed' => 'Sent for the English check. Visitors see it once it is approved.',
            'approved' => 'Approved. The page shows it now.',
            'declined' => 'Rejected. The page keeps its words.',
            'withdrawn' => 'Taken back. The page keeps its words.',
        ],
        'invalid' => 'Some fields need attention. They are marked below.',
        'forbidden' => 'Your role cannot do that.',
        'gone' => 'That :noun no longer exists.',
        'undone' => 'Change undone.',
    ],

    // Why an action is refused (thrown by the actions, shown as an error alert).
    'refusals' => [
        'not_ready' => ':Noun #:number is not ready: :missing.',
        'has_successes' => ':Noun #:number has success stories attached. Remove or reassign them first.',
        'path_too_long' => 'The picture could not be saved: its folder name is too long for the database. Shorten the category name or ask for help.',
        'slot_unknown' => 'That part of the site cannot be changed from here.',
        'video_rejected' => 'That is not an MP4 film, or it is larger than :mb MB.',
        'text_rejected' => 'Write something, and keep it under :max characters.',
        'proposal_gone' => 'That change is no longer waiting: someone already approved or rejected it.',
        'proposals_missing' => 'Changes waiting for the English check are not set up on this database yet.',
        'testimony_gone' => 'That testimony no longer exists.',
        'tag_exists' => 'There is already a tag called “:name”.',
        'edition_exists' => 'There is already an edition called “:name”.',
        'edition_in_use' => 'Edition “:name” belongs to :count news items. Take it off them first.',
        'duplicate' => 'There is already a project #:number in :city.',
        'micro_unavailable' => ':reason',
        'micro_return_not_micro' => 'Project #:number did not come from the Micro, so there is nowhere to send it back to.',
        'micro_return_note_needed' => 'Write why the story is sent back, so the Micro can tell the person who wrote it.',
        'micro_gone' => 'That story is no longer waiting in the Micro: it was imported, opened again for editing, or taken away.',
        'micro_city_unknown' => 'Story #:number is not imported: the site does not know its city.',
        'micro_not_funded' => 'Story #:number is not imported: its project has not been funded yet.',
        'micro_donor_unmatched' => 'Story #:number is not imported: the donor “:name” has no match on the site yet. Ask whoever keeps the matching table to add it.',
        'micro_category_unmatched' => 'Story #:number is not imported: the category “:name” has no match on the site yet. Ask whoever keeps the matching table to add it.',
        'micro_match_missing' => 'Story #:number is not imported: the donor or category the table matches it to is no longer on the site. Ask whoever keeps the matching table to correct it.',
        'own_account' => 'You cannot do that to your own account.',
        'last_admin' => 'That would leave no active Admin. Make someone else an Admin first.',
        'user_has_activity' => ':name has made changes that the activity log keeps, so the account cannot be deleted. Deactivate it instead.',
    ],

    // What a project still needs before it can go online (ProjectReadiness).
    'needs' => [
        'english' => 'the English text is not checked',
        'cover' => 'it has no cover',
        'photos' => 'it has no photos',
        'donor' => 'it has no donor',
        'funded' => 'no fund date',
        'location' => 'no map location',
    ],

    // The checklist on a project's page: each need, said as what is true once it is met.
    'checks' => [
        'english' => 'English text checked',
        'photos' => 'At least one photo',
        'donor' => 'A donor chosen',
        'funded' => 'Fund date set',
        'location' => 'Map location set',
    ],

    'status' => [
        'online' => 'Online',
        'pending' => 'Pending publish',
        'hidden' => 'Hidden',
        'cancelled' => 'Cancelled',
    ],

    'transitions' => [
        'publish' => 'Publish',
        'unpublish' => 'Take offline',
        'hide' => 'Hide',
        'unhide' => 'Unhide',
        'check-english' => 'Mark English checked',
    ],

    'confirm' => [
        'delete_title' => 'Delete :noun #:number?',
        'delete_body' => 'The :noun and its files are removed for good. This cannot be undone.',
        'delete_action' => 'Delete',
        'cancel' => 'Cancel',
        'photo_title' => 'Remove this photo?',
        'photo_body' => 'Both sizes of the photo are deleted from the server. This cannot be undone.',
        'photo_action' => 'Remove',
    ],

    'tabs' => [
        'all' => 'All',
        'pending' => 'Pending publish',
        'online' => 'Online',
        'hidden' => 'Hidden',
        'cancelled' => 'Cancelled',
        'english' => 'English not checked',
        'nophoto' => 'No photos',
        'ready' => 'Ready to import',
        'awaiting' => 'Awaiting funding',
        'projects' => 'Micro projects',
        'initiatives' => 'Initiatives',
        'successes' => 'Successes',
        'newsletter' => 'Newsletter',
        'magazine' => 'Roots of Hope',
        'team' => 'Our Team',
        'covers' => 'Cover photos',
        'content' => 'Page content',
        'site' => 'Site content',
        'users' => 'Users',
        'students' => 'Students',
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],
];

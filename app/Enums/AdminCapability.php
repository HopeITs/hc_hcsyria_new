<?php

namespace App\Enums;

/*
 * What a staff member can do to the site's content (micro-projects, initiatives), and which legacy roles may do
 * it. Taken from the checks in the legacy admin views (projects-index,
 * project-view, home) and made one table, so the sidebar, the buttons and the
 * server all ask the same question.
 *
 *  - Edit and Create: Admin, English Editor (legacy: the Edit and "New project"
 *    buttons).
 *  - Delete and Unpublish ("Offline"): Admin only.
 *  - Publish: Admin or Publisher, and only once the English text is checked.
 *  - English check: Admin or English Checker (legacy home page).
 *  - Photos: Admin or Photos Editor; Publisher too, as on the legacy home page.
 *  - Subscribers (their addresses are personal data): only the Admin sees the list, exports it
 *    and removes an address (decided 2026-12-11; the Publisher saw it before). The dashboard's
 *    counts of them are not addresses and stay with the reports.
 *  - Reports (money raised, beneficiaries, CSV exports): Admin and Publisher; funding figures are
 *    sensitive, so other roles see only the work queues.
 *  - Site content (the pictures, logos, films and words of the public pages, new to the rebuild):
 *    the words are Admin's and English Checker's, whose changes show at once and who approve the English
 *    Editor's (ProposeSiteWords: their changes wait for that check, as their project text does); the pictures
 *    and films are Admin's, Publisher's and Photos Editor's; the logos (the organisation's, partners', funders',
 *    and the order of a strip of them) are the Publisher's alone. Opening the page (ManageSite) is any of these.
 *  - Micro stories (the stories the Micro's data entry staff send, to import as projects): Admin, Publisher and
 *    English Editor, within their own cities (decided 2026-12-17: "the publisher or the editor").
 *  - Returning a story to the Micro (the project page's button, with the reason): Admin, Publisher and English
 *    Editor, within their own cities (decided 2026-12-17: "the English editor and the publisher").
 *  - Users and the activity log: Admin only (legacy's `admin` middleware).
 *  - View: every role. Legacy gave Publisher and English Checker only a Home
 *    page, so they could not open the project they were asked to review; they
 *    can here (a deliberate change, recorded in docs/upgrade-plan.md).
 */
enum AdminCapability: string
{
    case View = 'view';
    case Create = 'create';
    case Edit = 'edit';
    case Delete = 'delete';
    case Publish = 'publish';
    case Unpublish = 'unpublish';
    case Hide = 'hide';
    case CheckEnglish = 'check-english';
    case ManagePhotos = 'manage-photos';
    case ViewSubscribers = 'view-subscribers';
    case DeleteSubscribers = 'delete-subscribers';
    case ManageUsers = 'manage-users';
    case ViewLog = 'view-log';
    case ViewReports = 'view-reports';
    case ManageSite = 'manage-site';
    case EditSiteWords = 'edit-site-words';
    case EditSitePictures = 'edit-site-pictures';
    case ProposeSiteWords = 'propose-site-words';
    case EditSiteLogos = 'edit-site-logos';
    case ReceiveMicroStories = 'receive-micro-stories';
    case ReturnMicroStories = 'return-micro-stories';

    /** @return list<string> role names, as stored in the `roles` table */
    public function roles(): array
    {
        return match ($this) {
            self::View => ['Admin', 'Publisher', 'English Editor', 'English Checker', 'Photos Editor', 'Viewer'],
            self::Create, self::Edit => ['Admin', 'English Editor'],
            self::Delete, self::Unpublish => ['Admin'],
            self::Publish, self::Hide => ['Admin', 'Publisher'],
            self::CheckEnglish => ['Admin', 'English Checker'],
            self::ManagePhotos => ['Admin', 'Photos Editor', 'Publisher'],
            self::ViewSubscribers, self::DeleteSubscribers, self::ManageUsers, self::ViewLog => ['Admin'],
            self::ViewReports => ['Admin', 'Publisher'],
            self::ManageSite => ['Admin', 'Publisher', 'Photos Editor', 'English Checker', 'English Editor'],
            self::EditSiteWords => ['Admin', 'English Checker'],
            self::EditSitePictures => ['Admin', 'Publisher', 'Photos Editor'],
            self::ProposeSiteWords => ['English Editor'],
            self::EditSiteLogos => ['Publisher'],
            self::ReceiveMicroStories, self::ReturnMicroStories => ['Admin', 'Publisher', 'English Editor'],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::View => 'View content',
            self::Create => 'Create content',
            self::Edit => 'Edit text',
            self::Delete => 'Delete content',
            self::Publish => 'Publish',
            self::Unpublish => 'Take offline',
            self::Hide => 'Hide',
            self::CheckEnglish => 'Mark English as checked',
            self::ManagePhotos => 'Manage photos',
            self::ViewSubscribers => 'See newsletter subscribers',
            self::DeleteSubscribers => 'Remove subscribers',
            self::ManageUsers => 'Manage users and roles',
            self::ViewLog => 'See the activity log',
            self::ViewReports => 'See funding figures and reports',
            self::ManageSite => 'Open Site content (the pictures and words of the public pages)',
            self::EditSiteWords => 'Change the words of the public pages, and approve changes waiting for the English check',
            self::EditSitePictures => 'Change the pictures and films of the public pages',
            self::ProposeSiteWords => 'Change the words of the public pages, shown once the English is checked',
            self::EditSiteLogos => 'Change the logos of the public pages, and their order',
            self::ReceiveMicroStories => 'See the stories sent from the Micro, and import them as projects',
            self::ReturnMicroStories => 'Send a story back to the Micro, with the reason',
        };
    }
}

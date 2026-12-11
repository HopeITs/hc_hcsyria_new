# hcsyria.org — admin dashboard plan

The staff dashboard under `/admin`, rebuilt on the TALL stack. This is the admin
companion of `docs/upgrade-plan.md` (which covers the public pages): what is
decided, what is built, how it is built, and what is left.

Status as of **2026-12-11**. Every planned section is built; what is left is in
section 7. 745 Pest tests: on a cutover copy of the data (`hcsyria_new_db`) 738
pass, 3 are skipped (one needs GD missing; two find no activity with exactly
one photo, or no story, in the data) and the 4 of
`MigrationGuardTest` fail, because the guard only refuses `hcsyria_db` itself
(section 6, Cautions). Pint clean. Larastan level 7 clean: it reads
`database/cutover` after `database/migrations` (`phpstan.neon`), so it knows the
models' columns under the cutover's table names.

---

## 1. The rule for the admin

| | Public site | Admin dashboard |
|---|---|---|
| Look | Pixel parity with legacy | **Redesigned** in the Tracking app's design (white sidebar, red current item, Somar Sans, light and dark) |
| UX | Unchanged | Improved: errors and weak spots fixed |
| What must not change | Content, layout, behaviour | What staff can **do**: every legacy action still exists |
| Verified by | Visual/text/style diff against legacy | Pest tests of every action and every role, plus a look in the browser on real data |

The design is `docs/mockups/admin-dashboard.html` (a clickable mockup, real
figures from `hcsyria_db`, names and personal data withheld).

---

## 2. Sections

Legacy admin routes: about 290 (`routes/web.php`, `/admin/...`). Status of each
section:

| Section | Legacy routes | Status | Branch it was built on |
|---|---:|---|---|
| Shell, sign-in landing, Ctrl K, alerts, dark mode | — | **Done** | `admin-dashboard-and-micro-projects` |
| Dashboard `/admin/home` | 1 | **Done**, redesigned 2026-11-10: the person's work queue first (with the actions menu on each micro project), attention tiles, a queue each for initiatives, successes, newsletter items and Roots of Hope, an activity feed, a column chart, a focus band and a rank list by city | `admin-dashboard-and-micro-projects`, then the redesign |
| Reports `/admin/reports` | — | **Done**, new to the rebuild: money, people and time by city, donor, category and age, filtered by city and funding year, each table with a CSV download; the projects list and the subscribers list download as CSV too. Admin and Publisher (subscribers: Admin only) | `admin-dashboard-statistics-and-reports` |
| Micro projects: list, show, create, edit, state moves, delete | 21 + 5 | **Done** | same |
| Micro projects: photos (upload, reorder, remove) | in the above | **Done** | `admin-micro-project-photos` |
| Initiatives: list, show, create, edit, state moves, delete | 35 | **Done** | `admin-initiatives` |
| Initiatives: logo, gallery, before-and-after pairs, testimonies | in the above | **Done** | `admin-initiative-images-and-testimonies` |
| Successes: list, show, create, edit, state moves, delete | 6 + the programme copies | **Done** | `admin-successes` |
| Newsletter: items (list, show, create, edit, state moves, delete, PDF) | 29 | **Done** | `admin-newsletter` |
| Newsletter: thumbnail, Important and Pinned pictures, status, gallery | in the above | **Done** | `admin-newsletter-pictures` |
| Newsletter: tags, editions, subscribers | in the above | **Done** | `admin-newsletter-tags-subscribers-editions` |
| Programme initiatives: Study Zone, DISC, School to School, Children University, LEAP (their initiative screens, images, testimonies) | 27 + 25 + 15 + 15 + 15 | **Done**, inside Initiatives: one list and one form for every programme | `admin-programme-initiatives` |
| Study Zone students and entries (registration, visits, statistics) | 11 + 3 | **Not planned** (decided 2026-12-11) | — |
| DISC, Study Zone and Children University statistics pages | in the programme routes | **Not planned** (decided 2026-12-11) | — |
| Roots of Hope (editions of the magazine) | 8 | **Done** | `admin-roots-of-hope` |
| Site content (`/admin/site`): edit the real public page in place — click any text to type over it, click any picture to replace it; also a pictures-and-films list (slots in `config/site_content.php`) and a words list. Every page, however its copy is written | — | **Done.** Words are Admin's and English Checker's, and show at once; the English Editor's changes wait in "Waiting for check" (counted on the sidebar) until the Checker or the Admin approves them, on the page or in the list. Pictures and films are Admin's, Publisher's and Photos Editor's; logos (the organisation's, partners', funders' and their order) are the Publisher's alone (2026-12-04). A file can be dropped on any picture or logo, a logo is swapped for the whole site, and partner and funder logos are dragged into a new order on the page. Pictures a script sets (the header logo, LEAP's aspects, the programme showcase) are not offered | `site-content-visual-editor`, then `edit-site-content-from-public-pages`: the same editor on the public site itself for a signed-in account that may change it (an "Edit this page" button) |
| Our Team | 7 | **Not planned** (decided 2026-12-11) | — |
| Cover photos | 6 | **Not planned** (decided 2026-12-11) | — |
| Page content (`content`) | 10 | **Not planned** (decided 2026-12-11) | — |
| Users, roles, places | 5 + 3 | **Done** (page permissions and Study Zone centres not carried over, see below) | `admin-users-roles-places` |
| Activity log and notifications (the bell) | 2 | **Done** | `admin-activity-log` |
| French translation screens | ~30 | **Not planned** (the French site is out of scope) | — |

Every branch is merged into `main`; `main` is pushed to GitHub (`HopeITs/hc_hcsyria_new`, 2026-12-11).

### What a "done" section means

- list with tabs, filters, search and a selection for bulk moves
- show page with details, what it still needs, and its history
- create and edit in the same form
- every state move and delete, through one set of shared actions
- pictures and files where the legacy section had them
- a test for every role and every action, run against `hcsyria_db` inside a
  rolled-back transaction
- looked at in the browser on the real data

---

## 3. Roles and what they can do

Legacy roles (`roles`, held per person in `users_roles`) and page permissions
(`permissions`, `users_permissions`) are kept as they are. One table says who
may do what: `app/Enums/AdminCapability.php`. The sidebar, the buttons and the
server all ask it.

| Capability | Admin | Publisher | English Editor | English Checker | Photos Editor | Viewer |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| View (open the section) | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Create, edit text | ✓ | | ✓ | | | |
| Delete, take offline | ✓ | | | | | |
| Publish, hide | ✓ | ✓ | | | | |
| Mark English checked | ✓ | | | ✓ | | |
| Manage photos | ✓ | ✓ | | | ✓ | |
| See, export and remove newsletter subscribers | ✓ | | | | | |
| See reports and funding figures | ✓ | ✓ | | | | |
| Open Site content | ✓ | ✓ | ✓ | ✓ | ✓ | |
| Change the words of the public pages | ✓ | | waits for the check | ✓ | | |
| Change the pictures and films | ✓ | ✓ | | | ✓ | |
| Change the logos and their order | | ✓ | | | | |
| Users, roles and the activity log | ✓ | | | | | |

(French Editor can only view; the French screens are not planned.)

- **Cities.** A project's city must be among the cities the account is limited to
  (`users_places`); an empty list or the place "All" means every city. Only micro
  projects belong to a city.
- **Two things differ from legacy** (signed off 2026-12-11, see section 8): Publisher
  and English Checker can open the content (legacy gave them only a home page), and
  publishing needs more than the English check for a micro project (a photo and a
  donor).
- Every action asks the policy again on the server; a hidden button is a
  convenience, not the protection.

---

## 4. Architecture

```
routes/admin.php            prefix /admin, middleware web + auth + admin.access
  └─ pages/admin/*          Livewire single-file pages: state and rendering only
       ├─ app/Queries/*     every read   (Admin*IndexQuery, Admin*Query, ContentLookups)
       ├─ app/Actions/*     every write  (Admin\Save*, Admin\Delete*, Admin\Manage*, ChangeContentState)
       ├─ app/Livewire/Forms/*      one form object per kind, for create and edit
       ├─ app/Livewire/Concerns/*   ManagesContent, SendsAlerts, ReceivesPictures
       ├─ app/Policies/*            ContentPolicy and one subclass per kind
       └─ components/admin/*        shared Blade and Livewire components
```

- **`ContentKind`** (`app/Enums/ContentKind.php`) is the one place that says how
  each kind of content is stored, named and logged: Project, Initiative, Success,
  News. The state changes, the actions menu, the policy and the alerts ask it
  instead of knowing about any table. A new kind is one new case.
- **`ContentTransition`**: publish, take offline, hide, unhide, English checked.
  A success story has no hidden state (`ContentKind::supports`).
- **State changes** are one action (`ChangeContentState`), used from every list,
  the dashboard queue and every item's page; bulk moves and Undo use the same.
- **Alerts** (toasts) are one system: the server sends an `admin-alert` event or
  flashes one for the next page; all wording is in `lang/en/admin.php`.
- **Files** go under `MEDIA_ROOT` through `PhotoFiles` (pictures), `DocumentFiles`
  (PDFs) and `PhotoFolders` (where each kind keeps its files). Every upload is
  checked by `SecureUpload` (JPEG, PNG, WebP by content, not by name) or
  `SecureDocument` (PDF), and every picture is **re-encoded** with GD, which also
  drops camera data and GPS position.
- **Activity log**: every write goes through `WriteActivityLog`, in legacy's
  categories (0 projects, 1 initiatives, 2 successes, 3 news, 4 editions,
  6 subscribers, 35 tags) and legacy's wording, so the Log page and the
  notifications keep working.
- **Legacy habits kept in one place** (`LegacyValue`): an empty field is stored as
  the text `"0"`; a text re-written by the rich-text box (other line endings) is
  not an edit.
- **Models in `app/Models` are generated and never hand-edited**; reads are
  query classes, not scopes.

### Shared components (`resources/views/components/admin`)

`icon`, `sprite`, `page-header`, `panel`, `stat-tile`, `status-pill`,
`empty-state`, `field`, `segmented`, `multi-check`, `form-section`, `popover`,
`rich-text`, `tabs`, `filter-bar`, `select-field`, `bulk-bar`, `pager`,
`history`, `content-actions`, `alerts`, `confirm`, `palette`, `news-nav`; and the
Livewire panels `content-photos`, `initiative-logo`, `before-after`,
`initiative-testimonies`, `news-pictures`.

One stylesheet (`resources/css/admin.css`) and one script (`resources/js/admin.js`)
serve every admin page; the public site does not load them.

---

## 5. What changed from legacy, on purpose

Beyond the look, these differ. Each is either a legacy defect fixed or a rule
made explicit.

**Everywhere**
- Files really are deleted when a record, a photo or a logo is: legacy asked
  `File::delete()` for paths like `/images/...` that do not exist on disk, so
  nothing was ever removed. Deleting a micro project, initiative, success or news
  item now removes all its files.
- Uploads are checked by their bytes and re-encoded; legacy trusted the file name
  and kept the original, including its GPS data.
- One upload becomes both file sizes (legacy had staff cut a small and a big copy).
- The photo order is one run of 1, 2, 3, ... (legacy left every new photo at 0).
- A refusal says why (not ready, duplicate, has success stories) instead of a raw
  database error.
- CKEditor 12 from a CDN is replaced by a small rich-text box; the text is cut to
  the few tags it makes (`SafeHtml`) on the way in.
- A migration of legacy bugs in the log wording: the family-members change was
  logged as "DOB Edited"; the sub-category and donor changes were never logged.

**Micro projects**
- Publishing needs the English text checked **and** a photo **and** a donor
  (legacy: only the English check).
- A project that is online goes back to the pending list when its photos change
  (kept from legacy).
- Tabs are filters; 371 online projects are also marked cancelled, so they appear
  in both, as in legacy.

**Initiatives** — category fixed once created (as legacy); Homework Room's
initiatives are excluded; testimonies exist only for DISC and Study Zone.

**Programme initiatives** — legacy had a section for each programme (Study Zone,
DISC, School to School, Children University, LEAP) over the same `initiatives`
table, with near-identical controllers. They are one list and one form here; the
form asks what the category needs, as the separate forms did: a kind (Family to
Family partner or story, a DISC programme, Study Zone events or study, a School to
School school), a place (DISC, Study Zone, Children University, LEAP) and a centre
(Study Zone). Changing the category empties what the old one asked for, and the
server never trusts the browser's copy of the category. Legacy forced every edited
Study Zone initiative to the kind "events" (a bug); the kind is kept. The kinds of
a DISC **success story** (Job Opportunity, Students Of The Month) are no longer
mixed with the DISC programmes' own kinds.

**Users** (`/admin/users`, Admin only: capabilities `ManageUsers` and `ViewLog`) —
list with active/inactive tabs, a role filter and a search; create and edit with
roles and cities; activate, deactivate, delete. Passwords need 12 characters with
letters and numbers (the Tracking baseline). Changed from legacy: an empty choice of
roles or cities is saved as empty (legacy ignored it); an account cannot deactivate or
delete itself, and the last active Admin cannot be deactivated, deleted or stripped
of the role; an account that has made changes is never deleted (the log and the
database keep it: deactivate instead); every change is logged under category 12,
never with the password. **Not carried over:** the page `permissions` and Study Zone
`users_centers` an account holds in legacy. The dashboard decides by role, so nothing
reads them; the rows are left untouched on edit and delete.

**Activity log** (`/admin/log`, Admin only) — tabs group legacy's categories (the
newsletter's tags, editions and subscribers are with the news; Users, Cover photos
and Page content have their own), with a search over the wording, the item number and
the person. Entries before 2022 stay hidden, as in legacy; Study Zone's 447,000 visit
entries (category 8) belong to the students module and are not shown. **The bell**
shows what nobody has marked as seen, not the viewer's own changes, refreshes every 30
seconds and "Mark all as seen" is shared by every Admin, as in legacy. It is for the
Admin only (legacy showed it to the same people).

**Dashboard queues** — the micro projects' queue comes first, on the tab of the
person's role (waiting to be published for those who publish, the English check for
those who check it, projects without photos for the Photos Editor, the latest for
everyone else), each row with the actions menu and what it still needs to go online.
Under it one panel each for initiatives, successes, newsletter items and Roots of
Hope, on the same tab, only for sections the account may open; their rows link to
the item and the list on that tab, and the action buttons stay on those pages. This
is what legacy's home page was for the Publisher and the English Checker.

**Roots of Hope** — `ContentKind::Roots` (address `/admin/roots`, log category 11):
a title and the flipbook link (both required, within the columns' real limits of 50
and 100; legacy checked 150), a cover and an optional PDF. The cover is re-encoded
as a JPEG that fits 900 x 1200 (legacy kept 4961 x 7016 originals); the PDF goes
under a safe name cut short enough for the 100-character path column. An edition is
only online or offline (no hide, no English check), and cannot go online without a
cover. Replaced and deleted files are removed from disk (legacy left them). An edit
is logged field by field and keeps an online edition online, as legacy's update did.

**Successes** — one form for all categories (legacy had three near copies); the
picture is cut to a 500 px square; a micro-project story links to a project by
search.

**Newsletter**
- One Important item online at a time (kept): publishing an Important item, or
  making an online item Important, makes the old one Regular and logs it.
- Saving a change to an online item takes it back to pending (kept from legacy).
- At least one tag is needed (kept); tags typed into the form are created, and a
  name differing only in capitals is the same tag.
- The attached PDF is stored under a safe name that cannot replace another file.
- Subscribers are personal data: only the Admin sees, exports and removes them
  (2026-12-11; the Publisher saw the list before), and the log never holds the
  address.

**Homework Room** is not part of the dashboard at all (decided 2026-10-19): not a
category of successes, initiatives or testimonies, and its stories and initiatives
are not listed, opened or changed.

---

## 6. How the work is done (the same loop for every section)

1. Read the legacy controller(s) and views for the section; list every action.
2. Read the real data (counts, states, the shapes of paths and sizes).
3. Branch off `main` with a descriptive name (never `phase-N`).
4. Extend `ContentKind` or write the section's queries, form object, save action,
   delete action and pages, reusing the shared pieces. **No section copies code that
   another already has**; if it would, the shared piece is generalised first.
5. Tests: every role, every action, every refusal, the legacy log text, the
   files on disk (a throwaway `MEDIA_ROOT`).
6. `vendor/bin/pint`, `vendor/bin/phpstan analyse`, full `vendor/bin/pest`.
7. Look at it in the browser on the real data (read-only), then commit.
8. Merge into `main` locally. **Push only when asked.**

Commands (PHP needs the GD extension; the local XAMPP loads it):

```bash
vendor/bin/pest                              # the suite, with the picture tests
vendor/bin/phpstan analyse --memory-limit=2G
vendor/bin/pint
npm run build                                # tests read the Vite manifest
```

### Cautions

- Feature tests read the database `.env` names inside a rolled-back transaction;
  they never use `RefreshDatabase`, and files go to a temporary folder. The code
  uses the cutover's table names, so that is a cutover copy with the real data
  (`hcsyria_new_db`); a near-empty copy fails hundreds of tests on missing rows.
  `MigrationGuardTest` expects `hcsyria_db` itself and fails against a copy.
- Larastan learns the models' columns from the migrations, including
  `database/cutover`. Write a cutover rename or table change with literal names
  (`Schema::rename('old', 'new')`), not in a loop over a list, or it cannot follow
  it; `CutoverRenamesTest` keeps the rename migration's two lists the same.
- `DB_CONNECTION` must match the server: `mysql` for MySQL (the local XAMPP runs
  MySQL 8.4), `mariadb` for MariaDB. Since Laravel 13.46 the `mariadb` driver reads
  columns through `information_schema.check_constraints.table_name`, which MySQL
  lacks, and the Site content pages fail.
- Looking at a page in the browser needs a signed-in account; use a temporary one
  and delete it afterwards. Do not save through the browser against `hcsyria_db`.
- `.env` must set `MEDIA_ROOT`; the server needs the **GD** extension for any
  picture upload. `composer.json` requires `ext-gd` (2026-12-11), so
  `composer install` refuses a PHP without it (the runtime platform check is
  php-only, so a server whose PHP loses GD later still starts).

---

## 7. What is left, in order

1. **Newsletter**: sending (legacy `sendEmail`, `sendEmailAll`) — not built on
   purpose, it sends mail to real people.
2. **Not planned**: the French translation screens; and, decided 2026-12-11, the
   Study Zone students and entries, the programmes' statistics pages, Our Team,
   Cover photos and Page content. Do not start them.
3. `impeccable` audit pass over the finished admin; accessibility check; Arabic
   direction if staff need it (the Tracking theme supports it, the admin does not
   yet).

---

## 8. Decisions and open questions

**Open**
- Production needs, once the server is known:
  - `MEDIA_ROOT` in `.env`: the folder that holds `images/`, `files/` and `video/`
    (legacy's uploads, about 11 GB, copied over at cutover), outside `public/`.
    Left empty it is `storage/app/public`.
  - Upload limits that fit what the dashboard accepts: pictures 8 MB each (up to
    20 in one upload), a Roots of Hope cover 10 MB, a newsletter PDF 20 MB, a
    Roots of Hope PDF 50 MB, a Site content film 60 MB (Livewire takes up to 64 MB
    a file). So `upload_max_filesize = 64M` and `post_max_size` above the largest
    request (`200M` covers 20 pictures at once), the web server's own body limit
    (nginx `client_max_body_size`) as high, and `max_execution_time` /
    `max_input_time` long enough for a slow connection.
  - The GD extension (required in `composer.json` since 2026-12-11).

**Decided**
- 2026-10-09: the admin is redesigned, with every legacy action kept.
- 2026-10-19: Tracking's design; no two-factor sign-in; sign-in lands on
  `/admin/home`; Homework Room is excluded; `main` pushed to GitLab.
- 2026-12-11: only the Admin sees, exports and removes newsletter subscribers
  (the Publisher no longer does; the dashboard's subscriber counts stay with the
  reports). Not built: the Study Zone students and entries, the programmes'
  statistics pages, Our Team, Cover photos and Page content.
- 2026-12-11, signed off: publishing a micro project needs a photo and a donor as
  well as the English check; saving a change to an online newsletter item takes
  it back to pending, as in legacy; Publisher and English Checker can open the
  content lists and pages, read-only beyond their own actions. Their dashboard
  still puts their queue first (waiting to be published / for the English
  check), as legacy's home page did, and the Viewer already sees every list.
- 2026-12-11: tags, editions and testimonies keep their roles as they are (English
  Editor and Admin create and rename, Admin deletes, Publisher and Admin put an
  edition online). Homework Room stays out of the dashboard; whatever of it the
  public site shows today stays as it is.

---

## 9. Where things are

| What | Where |
|---|---|
| The design | `docs/mockups/admin-dashboard.html` |
| Routes | `routes/admin.php` |
| Pages | `resources/views/pages/admin/` |
| Components | `resources/views/components/admin/` |
| Wording of every alert | `lang/en/admin.php` |
| Capabilities and cities | `app/Enums/AdminCapability.php`, `app/Queries/AdminAccessQuery.php` |
| Kinds of content | `app/Enums/ContentKind.php` |
| Tests | `tests/Feature/Admin*Test.php`, fixtures in `tests/Support/admin.php` |

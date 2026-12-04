<?php

namespace App\Actions\Admin;

use App\Enums\AdminCapability;
use App\Exceptions\AdminActionRefused;
use App\Models\User;
use App\Queries\AdminAccessQuery;
use App\Rules\SecureUpload;
use App\Support\Admin\PhotoFiles;
use App\Support\Site\PageText;
use App\Support\Site\SiteContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/*
 * What happens when staff change the public page from the page itself (the visual editor): a line typed
 * over, a picture chosen, something put back. One place for it, used both by the dashboard's "Edit the
 * page" and by the editor shown on the public site to a signed-in account that may change it, so the two
 * cannot differ. Each call answers {ok, message}; the message is plain words for the editor's notice.
 * The caller has checked that the account may open Site content; what it may then change is checked here:
 *  - words: the Admin's and English Checker's go on the page at once; an English Editor's wait for the English
 *    check (pending: true), which the Admin or English Checker approves or rejects, or the editor takes back;
 *  - pictures and films: the Admin's, Publisher's and Photos Editor's;
 *  - logos (a logo slot, a picture under /images/logos|donors|partners, the order of a strip): the Publisher's alone.
 * Each call refuses (403) an account that may not. A key that does not match what the page says is a 404.
 */
class EditSitePage
{
    public function __construct(private readonly ManageSiteContent $site) {}

    /** @return array{ok: bool, message: string, pending?: bool} */
    public function text(string $where, string $original, string $text, User $by): array
    {
        if (AdminAccessQuery::can($by, AdminCapability::EditSiteWords)) {
            return $this->attempt(fn () => $this->site->setLine($where, $original, $text, $by));
        }

        $this->need($by, AdminCapability::ProposeSiteWords);

        return $this->attempt(fn () => $this->site->proposeLine($where, $original, $text, $by)) + ['pending' => true];
    }

    /**
     * Words waiting for the English check go on the page.
     *
     * @return array{ok: bool, message: string}
     */
    public function approve(string $key, User $by): array
    {
        $this->need($by, AdminCapability::EditSiteWords);
        $this->textKey($key);

        return $this->attempt(fn () => $this->site->approve($key, $by));
    }

    /**
     * Words waiting for the English check are dropped: rejected by the Admin or English Checker, or taken back
     * by the English Editor who sent them (theirs only).
     *
     * @return array{ok: bool, message: string}
     */
    public function decline(string $key, User $by): array
    {
        $this->textKey($key);

        if (AdminAccessQuery::can($by, AdminCapability::EditSiteWords)) {
            return $this->attempt(fn () => $this->site->decline($key, $by));
        }

        $this->need($by, AdminCapability::ProposeSiteWords);
        $proposer = $this->site->proposer($key);
        abort_if($proposer !== null && $proposer !== (int) $by->getKey(), 403);

        return $this->attempt(fn () => $this->site->withdraw($key, $by));
    }

    /**
     * A picture or film chosen on the page: $slot for one drawn from a declared slot, otherwise $key and
     * $src for one of the page's own pictures.
     *
     * @return array{ok: bool, message: string}
     */
    public function file(string $slot, string $key, string $src, bool $video, UploadedFile $file, User $by): array
    {
        $this->need($by, ($slot !== '' ? SiteContent::isLogoSlot($slot) : PageText::isLogo($src)) ? AdminCapability::EditSiteLogos : AdminCapability::EditSitePictures);
        $m = [];

        if ($video) {
            abort_if($slot === '' || (SiteContent::slot($slot)['type'] ?? null) !== 'video', 404);
        } elseif ($slot !== '') {
            abort_unless((SiteContent::slot($slot)['type'] ?? null) === 'image', 404);
        } else {
            // "img:<where>:<fingerprint>": the page the picture is on, and the address it had.
            abort_unless(preg_match('~^img:(\*|/[A-Za-z0-9/_-]*):[a-f0-9]{16}$~', $key, $m) === 1 && PageText::imageKey($m[1], $src) === $key, 404);
        }

        if ($video) {
            $check = Validator::make(['file' => $file], ['file' => ['required', 'file', 'max:61440']]);
        } elseif (! PhotoFiles::available()) {
            return ['ok' => false, 'message' => __('admin.alerts.photos.unavailable')];
        } else {
            $check = Validator::make(['file' => $file], ['file' => ['required', 'file', 'max:8192', new SecureUpload]], attributes: ['file' => 'picture']);
        }

        if ($check->fails()) {
            return ['ok' => false, 'message' => (string) $check->errors()->first()];
        }

        return $this->attempt(function () use ($video, $slot, $src, $file, $by, $m): void {
            if ($video) {
                $this->site->replaceVideo($slot, $file, $by);
            } elseif ($slot !== '') {
                $this->site->replaceImage($slot, $file, $by);
            } else {
                $this->site->replacePageImage($m[1], $src, $file, $by);
            }
        });
    }

    /**
     * Logos dragged into a new order.
     *
     * @param  list<int>  $ids
     * @return array{ok: bool, message: string}
     */
    public function order(string $group, array $ids, User $by): array
    {
        $this->need($by, AdminCapability::EditSiteLogos);

        return $this->attempt(fn () => $this->site->setOrder($group, $ids, $by));
    }

    /**
     * Put one thing back: a slot name, or a "text:", "img:" or "order:" key.
     *
     * @return array{ok: bool, message: string}
     */
    public function reset(string $key, User $by): array
    {
        // What is put back decides who may: words for a line or a text slot, logos for a logo or a strip's order,
        // pictures for any other picture or film.
        $slot = SiteContent::slot($key);
        $isText = str_starts_with($key, 'text:') || in_array($slot['type'] ?? null, ['text', 'long'], true);
        $this->need($by, match (true) {
            $isText => AdminCapability::EditSiteWords,
            str_starts_with($key, 'order:'), SiteContent::isLogoSlot($key), $this->isLogoSwap($key) => AdminCapability::EditSiteLogos,
            default => AdminCapability::EditSitePictures,
        });

        abort_unless(preg_match('~^(text|img):(\*|/[A-Za-z0-9/_-]*):[a-f0-9]{16}$~', $key) === 1 || preg_match('~^order:/[A-Za-z0-9/_-]*:(partners|ongoing|previous)$~', $key) === 1 || SiteContent::slot($key) !== null, 404);

        return $this->attempt(fn () => $this->site->reset($key, $by));
    }

    /** True for a swapped picture whose original was a logo (the row keeps the address it replaced). */
    private function isLogoSwap(string $key): bool
    {
        return str_starts_with($key, 'img:') && PageText::isLogo((string) DB::table('site_contents')->where('slot', $key)->value('original'));
    }

    /** A "text:<page or *>:<fingerprint>" key, or a 404. */
    private function textKey(string $key): void
    {
        abort_unless(preg_match('~^text:(\*|/[A-Za-z0-9/_-]*):[a-f0-9]{16}$~', $key) === 1, 404);
    }

    private function need(User $by, AdminCapability $capability): void
    {
        abort_unless(AdminAccessQuery::can($by, $capability), 403);
    }

    /** @return array{ok: bool, message: string} */
    private function attempt(callable $change): array
    {
        try {
            $change();
        } catch (AdminActionRefused $refused) {
            return ['ok' => false, 'message' => __('admin.'.$refused->alertKey(), $refused->params)];
        } catch (RuntimeException $failed) {
            return ['ok' => false, 'message' => $failed->getMessage()];
        }

        return ['ok' => true, 'message' => ''];
    }
}

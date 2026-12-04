<?php

namespace App\Actions\Admin;

use App\Exceptions\AdminActionRefused;
use App\Models\User;
use App\Support\Admin\PhotoFiles;
use App\Support\Site\PageText;
use App\Support\Site\SiteContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/*
 * Changing what the public pages show (Site content): replace a picture or a film,
 * write a different paragraph, or go back to the original. New to the rebuild: on
 * the legacy site these were edited in the code.
 *
 * The original is never touched. A change is a row in `site_contents` and, for a
 * picture or film, a new file under MEDIA_ROOT (/images/site, /video/site); going
 * back deletes the row and the file it pointed at. A replaced picture is re-encoded
 * like every other upload (PhotoFiles), which also drops camera data and GPS. The
 * caller has already checked the capability.
 */
class ManageSiteContent
{
    public const MAX_TEXT = 1500;

    private const MAX_VIDEO_BYTES = 60 * 1024 * 1024;

    public function __construct(private readonly WriteActivityLog $log) {}

    /** @throws AdminActionRefused */
    public function replaceImage(string $key, UploadedFile $file, User $by): void
    {
        $slot = $this->slot($key, 'image');
        $box = $slot['box'] ?? [2000, 2000];

        $path = PhotoFiles::storeOne((string) $file->getRealPath(), '/images/site', [$box[0], $box[1]], cover: false, suffix: '-'.Str::slug(Str::after($key, '.')), keepAlpha: (bool) $slot['alpha']);

        $this->store($key, $path, $by, 'Picture changed');
    }

    /** @throws AdminActionRefused */
    public function replaceVideo(string $key, UploadedFile $file, User $by): void
    {
        $this->slot($key, 'video');
        $source = (string) $file->getRealPath();
        $root = rtrim((string) config('hcsyria.media_root'), '/\\');

        // The bytes decide, not the name: an MP4 says "ftyp" at its fourth byte.
        $head = (string) @file_get_contents($source, false, null, 0, 12);
        $isMp4 = strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp';

        if ($root === '' || ! $isMp4 || (int) filesize($source) > self::MAX_VIDEO_BYTES) {
            throw new AdminActionRefused('video_rejected', ['mb' => self::MAX_VIDEO_BYTES / 1024 / 1024]);
        }

        $name = now()->format('ymdHis').Str::lower(Str::random(8)).'-'.Str::slug(Str::after($key, '.')).'.mp4';
        File::ensureDirectoryExists("$root/video/site");
        File::copy($source, "$root/video/site/$name");

        $this->store($key, "/video/site/$name", $by, 'Film changed');
    }

    /** @throws AdminActionRefused */
    public function setText(string $key, string $text, User $by): void
    {
        $slot = $this->slot($key, 'text');
        $text = trim(str_replace(["\r\n", "\r"], "\n", strip_tags($text)));

        if ($text === '' || mb_strlen($text) > self::MAX_TEXT) {
            throw new AdminActionRefused('text_rejected', ['max' => self::MAX_TEXT]);
        }

        if ($text === $slot['default']) {
            $this->reset($key, $by);

            return;
        }

        $this->store($key, $text, $by, 'Text changed');
    }

    /**
     * Rewrite one line of text of a page ($where is a page's address, or "*" for the menu,
     * header and footer). Writing the original words again is no change.
     *
     * @throws AdminActionRefused
     */
    public function setLine(string $where, string $original, string $text, User $by): void
    {
        $text = $this->checkLine($where, $original, $text);
        $key = PageText::key($where, $original);

        // Writing the line straight to the page settles whatever was waiting for it.
        $this->dropProposal($key);

        if ($text === $original) {
            $this->reset($key, $by);

            return;
        }

        $this->store($key, $text, $by, 'Words changed', $original);
    }

    /**
     * An English Editor's rewrite of one line: kept aside (site_content_proposals) until the English Checker or
     * the Admin approves it, so visitors go on seeing the words the line has now. Proposing the words it has now
     * takes back what was waiting.
     *
     * @throws AdminActionRefused
     */
    public function proposeLine(string $where, string $original, string $text, User $by): void
    {
        if (! SiteContent::proposalsReady()) {
            throw new AdminActionRefused('proposals_missing');
        }

        $text = $this->checkLine($where, $original, $text);
        $key = PageText::key($where, $original);
        $now = DB::table('site_contents')->where('slot', $key)->value('value') ?? $original;

        if ($text === $now) {
            $this->withdraw($key, $by);

            return;
        }

        DB::table('site_content_proposals')->upsert(
            [['slot' => $key, 'page' => $where, 'original' => $original, 'value' => $text, 'proposed_by' => $by->getKey(), 'created_at' => now(), 'updated_at' => now()]],
            ['slot'],
            ['value', 'proposed_by', 'updated_at'],
        );

        $this->log->record($by, WriteActivityLog::SITE, $this->logId($key), "Words sent for the English check: $key", $now, $text);
    }

    /**
     * The words waiting for a line go on the page, as the approver's own change.
     *
     * @throws AdminActionRefused when nothing is waiting for that line
     */
    public function approve(string $key, User $by): void
    {
        $row = $this->proposal($key);
        $this->setLine($row['page'], $row['original'], $row['value'], $by);
        $this->log->record($by, WriteActivityLog::SITE, $this->logId($key), "English check approved: $key", null, $row['value']);
    }

    /**
     * The words waiting for a line are dropped; the page keeps its words.
     *
     * @throws AdminActionRefused when nothing is waiting for that line
     */
    public function decline(string $key, User $by): void
    {
        $row = $this->proposal($key);
        $this->dropProposal($key);
        $this->log->record($by, WriteActivityLog::SITE, $this->logId($key), "English check rejected: $key", $row['value']);
    }

    /** The English Editor takes back what they sent. Nothing to do when nothing is waiting. */
    public function withdraw(string $key, User $by): void
    {
        if (! SiteContent::proposalsReady() || DB::table('site_content_proposals')->where('slot', $key)->doesntExist()) {
            return;
        }

        $value = DB::table('site_content_proposals')->where('slot', $key)->value('value');
        $this->dropProposal($key);
        $this->log->record($by, WriteActivityLog::SITE, $this->logId($key), "Taken back from the English check: $key", (string) $value);
    }

    /** Who proposed the words waiting for a line, or null when nothing waits. */
    public function proposer(string $key): ?int
    {
        if (! SiteContent::proposalsReady()) {
            return null;
        }

        $by = DB::table('site_content_proposals')->where('slot', $key)->value('proposed_by');

        return $by === null ? null : (int) $by;
    }

    /**
     * @return array{page: string, original: string, value: string}
     *
     * @throws AdminActionRefused
     */
    private function proposal(string $key): array
    {
        $row = SiteContent::proposalsReady() ? DB::table('site_content_proposals')->where('slot', $key)->first(['page', 'original', 'value']) : null;

        if ($row === null) {
            throw new AdminActionRefused('proposal_gone');
        }

        $row = (array) $row;

        return ['page' => (string) $row['page'], 'original' => (string) $row['original'], 'value' => (string) $row['value']];
    }

    private function dropProposal(string $key): void
    {
        if (SiteContent::proposalsReady()) {
            DB::table('site_content_proposals')->where('slot', $key)->delete();
        }
    }

    /**
     * The new words of a line, tidied, once its page and its words are known.
     *
     * @throws AdminActionRefused
     */
    private function checkLine(string $where, string $original, string $text): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        $known = $where === '*' || collect((array) config('site_content.pages'))->contains(fn (array $page): bool => $page['url'] === $where);

        if (! $known || $original === '') {
            throw new AdminActionRefused('slot_unknown');
        }

        if ($text === '' || mb_strlen($text) > self::MAX_TEXT) {
            throw new AdminActionRefused('text_rejected', ['max' => self::MAX_TEXT]);
        }

        return $text;
    }

    /**
     * Swap one of the page's own pictures, for that page alone ($where is its address, or "*" for a
     * picture in the menu, header or footer). $src is the picture's address as the page draws it.
     *
     * @throws AdminActionRefused
     */
    public function replacePageImage(string $where, string $src, UploadedFile $file, User $by): void
    {
        $known = $where === '*' || collect((array) config('site_content.pages'))->contains(fn (array $page): bool => $page['url'] === $where);

        if (! $known || ! PageText::swappable($src)) {
            throw new AdminActionRefused('slot_unknown');
        }

        $path = PhotoFiles::storeOne((string) $file->getRealPath(), '/images/site', [2400, 2400], cover: false, suffix: '-'.Str::lower(Str::random(4)), keepAlpha: true);

        $this->store(PageText::imageKey($where, $src), $path, $by, 'Picture changed', $src);
    }

    /**
     * Give a group of logos a new order (the partners strip, a programme's funders). $group is
     * "<page>:<partners|ongoing|previous>"; $ids are what is in the group, as the page lists them.
     *
     * @param  list<int>  $ids
     *
     * @throws AdminActionRefused
     */
    public function setOrder(string $group, array $ids, User $by): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (preg_match('~^(/[A-Za-z0-9/_-]*):(partners|ongoing|previous)$~', $group, $m) !== 1 || ! SiteContent::editablePage($m[1]) || $ids === [] || count($ids) > 200) {
            throw new AdminActionRefused('slot_unknown');
        }

        $this->store('order:'.$group, (string) json_encode($ids), $by, 'Logos reordered');
    }

    /** Back to the original. Nothing to do when nothing was changed. */
    public function reset(string $key, User $by): void
    {
        $this->slot($key);
        $old = DB::table('site_contents')->where('slot', $key)->value('value');

        if ($old === null) {
            return;
        }

        DB::table('site_contents')->where('slot', $key)->delete();
        $this->forget($key, (string) $old);
        app(SiteContent::class)->refresh();

        $this->log->record($by, WriteActivityLog::SITE, $this->logId($key), 'Site content reset: '.$key, $old);
    }

    private function store(string $key, string $value, User $by, string $operation, ?string $original = null): void
    {
        $old = DB::table('site_contents')->where('slot', $key)->value('value');

        DB::table('site_contents')->upsert(
            [['slot' => $key, 'value' => $value, 'original' => $original, 'updated_by' => $by->getKey(), 'created_at' => now(), 'updated_at' => now()]],
            ['slot'],
            ['value', 'original', 'updated_by', 'updated_at'],
        );

        if ($old !== null && $old !== $value) {
            $this->forget($key, (string) $old);
        }

        app(SiteContent::class)->refresh();
        $this->log->record($by, WriteActivityLog::SITE, $this->logId($key), "$operation: $key", $old, $value);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws AdminActionRefused when the slot is not declared or is another kind of thing
     */
    private function slot(string $key, ?string $kind = null): array
    {
        // A rewritten line of text, a swapped picture or a new order of logos has no slot in the config: its key says what it is.
        if (str_starts_with($key, 'text:') || str_starts_with($key, 'img:') || str_starts_with($key, 'order:')) {
            return ['type' => 'line'];
        }

        $slot = SiteContent::slot($key);
        $type = $slot['type'] ?? null;
        $matches = $kind === 'text' ? in_array($type, ['text', 'long'], true) : ($kind === null ? $type !== null : $type === $kind);

        if ($slot === null || ! $matches) {
            throw new AdminActionRefused('slot_unknown');
        }

        return $slot;
    }

    /** A file we stored goes with its row; only our own folders are ever touched. */
    private function forget(string $key, string $value): void
    {
        // Only a picture or film we stored has a file; a line of words is never a path.
        if (str_starts_with($key, 'text:')) {
            return;
        }

        if (str_starts_with($value, '/images/site/')) {
            PhotoFiles::delete($value);
        } elseif (str_starts_with($value, '/video/site/')) {
            $root = realpath((string) config('hcsyria.media_root').'/video/site');
            $file = $root === false ? false : realpath(config('hcsyria.media_root').$value);

            if ($file !== false && str_starts_with($file, $root.DIRECTORY_SEPARATOR)) {
                File::delete($file);
            }
        }
    }

    /** The log keeps a number per row; a slot's number is a stable one made from its name. */
    private function logId(string $key): int
    {
        return crc32($key) % 1_000_000;
    }
}

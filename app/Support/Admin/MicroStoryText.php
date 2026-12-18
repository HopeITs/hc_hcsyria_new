<?php

namespace App\Support\Admin;

use App\Support\SafeHtml;

/*
 * The story and skills a project has from the Micro, in Arabic as the Micro wrote them.
 *
 *  - fingerprint(): what a project keeps (micro_text_hash) of the two texts as they were when imported, so a
 *    later edit in the Micro can be told from a text that did not change.
 *  - story(): the story as the site keeps it, as HTML. The Micro's text is plain, with blank lines between
 *    paragraphs; each paragraph becomes a <p>, a single line break a <br>, and nothing in it is read as a
 *    tag. A text that already has tags is cut to the ones the editor's box makes (SafeHtml).
 */
final class MicroStoryText
{
    public static function fingerprint(?string $story, ?string $skills): string
    {
        return hash('sha256', self::normalise($story)."\n".self::normalise($skills));
    }

    /** What a project keeps of its name and its beneficiary's name as the Micro wrote them (micro_names_hash). */
    public static function namesFingerprint(?string $name, ?string $beneficiary): string
    {
        return hash('sha256', self::normalise($name)."\n".self::normalise($beneficiary));
    }

    public static function story(?string $story): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $story));

        if ($text !== strip_tags($text)) {
            return SafeHtml::text($text);
        }

        $paragraphs = preg_split('/\n{2,}/', $text) ?: [];

        return implode('', array_map(
            fn (string $paragraph): string => '<p>'.str_replace("\n", '<br>', e(trim($paragraph))).'</p>',
            array_filter($paragraphs, fn (string $paragraph): bool => trim($paragraph) !== ''),
        ));
    }

    private static function normalise(?string $text): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
    }
}

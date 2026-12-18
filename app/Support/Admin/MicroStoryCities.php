<?php

namespace App\Support\Admin;

/*
 * Which city of the site (projects.MPE_City) a story from the Micro belongs to.
 * The Micro names five cities by a code, and says the governorate for the two
 * that cover two of the site's cities: Aleppo (Aleppo or Idleb) and Latakia
 * (Latakia or Tartus). The same ids as the Micro's own ProjectLocations::CITIES
 * and WebsiteProgress::CITY_IDS. Fixed; nobody has to fill it in.
 */
final class MicroStoryCities
{
    /** City code => the site's city id, or governorate => id where the code covers two. */
    private const MAP = [
        'HMS' => 1,
        'DAM' => 2,
        'ALP' => ['aleppo' => 3, 'idleb' => 8],
        'LAT' => ['latakia' => 4, 'tartus' => 6],
        'WAD' => 7,
    ];

    /** The city id of a story, or null when the code or the governorate is not one the site knows. */
    public static function placeId(?string $code, ?string $governorate): ?int
    {
        $place = self::MAP[strtoupper(trim((string) $code))] ?? null;

        if (is_array($place)) {
            return $place[strtolower(trim((string) $governorate))] ?? null;
        }

        return $place;
    }
}

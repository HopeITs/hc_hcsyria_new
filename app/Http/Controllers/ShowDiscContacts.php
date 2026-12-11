<?php

namespace App\Http\Controllers;

use App\Models\InfoDisc;
use Illuminate\View\View;

/*
 * /qr/disc, the page DISC's printed QR codes open: each centre's phone,
 * Facebook page and map, and a link to the DISC page. Ported from
 * new/public/info-disc.blade.php and PublicController::info_disc() at legacy
 * commit 6d45ef9.
 *
 * Not ported: Google Analytics UA-129097809-1 (shut down by Google), and the
 * twenty stylesheets and scripts the page loaded (jQuery, Leaflet, Owl,
 * fancybox, typeahead.js, AOS, Google Fonts, ...) for nothing it drew. The
 * few Bootstrap rules it used are in resources/css/pages/disc-contacts.css.
 */
final class ShowDiscContacts
{
    public function __invoke(): View
    {
        return view('qr.disc-contacts', [
            'centres' => InfoDisc::query()->orderBy('id')->get(),
        ]);
    }
}

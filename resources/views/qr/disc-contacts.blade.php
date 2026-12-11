{{--
    /qr/disc (App\Http\Controllers\ShowDiscContacts): DISC's logo and name
    over the blue background, each centre's city with its phone, Facebook page
    and map, the link to the DISC page, and "A Project by: Christian Hope
    Center" at the foot. A standalone screen: no site header or footer, as in
    legacy. Styles: resources/css/pages/disc-contacts.css.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f6f6f6">
    <meta name="apple-mobile-web-app-status-bar-style" content="#f6f6f6">
    <title>Social Media Links</title>
    <link rel="alternate" hreflang="x-default" href="https://www.hcsyria.org">
    <link rel="icon" href="/favicon.ico">
    @vite(['resources/css/app.css'])
</head>
<body class="disc-contacts">
    <main class="disc-contacts__page">
        <div class="disc-contacts__column">
            <div class="disc-contacts__head">
                <img class="disc-contacts__logo" src="/images/link/disc-revert.png" alt="Logo">

                <div class="text-white">
                    <h1 class="disc-contacts__heading disc-contacts__title">DEVELOPMENT IMPACT<br>
                        AND SUPPORT CENTER</h1>
                </div>
            </div>

            <div class="disc-contacts__centres">
                @foreach ($centres as $centre)
                    <div class="disc-contacts__centre">
                        <h2 class="disc-contacts__heading disc-contacts__city">{{ $centre->city }}</h2>

                        <div class="disc-contacts__links">
                            <a href="tel:+{{ $centre->phone }}" target="_blank" rel="noopener">
                                <img class="disc-contacts__icon" src="/images/link/phone-revert.png" alt="Phone">
                            </a>
                            <a href="{{ $centre->facebook }}" target="_blank" rel="noopener">
                                <img class="disc-contacts__icon" src="/images/link/facebook-revert.png" alt="Facebook">
                            </a>
                            <a href="{{ $centre->location }}" target="_blank" rel="noopener">
                                <img class="disc-contacts__icon" src="/images/link/location-revert.png" alt="Location">
                            </a>
                        </div>
                    </div>
                @endforeach

                <div class="disc-contacts__centre">
                    <div class="disc-contacts__online">
                        <img class="disc-contacts__icon disc-contacts__globe" src="/images/link/online-revert.png" alt="">
                        <a href="{{ route('public.disc_home') }}" target="_blank" rel="noopener">
                            <img class="disc-contacts__website" src="/images/link/website.png" alt="Website">
                        </a>
                    </div>
                </div>
            </div>

            <div class="disc-contacts__credit">
                <div>A Project by:</div>
                <div class="font-bold uppercase">CHRISTIAN HOPE CENTER</div>
            </div>
        </div>
    </main>
</body>
</html>

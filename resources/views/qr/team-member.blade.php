{{--
    One person's card (App\Http\Controllers\ShowTeamCard): the badge picture
    (/images/home/profile-card.svg) with their photo, name and position, and
    under it their e-mail, phone and the Facebook and LinkedIn pages they
    have, or for someone who has left, the date they left.
    Styles: resources/css/pages/team-member.css.
--}}
<x-layouts::app :title="$profile->first_name.' '.$profile->last_name" :preloader="true">
    <div class="page-start">
        <x-site.page-title subtitle="MEET THE TEAM"/>

        <div class="team-member">
            <div class="team-member__card">
                <img class="team-member__photo" src="{{ $profile->image_path }}" alt="{{ $profile->first_name }} {{ $profile->last_name }}">
                <div class="team-member__name">{{ $profile->first_name }} {{ $profile->last_name }}</div>
                <div class="team-member__position">{!! \App\Support\SafeHtml::text($profile->position, ['small']) !!}</div>

                @if ($profile->inactive === '0')
                    <div class="team-member__links">
                        <a href="mailto:{{ $profile->email }}@hcsyria.org" aria-label="E-mail"><span class="team-member__icon"><span><x-ui.icon name="fa-envelope"/></span></span></a>
                        <a href="tel:{{ $profile->phone }}" aria-label="Phone"><span class="team-member__icon"><span><x-ui.icon name="fa-phone"/></span></span></a>
                        @if ($profile->facebook_link !== '0')
                            <a href="https://www.facebook.com/{{ $profile->facebook_link }}" target="_blank" rel="noopener" aria-label="Facebook"><span class="team-member__icon"><span><x-ui.icon name="fa-facebook"/></span></span></a>
                        @endif
                        @if ($profile->linkedin_link !== '0')
                            <a href="https://www.linkedin.com/{{ $profile->linkedin_link }}" target="_blank" rel="noopener" aria-label="LinkedIn"><span class="team-member__icon"><span><x-ui.icon name="fa-linkedin"/></span></span></a>
                        @endif
                    </div>
                @else
                    <div class="team-member__links">
                        <div class="team-member__position team-member__left">{{ $profile->first_name }} has resigned at {{ $profile->inactive }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts::app>

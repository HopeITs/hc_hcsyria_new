<?php

use App\Models\InfoDisc;
use App\Models\Profile;
use App\Support\SafeHtml;

/*
 * The pages printed QR codes open: a person's card at the address of their
 * team, and DISC's centre contacts at /qr/disc.
 */

function teamMember(array $attributes = []): Profile
{
    return Profile::query()->forceCreate([
        'position_french' => '',
        'image_path' => '/images/team/test.jpg',
        'belong_to' => 'hope',
        'rank' => 1,
        'first_name' => 'Rana',
        'last_name' => 'Haddad',
        'position' => 'Project Manager<br><br>',
        'facebook_link' => '0',
        'email' => 'rana.haddad.test',
        'linkedin_link' => '0',
        'phone' => '+963 900 000 000',
        'inactive' => '0',
        ...$attributes,
    ]);
}

dataset('team addresses', [
    'head office' => ['/team/', 'hope'],
    'head office (Homs)' => ['/team/', 'homs'],
    'Homs centre' => ['/homs/hope/team/', 'hope_h'],
    'Damascus centre' => ['/damascus/hope/team/', 'hope_d'],
    'Latakia centre' => ['/latakia/hope/team/', 'hope_l'],
    'Study Zone' => ['/projects/study-zone/team/', 'study'],
    'DISC' => ['/projects/disc/team/', 'disc'],
    'Children University' => ['/projects/childrenuni/team/', 'children'],
    'LEAP' => ['/projects/leap/team/', 'leap'],
]);

it('shows the card of a member of the address\'s team', function (string $prefix, string $group) {
    teamMember(['belong_to' => $group]);

    $this->get($prefix.'rana.haddad.test')
        ->assertOk()
        ->assertSee('<title>Rana Haddad</title>', false)
        ->assertSeeInOrder(['MEET THE TEAM', 'src="/images/team/test.jpg"', 'Rana Haddad', 'Project Manager'], false);
})->with('team addresses');

it('sends an unknown name to the home page', function (string $prefix) {
    $this->get($prefix.'nobody.here')->assertRedirect('/home');
})->with('team addresses');

it('does not find a person at another team\'s address', function () {
    teamMember(['belong_to' => 'disc']);

    $this->get('/projects/leap/team/rana.haddad.test')->assertRedirect('/home');
    $this->get('/projects/disc/team/rana.haddad.test')->assertOk();
});

it('prefers the head office to Homs at /team/{id}, as legacy did', function () {
    teamMember(['belong_to' => 'homs', 'position' => 'Homs copy', 'rank' => 0]);
    teamMember(['belong_to' => 'hope', 'position' => 'Head office copy', 'rank' => 9]);

    $this->get('/team/rana.haddad.test')->assertSee('Head office copy')->assertDontSee('Homs copy');
});

it('links the e-mail and phone, and Facebook and LinkedIn only when the person has them', function () {
    teamMember(['facebook_link' => 'rana.h', 'linkedin_link' => '0']);

    $this->get('/team/rana.haddad.test')
        ->assertSee('href="mailto:rana.haddad.test@hcsyria.org"', false)
        ->assertSee('href="tel:+963 900 000 000"', false)
        ->assertSee('href="https://www.facebook.com/rana.h"', false)
        ->assertDontSee('aria-label="LinkedIn"><span class="team-member__icon"', false);
});

it('shows when someone left, instead of their links', function () {
    teamMember(['inactive' => '31/03/2023', 'facebook_link' => 'rana.h']);

    $this->get('/team/rana.haddad.test')
        ->assertOk()
        ->assertSee('Rana has resigned at 31/03/2023')
        ->assertDontSee('mailto:rana.haddad.test', false)
        ->assertDontSee('facebook.com/rana.h', false);
});

it('keeps the line breaks and small type of a position, and nothing else', function () {
    teamMember(['position' => 'Designer<br><small onclick="x()">(Communication)</small><script>alert(1)</script>']);

    $this->get('/team/rana.haddad.test')
        ->assertSee('Designer<br><small>(Communication)</small>alert(1)', false)
        ->assertDontSee('<script>', false)
        ->assertDontSee('onclick', false);

    expect(SafeHtml::text('<small>a</small>'))->toBe('a');
});

it('lists the DISC centres in order, with their phone, Facebook page and map', function () {
    $centres = InfoDisc::query()->orderBy('id')->get();
    expect($centres)->not->toBeEmpty();

    $page = $this->get('/qr/disc')
        ->assertOk()
        ->assertSee('<title>Social Media Links</title>', false)
        ->assertSee('DEVELOPMENT IMPACT')
        ->assertSeeInOrder($centres->pluck('city')->all())
        ->assertSee('href="'.route('public.disc_home').'"', false)
        ->assertSee('CHRISTIAN HOPE CENTER');

    foreach ($centres as $centre) {
        $page->assertSee('href="tel:+'.$centre->phone.'"', false)
            ->assertSee('href="'.e($centre->facebook).'"', false)
            ->assertSee('href="'.e($centre->location).'"', false);
    }
});

it('leaves the team list and the Christian Youth cards unported', function () {
    $this->get('/team')->assertNotFound();
    $this->get('/christianyouth/someone')->assertNotFound();
});

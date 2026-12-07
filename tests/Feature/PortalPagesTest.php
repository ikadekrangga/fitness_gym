<?php

use Inertia\Testing\AssertableInertia as Assert;

test('a member can open the history page', function () {
    actingAsRole('customer');

    $this->get(route('portal.history'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('portal/History'));
});

test('back office users cannot open the member history page', function () {
    actingAsRole('staff');

    $this->get(route('portal.history'))->assertForbidden();
});

test('pages always render in light mode, even with a dark appearance cookie', function () {
    actingAsRole('customer');

    $this->withUnencryptedCookie('appearance', 'dark')
        ->get(route('portal'))
        ->assertOk()
        ->assertDontSee('class="dark"', false)
        ->assertSee('<meta name="color-scheme" content="light">', false);
});

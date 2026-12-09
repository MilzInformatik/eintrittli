<?php

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

it('links to the privacy policy below the registration form', function () {
    config(['app.privacy_policy_url' => 'https://example.com/datenschutz']);

    $event = Event::factory()->create();

    $this->get(route('register', ['code' => $event->code]))
        ->assertOk()
        ->assertSee('href="https://example.com/datenschutz"', escape: false)
        ->assertSee(__('Privacy policy'));
});

it('hides the privacy policy link when no url is configured', function () {
    config(['app.privacy_policy_url' => null]);

    $event = Event::factory()->create();

    $this->get(route('register', ['code' => $event->code]))
        ->assertOk()
        ->assertDontSee(__('Privacy policy'));
});

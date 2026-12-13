<?php

use App\Models\Event;

test('the hero links to membership and to registration for the featured upcoming event', function () {
    Event::factory()->create(['starts_at' => now()->addWeek()]);
    $reunion = Event::factory()->featured()->create(['starts_at' => now()->addMonth()]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['href="'.route('register').'"', 'Get Membership'], false)
        ->assertSeeInOrder(['href="'.route('events.signup.login', $reunion).'"', 'Reunion Register'], false);
});

test('reunion register points to the event page once registration has closed', function () {
    $reunion = Event::factory()->create([
        'starts_at' => now()->addMonth(),
        'registration_closes_at' => now()->subDay(),
    ]);

    $this->get(route('home'))
        ->assertSeeInOrder(['href="'.route('events.show', $reunion).'"', 'Reunion Register'], false);
});

test('reunion register points to the events list when no event is coming up', function () {
    Event::factory()->past()->create();

    $this->get(route('home'))
        ->assertSeeInOrder(['href="'.route('events.index').'"', 'Reunion Register'], false);
});

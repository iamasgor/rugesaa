<?php

use App\Models\CommitteeMember;
use App\Models\GovernanceDocument;
use App\Models\MembershipPlan;

test('the home page shows current paid plan prices', function () {
    MembershipPlan::factory()->create(['name' => 'General member', 'price' => 5000, 'duration_months' => 12]);
    MembershipPlan::factory()->lifetime()->create(['name' => 'Life member', 'price' => 10000]);
    MembershipPlan::factory()->free()->create(['name' => 'Student associate']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Stay on the map.')
        ->assertSeeInOrder(['General member', 'BDT 5,000', 'Life member', 'BDT 10,000'])
        ->assertDontSee('Student associate');
});

test('the home page hero shows the highlights carousel', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-hero-carousel', false)
        ->assertSeeInOrder(['Knowledge Without Boundaries', 'Reunions That Bring Us Back', 'Mentor the Next Cohort'])
        ->assertSee('aria-label="Next slide"', false);
});

test('the about page lists the committee and governance documents', function () {
    CommitteeMember::factory()->featured()->create(['name' => 'Ayesha Siddiqua', 'position' => 'President']);
    CommitteeMember::factory()->create(['name' => 'Kamal Hossain', 'position' => 'Events Secretary']);
    GovernanceDocument::factory()->create(['title' => 'RUGESAA constitution', 'file_path' => 'documents/constitution.pdf']);

    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Ayesha Siddiqua')
        ->assertSee('Events Secretary · Kamal Hossain')
        ->assertSee('RUGESAA constitution')
        ->assertSee('documents/constitution.pdf');
});

test('the about page hides committee and documents sections until they are added', function () {
    $this->get(route('about'))
        ->assertOk()
        ->assertDontSee('Executive committee')
        ->assertDontSee('Constitution &amp; reports', false);
});

test('the contact page shows the department office and hides unset association details', function () {
    config(['rugesaa.email' => null, 'rugesaa.phone' => null, 'rugesaa.social' => []]);

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('lrsarker@ru.ac.bd')
        ->assertDontSee('RUGESAA secretariat')
        ->assertDontSee('aria-label="Social media"', false);
});

test('configured social links appear on the contact page', function () {
    config(['rugesaa.social' => ['Facebook' => 'https://facebook.com/rugesaa']]);

    $this->get(route('contact'))->assertSee('https://facebook.com/rugesaa');
});

test('the old membership page redirects to registration', function () {
    $this->get('/membership')->assertRedirect(route('register'));
});

test('the registration form preselects the plan given in the link', function () {
    MembershipPlan::factory()->create(['slug' => 'general', 'name' => 'General member']);
    $life = MembershipPlan::factory()->lifetime()->create(['slug' => 'life', 'name' => 'Life member']);

    $this->get(route('register', ['plan' => 'life']))
        ->assertSee('value="'.$life->id.'" checked', false);
});

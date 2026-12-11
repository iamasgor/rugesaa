<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\AlumniProfileController;
use App\Http\Controllers\BatchRepresentativeController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\EventSignupController;
use App\Http\Controllers\FundsOverviewController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MembershipCheckoutController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\MembershipRegistrationController;
use App\Http\Controllers\MembershipRenewalController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PayStationCallbackController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/about', AboutController::class)->name('about');
Route::get('/membership', MembershipController::class)->name('membership');
Route::get('/representatives', BatchRepresentativeController::class)->name('representatives');
Route::get('/alumni/{profile}', AlumniProfileController::class)->name('alumni.show');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{event}/register', [EventSignupController::class, 'show'])->name('events.signup');
Route::get('/events/{event}/register/login', [EventSignupController::class, 'login'])->middleware('auth')->name('events.signup.login');
Route::post('/events/{event}/register', [EventSignupController::class, 'store'])->middleware(['guest', 'throttle:6,1'])->name('events.signup.store');
Route::get('/events/{event}/calendar.ics', [EventController::class, 'calendar'])->name('events.calendar');
Route::get('/memories', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/memories/{album}', [GalleryController::class, 'show'])->name('gallery.show');
Route::permanentRedirect('/gallery', '/memories');
Route::permanentRedirect('/gallery/{album}', '/memories/{album}');
Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{post}', [NewsController::class, 'show'])->name('news.show');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
Route::middleware('guest')->group(function () {
    Route::get('/register', [MembershipRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [MembershipRegistrationController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
});
Route::middleware('signed')->group(function () {
    Route::get('/memberships/{membership}/status', [MembershipRegistrationController::class, 'status'])->name('memberships.status');
    Route::post('/memberships/{membership}/status/pay', [MembershipRegistrationController::class, 'pay'])->name('memberships.status.pay');
});
Route::get('/donate', [DonationController::class, 'show'])->name('donate');
Route::post('/donate', [DonationController::class, 'store'])->middleware('throttle:donations')->name('donate.store');
Route::get('/funds/advertisement', [AdvertisementController::class, 'show'])->name('advertise');
Route::post('/funds/advertisement', [AdvertisementController::class, 'store'])->middleware('throttle:donations')->name('advertise.store');
Route::get('/funds/overview', FundsOverviewController::class)->name('funds.overview');

Route::middleware('auth')->group(function () {
    Route::get('/memberships/{membership}/checkout', [MembershipCheckoutController::class, 'show'])->name('memberships.checkout');
    Route::post('/memberships/{membership}/checkout', [MembershipCheckoutController::class, 'store'])->name('memberships.pay');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/portal', PortalController::class)->name('portal');
    Route::post('/memberships/renewal', [MembershipRenewalController::class, 'store'])->name('memberships.renew');
    Route::get('/portal/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/portal/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/directory', DirectoryController::class)->name('directory');
    Route::get('/portal/events', [PortalController::class, 'events'])->name('portal.events');
    Route::post('/events/{event}/registration', [EventRegistrationController::class, 'store'])->name('events.register');
    Route::post('/events/{event}/registration/payment', [EventRegistrationController::class, 'pay'])->name('events.registration.pay');
    Route::delete('/events/{event}/registration', [EventRegistrationController::class, 'destroy'])->name('events.registration.destroy');
});

Route::match(['get', 'post'], '/payments/paystation/callback', PayStationCallbackController::class)->name('payments.paystation.callback');

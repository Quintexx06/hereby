<?php

use App\Http\Controllers\Auth\WelcomeLinkController;
use App\Http\Controllers\Billing\StripeWebhookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LinkVisitController;
use App\Http\Controllers\Marketing\SitemapController;
use App\Http\Controllers\Marketing\TopicPageController;
use App\Http\Controllers\SampleSiteController;
use App\Http\Controllers\StoreInquiryController;
use App\Http\Controllers\VenueDemoController;
use App\Http\Controllers\VenueDemoReplyController;
use App\Http\Controllers\VenueDemoSeenController;
use App\Http\Controllers\VenuePageController;
use App\Http\Controllers\WelcomeController;
use App\Http\Middleware\PreventIndexing;
use App\Http\Middleware\UseSwissGerman;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');
Route::post('stripe/webhook', StripeWebhookController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('stripe.webhook');
Route::post('fragen', StoreInquiryController::class)->middleware('throttle:inquiries')->name('inquiries.store');
// A pitch mail's plain link, «?von=<ref>», shown in a browser (spec 2026-12-01-demo-opens).
Route::post('besuch', LinkVisitController::class)->middleware('throttle:invitations')->name('visits.store');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::middleware(UseSwissGerman::class)->group(function () {
    Route::inertia('datenschutz', 'legal/Privacy')->name('legal.privacy');
    Route::inertia('impressum', 'legal/Imprint')->name('legal.imprint');
    Route::get('orte/{partner:slug}', [VenuePageController::class, 'show'])->name('venues.show');
    // A signed sales demo for a venue we want to win (no account, 90 days).
    Route::middleware(['throttle:invitations', PreventIndexing::class])->group(function (): void {
        Route::get('beispiel/{legacy}', [SampleSiteController::class, 'legacy'])->whereIn('legacy', ['atelier', 'panorama'])->name('samples.legacy');
        Route::get('beispiel/{template}', [SampleSiteController::class, 'show'])->name('samples.show');
        Route::get('beispiel/{template}/antworten', [SampleSiteController::class, 'reply'])->name('samples.reply');
        Route::put('beispiel/{template}/antworten', [SampleSiteController::class, 'update'])->name('samples.reply.update');
        Route::get('beispiel/{template}/kalender.ics', [SampleSiteController::class, 'calendar'])->name('samples.calendar');
    });
    Route::get('demo/{partner:slug}', VenueDemoController::class)
        ->middleware(['throttle:invitations', PreventIndexing::class])
        ->name('venues.demo');
    Route::middleware(['throttle:invitations', PreventIndexing::class])->group(function (): void {
        Route::get('demo/{partner:slug}/antworten', [VenueDemoReplyController::class, 'show'])->name('venues.demo.reply');
        Route::put('demo/{partner:slug}/antworten', [VenueDemoReplyController::class, 'update'])->name('venues.demo.reply.update');
        Route::get('demo/{partner:slug}/kalender.ics', [VenueDemoReplyController::class, 'calendar'])->name('venues.demo.calendar');
        // The browser says the demo was on screen; scanners don't (spec 2026-12-01-demo-opens).
        Route::post('demo/{partner:slug}/gesehen', VenueDemoSeenController::class)->name('venues.demo.seen');
    });
    Route::get('{slug}', TopicPageController::class)
        ->whereIn('slug', TopicPageController::slugs())
        ->name('topics.show');
    Route::post('orte/{partner:slug}/anfrage', [VenuePageController::class, 'store'])
        ->middleware('throttle:inquiries')
        ->name('venues.enquiry');
});

/*
| The couple's side speaks Swiss German, so validation, flash and relative
| dates match the page. Guest links set the household's own locale.
*/
Route::middleware(UseSwissGerman::class)->group(function () {
    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

    // A welcome mail's link to choose a password (seven days, signed).
    Route::get('willkommen/{user}', WelcomeLinkController::class)
        ->middleware(['signed', PreventIndexing::class])
        ->name('welcome-link');

    require __DIR__.'/settings.php';
    require __DIR__.'/weddings.php';
    require __DIR__.'/admin.php';
    require __DIR__.'/partners.php';
});

require __DIR__.'/invitations.php';

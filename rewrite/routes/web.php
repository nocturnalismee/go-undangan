<?php

use App\Http\Controllers\PublicInvitationController;
use App\Http\Controllers\PublicSitemapController;
use App\Support\InvitationSlug;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified', 'tenant.context'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

Route::get('/preview/{slug}', [PublicInvitationController::class, 'preview'])
    ->middleware(['auth', 'tenant.context'])
    ->where('slug', InvitationSlug::ROUTE_PATTERN)
    ->name('invitation.preview');

Route::post('/{slug}/rsvp', [PublicInvitationController::class, 'storeRsvp'])
    ->middleware('throttle:invitation-rsvp')
    ->where('slug', InvitationSlug::ROUTE_PATTERN)
    ->name('invitation.rsvp');

Route::get('/sitemap.xml', [PublicSitemapController::class, 'index'])
    ->name('sitemap');

Route::get('/{slug}/ics', [PublicInvitationController::class, 'ics'])
    ->where('slug', InvitationSlug::ROUTE_PATTERN)
    ->name('invitation.ics');

Route::get('/{slug}', [PublicInvitationController::class, 'show'])
    ->where('slug', InvitationSlug::ROUTE_PATTERN)
    ->name('invitation.show');

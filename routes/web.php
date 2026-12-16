<?php

use App\Http\Controllers\CampaignViewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DismissNotificationController;
use App\Http\Controllers\InviteAcceptController;
use App\Http\Controllers\InviteShowController;
use App\Http\Controllers\SsoCallbackController;
use App\Http\Controllers\UnsubscribeController;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Socialite;

Route::view('/', 'welcome')->name('home');

Route::match(['get', 'post'], '/unsubscribe/{subscriber}', UnsubscribeController::class)
    ->middleware('signed')
    ->name('unsubscribe');

Route::get('/campaigns/{campaign}/view/{subscriber}', CampaignViewController::class)
    ->middleware('signed')
    ->name('campaigns.view');

Route::pattern('token', '[A-Za-z0-9]{64}');
Route::get('invites/{token}', InviteShowController::class)
    ->name('invites.show');
Route::post('invites/{token}', InviteAcceptController::class)
    ->name('invites.accept');

Route::get('auth/redirect', fn () => Socialite::driver('authelia')->redirect())
    ->name('auth.redirect');

Route::get('auth/callback', SsoCallbackController::class)
    ->name('auth.callback');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::post('notifications/{id}/dismiss', DismissNotificationController::class)->name('notifications.dismiss');
    Route::livewire('kb', 'pages::kb.index')->name('kb.index');
    Route::livewire('kb/{article:slug}', 'pages::kb.show')->name('kb.show');
    Route::livewire('newsletter', 'pages::newsletter.index')->name('newsletter.index');
    Route::livewire('newsletter/{campaign}', 'pages::newsletter.show')->name('newsletter.show');
});

require __DIR__.'/settings.php';

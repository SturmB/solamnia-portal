<?php

use App\Http\Middleware\RequiresLocalPassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function (): void {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');
    Route::livewire('settings/password', 'pages::settings.password')->name('password.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            RequiresLocalPassword::class,
            'password.confirm',
        ])
        ->name('security.edit');
});

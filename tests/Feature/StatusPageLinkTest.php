<?php

use App\Models\User;
use Illuminate\Support\Str;

it('links visitors to the Status page from public pages', function (string $url): void {
    $this->get($url)
        ->assertOk()
        ->assertSee('href="https://status.solamnia.tv/"', false);
})->with([
    'landing' => fn (): string => route('home'),
    'invite' => fn (): string => route('invites.show', Str::random(64)),
    'login' => fn (): string => route('login'),
]);

it('links Members to the Status page from signed-in pages', function (string $routeName): void {
    $this->actingAs(User::factory()->sso()->create())
        ->get(route($routeName))
        ->assertOk()
        ->assertSee('href="https://status.solamnia.tv/"', false);
})->with(['dashboard', 'kb.index', 'password.confirm']);

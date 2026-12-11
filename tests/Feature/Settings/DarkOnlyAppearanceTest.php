<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();

    config([
        'services.lldap.base_url' => 'http://lldap',
        'services.lldap.username' => 'solamnia-portal-svc',
        'services.lldap.password' => 'svc-secret',
    ]);
});

test('the appearance settings route no longer exists', function (): void {
    $this->actingAs(User::factory()->create());

    $this->get('/settings/appearance')->assertNotFound();
});

test('settings pages offer no appearance switcher', function (): void {
    $this->actingAs(User::factory()->create());

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Appearance')
        ->assertDontSee('flux.appearance');
});

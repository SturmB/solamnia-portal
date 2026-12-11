<?php

use App\Models\User;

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

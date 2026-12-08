<?php

use App\Models\User;

test("the password page links to Authelia's reset flow", function () {
    config(['services.authelia.base_url' => 'http://auth']);
    $member = User::factory()->sso()->create();

    $this->actingAs($member)
        ->get(route('password.edit'))
        ->assertOk()
        ->assertSee('http://auth/reset-password/step1');
});

test('an account with no LLDAP identity has no password page', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('password.edit'))
        ->assertNotFound();
});

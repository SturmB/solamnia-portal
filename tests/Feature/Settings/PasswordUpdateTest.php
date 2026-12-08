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

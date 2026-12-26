<?php

use App\Actions\EndMembership;
use App\Enums\DepartureReason;
use App\Models\User;

test('records a departure when a Member leaves', function () {
    $this->freezeSecond();

    $member = User::factory()->sso()->create();

    $this->actingAs($member);

    $departure = app(EndMembership::class)->leave($member);

    expect($departure->fresh())
        ->original_user_id->toBe($member->id)
        ->username->toBe($member->username)
        ->email->toBe($member->email)
        ->oidc_sub->toBe($member->oidc_sub)
        ->reason->toBe(DepartureReason::Leaving)
        ->ended_at->toEqual(now());
});

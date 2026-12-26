<?php

namespace App\Actions;

use App\Enums\DepartureReason;
use App\Models\Departure;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class EndMembership
{
    public function leave(User $member): Departure
    {
        throw_unless($member->is(auth()->user()) && $member->canLeaveSolamnia(), AuthorizationException::class);

        return Departure::firstOrCreate(
            ['original_user_id' => $member->id],
            [
                'username' => $member->username,
                'email' => $member->email,
                'oidc_sub' => $member->oidc_sub,
                'reason' => DepartureReason::Leaving,
                'ended_at' => now(),
            ]
        );
    }
}

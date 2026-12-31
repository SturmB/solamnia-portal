<?php

namespace App\Actions;

use App\Enums\DepartureReason;
use App\Models\Departure;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class EndMembership
{
    public function leave(User $member): Departure
    {
        throw_unless($member->is(auth()->user()) && $member->canLeaveSolamnia(), AuthorizationException::class);

        return $this->recordDeparture($member, DepartureReason::Leaving);
    }

    public function remove(User $admin, User $member): Departure
    {
        throw_unless(
            $admin->is(auth()->user()) && $admin->is_admin && ! $member->is_admin,
            AuthorizationException::class,
        );

        return $this->recordDeparture($member, DepartureReason::Removal);
    }

    private function recordDeparture(User $member, DepartureReason $reason): Departure
    {
        $departure = Departure::firstOrCreate(
            ['original_user_id' => $member->id],
            [
                'username' => $member->username,
                'email' => $member->email,
                'oidc_sub' => $member->oidc_sub,
                'reason' => $reason,
                'ended_at' => now(),
            ]
        );

        $member->delete();
        DB::table('sessions')->where('user_id', $member->id)->delete();
        $member->notifications()->delete();
        Subscriber::where('email', $member->email)->delete();

        return $departure;
    }
}

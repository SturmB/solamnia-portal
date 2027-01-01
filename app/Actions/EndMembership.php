<?php

namespace App\Actions;

use App\Enums\DepartureReason;
use App\Enums\DirectoryIdentityStatus;
use App\Exceptions\LldapException;
use App\Models\Departure;
use App\Models\Invite;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Lldap;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class EndMembership
{
    public function __construct(private readonly Lldap $lldap) {}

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

        // Delete by query: logging out saves this same object, which would
        // insert the account again if the model knew it had been deleted.
        // Using this instead of `$member->delete()` ensures the model
        // doesn't know it has been deleted.
        User::whereKey($member->id)->delete();
        DB::table('sessions')->where('user_id', $member->id)->delete();
        Invite::query()->pending()->where('email', $member->email)->get()->each->revoke();
        $member->notifications()->delete();
        Subscriber::where('email', $member->email)->delete();

        if ($departure->wasRecentlyCreated) {
            $this->cleanUpDirectory($departure);
        }

        return $departure;
    }

    private function cleanUpDirectory(Departure $departure): void
    {
        $status = $departure->checkDirectoryIdentity($this->lldap);

        if ($departure->username === null || $status === DirectoryIdentityStatus::NeedsReview) {
            return;
        }

        if ($status === DirectoryIdentityStatus::Verified) {
            try {
                $this->lldap->deleteUser($departure->username);
            } catch (LldapException $e) {
                report($e);

                return;
            }
        }

        $departure->update(['directory_cleaned_at' => now()]);
    }
}

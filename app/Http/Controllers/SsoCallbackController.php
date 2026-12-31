<?php

namespace App\Http\Controllers;

use App\Exceptions\LldapException;
use App\Models\Departure;
use App\Models\User;
use App\Services\Lldap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class SsoCallbackController extends Controller
{
    /**
     * Complete a Member login federated through Authelia.
     *
     * Membership is presence in the LLDAP `members` group; the local row is a
     * shadow of that identity, bound by the OIDC subject claim (ADR-0004).
     * Authorization stays local: is_admin is never written from a claim.
     */
    public function __invoke(Lldap $lldap): RedirectResponse
    {
        try {
            $claims = Socialite::driver('authelia')->user();
        } catch (InvalidStateException) {
            return to_route('login');
        }

        // Fail closed: without the groups scope the claim arrives as null,
        // which must refuse like any other login outside `members`.
        abort_unless(
            in_array('members', $claims->groups ?? [], true),
            403,
            __('You are not a Member of the portal. Contact the Admin.'),
        );

        // The email is the shadow row's address and its bootstrap key, so a
        // claim set without one cannot become a Member.
        abort_if(
            in_array($claims->getEmail(), [null, ''], true),
            403,
            __('Your account has no email address. Contact the Admin.'),
        );

        $email = Str::lower($claims->getEmail());
        $member = User::where('oidc_sub', $claims->getId())->first()
            ?? User::where('email', $email)->first()
            ?? new User;

        // A row bound to a different subject is never re-bound by email —
        // matching by email is a one-time bootstrap, not a standing key —
        // and never duplicated: refuse instead of hitting the unique index.
        abort_if(
            $member->oidc_sub !== null && $member->oidc_sub !== $claims->getId(),
            403,
            __('This email address already belongs to another Member. Contact the Admin.'),
        );

        if ($member->oidc_sub === null) {
            $username = $claims->preferred_username ?? abort(403);

            try {
                $directoryUser = $lldap->findUser($username);
            } catch (LldapException $e) {
                report($e);

                abort(503, __('We could not verify your membership. Please try again in a few minutes.'));
            }

            abort_if(
                $directoryUser === null || Str::lower($directoryUser['email']) !== $email,
                403,
                __('You are not a Member of the portal. Contact the Admin.'),
            );
        }

        if (! $member->exists) {
            // A departed Member returns only through a new Invite, even while
            // their directory entry awaits cleanup (ADR-0009).
            abort_if(
                Departure::where('oidc_sub', $claims->getId())
                    ->orWhere('username', $claims->preferred_username)
                    ->exists(),
                403,
                __('You are not a Member of the portal. Contact the Admin.'),
            );

            // Stamped, not confirmed: the address was asserted by the Admin in
            // the directory, a stronger claim than a self-service loop.
            $member->email_verified_at = now();
        }

        $member->fill([
            'name' => $claims->getName(),
            'email' => $email,
            'oidc_sub' => $claims->getId(),
            'username' => $claims->preferred_username ?? null,
        ])->save();

        Auth::login($member, remember: true);

        session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}

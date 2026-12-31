<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Contracts\MediaServer;
use App\Enums\InviteStatus;
use App\Exceptions\LldapException;
use App\Jobs\ShareMediaLibraries;
use App\Models\Invite;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\MediaServerInviteComing;
use App\Services\Lldap;
use App\Services\Pushover;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class InviteAcceptController extends Controller
{
    use PasswordValidationRules;

    public function __construct(private readonly Pushover $pushover) {}

    public function __invoke(Request $request, string $token, Lldap $lldap, MediaServer $mediaServer): View|RedirectResponse
    {
        $request->merge(['username' => Str::lower($request->string('username'))]);

        $invite = Invite::findByPlainToken($token);
        if ($invite?->status() !== InviteStatus::Pending) {
            return view('invite.invalid');
        }

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'regex:'.Invite::USERNAME_PATTERN,
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'password' => $this->memberPasswordRules(),
        ], [
            'username.regex' => 'The username must start with a lowercase letter and contain only lowercase letters, numbers, dots, underscores, or hyphens.',
        ]);

        $username = $validated['username'];
        $name = $validated['name'];

        if (User::where('username', $username)->exists()) {
            throw $this->usernameTaken();
        }

        try {
            $existingUser = $lldap->findUser($username);

            if ($existingUser !== null && strcasecmp($existingUser['email'], $invite->email) !== 0) {
                throw $this->usernameTaken();
            }

            if ($existingUser === null) {
                try {
                    $lldap->createUser($username, $invite->email, $name);
                } catch (LldapException $e) {
                    throw $e->isDuplicateUser() ? $this->usernameTaken() : $e;
                }
            }

            $lldap->setPassword($username, $validated['password']);

            $lldap->addUserToGroup($username, Lldap::MEMBERS_GROUP);
        } catch (LldapException $e) {
            // ponytail: a user created *and* grouped by an earlier attempt whose stamp then
            // failed lands here on every retry (LLDAP refuses the second group-add). Rare
            // enough to leave to the Pushover; sniff the group-add error too if it ever bites.
            $this->pushover->send(
                'Invite provisioning failed',
                "Could not provision {$username} for {$invite->email}. Their link still works. LLDAP said: {$e->getMessage()}",
                priority: 1,
            );

            return view('invite.retry', [
                'invite' => $invite,
                'token' => $token,
                'username' => $username,
            ]);
        }

        if (! $invite->accept($username)) {
            return view('invite.invalid');
        }

        /** @var User|null $member */
        $member = rescue(
            fn () => User::where('email', $invite->email)->firstOr(fn () => User::forceCreate([
                'name' => $name,
                'username' => $username,
                'email' => $invite->email,
                'email_verified_at' => now(),
            ])),
            fn (Throwable $e) => $this->reportFollowUp(
                "Could not write the users row for {$invite->email} ({$username}). Verify account ownership manually using the accepted Invite, then share the libraries with them by hand.",
                $e,
            ),
        );

        rescue(
            fn () => Subscriber::firstOrCreate(['email' => $invite->email], ['name' => $name]),
            fn (Throwable $e) => $this->reportFollowUp(
                "Could not create the Subscriber for {$invite->email} ({$username}). Add them to the newsletter by hand.",
                $e,
            ),
        );

        if ($member !== null) {
            rescue(
                fn () => ShareMediaLibraries::dispatch($member),
                fn (Throwable $e) => $this->reportFollowUp(
                    "Could not queue the media-server share for {$invite->email} ({$username}). Share the libraries with them by hand.",
                    $e,
                ),
            );
        }

        if ($member !== null && $mediaServer->isConfigured()) {
            rescue(
                fn () => $member->notify(new MediaServerInviteComing),
                fn (Throwable $e) => $this->reportFollowUp(
                    "Could not leave the media-server notice for {$invite->email} ({$username}). Tell them to watch for the Plex email.",
                    $e,
                ),
            );
        }

        $this->pushover->send(
            "{$username} accepted their invite",
            "{$invite->email} is now the Member {$username}.",
        );

        return to_route('auth.redirect');
    }

    private function usernameTaken(): ValidationException
    {
        return ValidationException::withMessages([
            'username' => 'The username is taken. Please choose another.',
        ]);
    }

    private function reportFollowUp(string $message, Throwable $e): void
    {
        $this->pushover->send(
            'Invite follow-up failed',
            "{$message} The error was: {$e->getMessage()}",
            priority: 1
        );
    }
}

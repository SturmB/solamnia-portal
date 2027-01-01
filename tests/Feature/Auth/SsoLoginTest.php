<?php

use App\Enums\DepartureReason;
use App\Models\Departure;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as OidcUser;

/**
 * A claim set shaped exactly as the Authelia provider maps it: `id` carries
 * the subject claim, and `groups` is always present — null when the scope
 * was not granted, never absent.
 *
 * @param  array<string, mixed>  $overrides
 */
function autheliaUser(array $overrides = []): OidcUser
{
    return OidcUser::fake([
        'id' => 'authelia-sub-1',
        'email' => 'member@example.com',
        'name' => 'Test Member',
        'preferred_username' => 'testmember',
        'groups' => ['members'],
        ...$overrides,
    ]);
}

/**
 * @param  list<array{id: string, email: string}>  $users
 */
function fakeLldapUsers(array $users): void
{
    Http::fake([
        'lldap/auth/simple/login' => Http::response(['token' => 'jwt-abc']),
        'lldap/api/graphql' => Http::response([
            'data' => ['users' => $users],
        ]),
    ]);
}

beforeEach(function (): void {
    Http::preventStrayRequests();

    config([
        'services.lldap.base_url' => 'https://lldap',
        'services.lldap.username' => 'solamnia-portal-svc',
        'services.lldap.password' => 'svc-secret',
    ]);
});

test('a first SSO login fails gracefully when LLDAP is unreachable', function (): void {
    Http::fake([
        'lldap/*' => Http::failedConnection(),
    ]);

    Socialite::fake('authelia', autheliaUser());

    $this->get(route('auth.callback'))
        ->assertServiceUnavailable();

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('an existing account is bound by email on first sso login', function (): void {
    $admin = User::factory()->admin()->create([
        'email' => 'admin@example.com',
    ]);

    fakeLldapUsers([
        ['id' => 'testmember', 'email' => 'admin@example.com'],
    ]);

    Socialite::fake('authelia', autheliaUser([
        'email' => 'admin@example.com',
    ]));

    $response = $this->get(route('auth.callback'));

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($admin);

    expect(User::count())->toBe(1)
        ->and($admin->refresh()->oidc_sub)->toBe('authelia-sub-1')
        ->and($admin->is_admin)->toBeTrue();
});

test('an eager shadow row from an accepted Invite is bound on first sso login', function (string $claimedEmail): void {
    $shadow = User::factory()->create([
        'username' => 'testmember',
        'email' => 'member@example.com',
        'password' => null,
        'oidc_sub' => null,
    ]);

    fakeLldapUsers([
        ['id' => 'testmember', 'email' => 'member@example.com'],
    ]);

    Socialite::fake('authelia', autheliaUser(['email' => $claimedEmail]));

    $this->get(route('auth.callback'))
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($shadow);
    expect(User::count())->toBe(1)
        ->and($shadow->refresh()->oidc_sub)->toBe('authelia-sub-1')
        ->and($shadow->username)->toBe('testmember')
        ->and($shadow->email)->toBe('member@example.com')
        ->and($shadow->password)->toBeNull();
})->with(['member@example.com', 'Member@Example.com']);

test('a login without the members group is refused and creates nothing', function (?array $groups): void {
    Socialite::fake('authelia', autheliaUser([
        'groups' => $groups,
    ]));

    $response = $this->get(route('auth.callback'));

    $response->assertForbidden();
    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'not in the group' => [['lldap_admin']],
    'groups scope missing' => [null],
]);

test('a login without an email claim is refused and creates nothing', function (?string $email): void {
    Socialite::fake('authelia', autheliaUser([
        'email' => $email,
    ]));

    $this->get(route('auth.callback'))->assertForbidden();

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'claim missing' => [null],
    'claim empty' => [''],
]);

test('a first SSO login without a username is refused', function (): void {
    Socialite::fake('authelia', autheliaUser([
        'preferred_username' => null,
    ]));

    $this->get(route('auth.callback'))->assertForbidden();

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('a former Member cannot return through stale SSO claims', function (array $users): void {
    fakeLldapUsers($users);

    Socialite::fake('authelia', autheliaUser());

    $this->get(route('auth.callback'))
        ->assertForbidden();

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
})->with([
    'identity deleted' => [
        [],
    ],
    'username reused' => [
        [['id' => 'testmember', 'email' => 'someone-else@example.com']],
    ],
]);

test('a departed Member who still exists in LLDAP cannot be recreated through SSO', function (
    ?string $username,
    ?string $oidcSub,
): void {
    Departure::create([
        'original_user_id' => 1,
        'username' => $username,
        'email' => 'member@example.com',
        'oidc_sub' => $oidcSub,
        'reason' => DepartureReason::Leaving,
        'ended_at' => now(),
    ]);

    fakeLldapUsers([
        ['id' => 'testmember', 'email' => 'member@example.com'],
    ]);

    Socialite::fake('authelia', autheliaUser());

    $this->get(route('auth.callback'))
        ->assertForbidden();

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
})->with([
    'before first SSO login' => ['testmember', null],
    'after first SSO login' => [null, 'authelia-sub-1'],
]);

test('a former Member can return through a new Invite', function (): void {
    Departure::create([
        'original_user_id' => 999,
        'username' => 'testmember',
        'email' => 'member@example.com',
        'oidc_sub' => 'authelia-sub-1',
        'reason' => DepartureReason::Leaving,
        'ended_at' => now()->subYear(),
    ]);

    $member = User::factory()->create([
        'username' => 'testmember',
        'email' => 'member@example.com',
        'password' => null,
        'oidc_sub' => null,
    ]);

    fakeLldapUsers([
        ['id' => 'testmember', 'email' => 'member@example.com'],
    ]);

    Socialite::fake('authelia', autheliaUser());

    $this->get(route('auth.callback'))
        ->assertRedirectToRoute('dashboard');

    $this->assertAuthenticatedAs($member);
    expect($member->fresh()->oidc_sub)->toBe('authelia-sub-1');
});

test('stale SSO claims cannot bind to a newly invited Member', function (): void {
    $member = User::factory()->create([
        'username' => 'testmember',
        'email' => 'member@example.com',
        'password' => null,
        'oidc_sub' => null,
    ]);

    fakeLldapUsers([]);

    Socialite::fake('authelia', autheliaUser());

    $this->get(route('auth.callback'))
        ->assertForbidden();

    $this->assertGuest();

    expect($member->fresh()->oidc_sub)->toBeNull();
});

test('an unknown person in the members group is created just in time', function (): void {
    fakeLldapUsers([
        ['id' => 'testmember', 'email' => 'member@example.com'],
    ]);

    Socialite::fake('authelia', autheliaUser());

    $response = $this->get(route('auth.callback'));

    $response->assertRedirect(route('dashboard', absolute: false));

    $member = User::sole();
    $this->assertAuthenticatedAs($member);

    expect($member->oidc_sub)->toBe('authelia-sub-1')
        ->and($member->is_admin)->toBeFalse()
        ->and($member->email_verified_at)->not->toBeNull()
        ->and($member->password)->toBeNull();
});

test('a just-in-time member stores the email lowercased', function (): void {
    fakeLldapUsers([
        ['id' => 'testmember', 'email' => 'member@example.com'],
    ]);

    Socialite::fake('authelia', autheliaUser([
        'email' => 'Member@Example.com',
    ]));

    $this->get(route('auth.callback'));

    expect(User::sole()->email)->toBe('member@example.com');
});

test('a changed email updates the bound account rather than creating another', function (): void {
    $member = User::factory()->sso()->create([
        'oidc_sub' => 'authelia-sub-1',
        'email' => 'old@example.com',
    ]);

    Socialite::fake('authelia', autheliaUser([
        'email' => 'new@example.com',
    ]));

    $this->get(route('auth.callback'));

    expect(User::count())->toBe(1)
        ->and($member->refresh()->email)->toBe('new@example.com');
});

test("sso login records the member's LLDAP username", function (): void {
    $member = User::factory()->sso()->create(['oidc_sub' => 'authelia-sub-1']);

    Socialite::fake('authelia', autheliaUser());

    $this->get(route('auth.callback'));

    expect($member->fresh()->username)->toBe('testmember');
});

test('a member lands where they were going after signing in', function (): void {
    User::factory()->sso()->create(['oidc_sub' => 'authelia-sub-1']);

    $this->get(route('profile.edit'))->assertRedirect(route('login'));

    Socialite::fake('authelia', autheliaUser());

    $this->get(route('auth.callback'))
        ->assertRedirect(route('profile.edit', absolute: false));
});

test('an email belonging to another bound member is refused, not duplicated', function (): void {
    User::factory()->sso()->create([
        'oidc_sub' => 'someone-else',
        'email' => 'member@example.com',
    ]);

    Socialite::fake('authelia', autheliaUser());

    $this->get(route('auth.callback'))->assertForbidden();

    $this->assertGuest();
    expect(User::count())->toBe(1);
});

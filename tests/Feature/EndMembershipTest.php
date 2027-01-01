<?php

use App\Actions\EndMembership;
use App\Enums\DepartureReason;
use App\Enums\DirectoryIdentityStatus;
use App\Enums\InviteStatus;
use App\Models\Invite;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\MediaServerInviteComing;
use App\Services\Lldap;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();

    config([
        'services.lldap.base_url' => 'https://lldap',
        'services.lldap.username' => 'solamnia-portal-svc',
        'services.lldap.password' => 'svc-secret',
    ]);
});

test('records a departure when a Member leaves', function (): void {
    fakeAbsentDirectoryUser();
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

test('the Admin cannot leave Solamnia', function (): void {
    $admin = User::factory()->admin()->sso()->create();

    $this->actingAs($admin);

    expect(fn () => app(EndMembership::class)->leave($admin))
        ->toThrow(AuthorizationException::class);

    $this->assertDatabaseEmpty('departures');
});

test('a Member cannot leave on behalf of another Member', function (): void {
    $member = User::factory()->sso()->create();
    $otherMember = User::factory()->sso()->create();

    $this->actingAs($member);

    expect(fn () => app(EndMembership::class)->leave($otherMember))
        ->toThrow(AuthorizationException::class);

    $this->assertDatabaseEmpty('departures');
});

test('leaving twice returns the original departure', function (): void {
    $this->mock(Lldap::class)->shouldReceive('findUser')->once()->andReturnNull();
    $this->freezeSecond();

    $member = User::factory()->sso()->create();

    $this->actingAs($member);

    $action = app(EndMembership::class);

    $first = $action->leave($member);

    $this->travel(5)->minutes();

    $second = $action->leave($member);

    expect($second->is($first))->toBeTrue()
        ->and($second->fresh()->ended_at)->toEqual($first->ended_at);

    $this->assertDatabaseCount('departures', 1);
});

test('the Admin can remove a Member', function (?string $oidcSub): void {
    fakeAbsentDirectoryUser();
    $this->freezeSecond();

    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create([
        'oidc_sub' => $oidcSub,
    ]);

    $this->actingAs($admin);

    $departure = app(EndMembership::class)->remove($admin, $member);

    expect($departure->fresh())
        ->original_user_id->toBe($member->id)
        ->username->toBe($member->username)
        ->email->toBe($member->email)
        ->oidc_sub->toBe($member->oidc_sub)
        ->reason->toBe(DepartureReason::Removal)
        ->ended_at->toEqual(now());
})->with([
    'before first SSO login' => [null],
    'after first SSO login' => ['authelia-sub-1'],
]);

test('removing a Member invalidates only their sessions', function (): void {
    fakeAbsentDirectoryUser();
    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create();
    $otherMember = User::factory()->sso()->create();

    $this->actingAs($admin);

    DB::table('sessions')->insert([
        [
            'id' => 'desktop',
            'user_id' => $member->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ],
        [
            'id' => 'phone',
            'user_id' => $member->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ],
        [
            'id' => 'other',
            'user_id' => $otherMember->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ],
    ]);

    app(EndMembership::class)->remove($admin, $member);

    $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
    $this->assertDatabaseHas('sessions', ['user_id' => $otherMember->id]);
});

test('removing a Member clears only their notifications and Subscriber enrollment', function (): void {
    fakeAbsentDirectoryUser();
    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create();
    $otherMember = User::factory()->sso()->create();

    foreach ([$member, $otherMember] as $user) {
        Subscriber::factory()->create(['email' => $user->email]);
        $user->notify(new MediaServerInviteComing);
    }

    $this->actingAs($admin);

    $departure = app(EndMembership::class)->remove($admin, $member);

    $this->assertModelExists($departure);
    $this->assertDatabaseMissing('notifications', ['notifiable_id' => $member->id]);
    $this->assertDatabaseMissing('subscribers', ['email' => $member->email]);
    $this->assertDatabaseHas('notifications', ['notifiable_id' => $otherMember->id]);
    $this->assertDatabaseHas('subscribers', ['email' => $otherMember->email]);
});

test('removing a Member revokes only their pending Invite', function (): void {
    fakeAbsentDirectoryUser();

    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create();

    $invite = Invite::factory()->create(['email' => $member->email]);
    $otherInvite = Invite::factory()->create();

    $this->actingAs($admin);

    app(EndMembership::class)->remove($admin, $member);

    expect($invite->fresh()->status())->toBe(InviteStatus::Revoked)
        ->and($otherInvite->fresh()->status())->toBe(InviteStatus::Pending);
});

test('unauthorized Removal is refused', function (
    string $authenticated,
    string $initiator,
    string $target,
): void {
    $users = [
        'admin' => User::factory()->admin()->create(),
        'member' => User::factory()->sso()->create(),
        'other' => User::factory()->sso()->create(),
    ];

    $this->actingAs($users[$authenticated]);

    expect(fn () => app(EndMembership::class)->remove(
        $users[$initiator],
        $users[$target],
    ))->toThrow(AuthorizationException::class);

    $this->assertDatabaseEmpty('departures');
})->with([
    'impersonating the Admin' => ['member', 'admin', 'other'],
    'non-Admin initiating Removal' => ['member', 'member', 'other'],
    'Admin removing themselves' => ['admin', 'admin', 'admin'],
]);

test('a departure matches the directory identity before first SSO login', function (
    string $username,
    string $email,
    DirectoryIdentityStatus $expectedStatus,
): void {
    Http::fake([
        'lldap/auth/simple/login' => Http::response(['token' => 'jwt-abc']),
        'lldap/api/graphql' => Http::response([
            'data' => [
                'users' => [
                    ['id' => $username, 'email' => $email],
                ],
            ],
        ]),
    ]);

    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create([
        'username' => 'alice',
        'email' => 'alice@example.com',
        'oidc_sub' => null,
    ]);

    $this->actingAs($admin);

    $departure = app(EndMembership::class)->remove($admin, $member);

    expect($departure->checkDirectoryIdentity(app(Lldap::class)))
        ->toBe($expectedStatus);
})->with([
    'matching identity' => ['alice', 'Alice@example.com', DirectoryIdentityStatus::Verified],
    'different username' => ['bob', 'alice@example.com', DirectoryIdentityStatus::NeedsReview],
    'different email' => ['alice', 'bob@example.com', DirectoryIdentityStatus::NeedsReview],
]);

test('a missing username requires Admin review without contacting LLDAP', function (): void {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create([
        'username' => null,
    ]);

    $this->actingAs($admin);

    $departure = app(EndMembership::class)->remove($admin, $member);

    expect($departure->checkDirectoryIdentity(app(Lldap::class)))
        ->toBe(DirectoryIdentityStatus::NeedsReview);
});

test('a directory lookup distinguishes absence from malformed responses', function (
    ?array $users,
    DirectoryIdentityStatus $expectedStatus,
): void {
    Http::fake([
        'lldap/auth/simple/login' => Http::response(['token' => 'jwt-abc']),
        'lldap/api/graphql' => Http::response([
            'data' => ['users' => $users],
        ]),
    ]);

    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create();

    $this->actingAs($admin);

    $departure = app(EndMembership::class)->remove($admin, $member);

    expect($departure->checkDirectoryIdentity(app(Lldap::class)))
        ->toBe($expectedStatus);
})->with([
    'empty list' => [[], DirectoryIdentityStatus::Absent],
    'null list' => [null, DirectoryIdentityStatus::NeedsReview],
    'null entry' => [[null], DirectoryIdentityStatus::NeedsReview],
]);

test('an unreachable directory requires Admin review', function (): void {
    Http::fake([
        'lldap/*' => Http::failedConnection(),
    ]);

    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create();

    $this->actingAs($admin);

    $departure = app(EndMembership::class)->remove($admin, $member);

    expect($departure->checkDirectoryIdentity(app(Lldap::class)))
        ->toBe(DirectoryIdentityStatus::NeedsReview);
});

test('ending a Membership deletes only a verified LLDAP entry', function (
    array $responses,
    int $deletions,
    bool $cleaned,
): void {
    Http::fake([
        'lldap/auth/simple/login' => Http::response(['token' => 'jwt-abc']),
        'lldap/api/graphql' => Http::sequence($responses),
    ]);

    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create([
        'username' => 'alice',
        'email' => 'alice@example.com',
    ]);

    $this->actingAs($admin);

    $departure = app(EndMembership::class)->remove($admin, $member);

    $deleteRequests = Http::recorded(fn (Request $request): bool => $request->url() === 'https://lldap/api/graphql'
        && str_contains($request['query'], 'deleteUser')
        && $request['variables'] === ['userId' => 'alice']);

    expect($deleteRequests)->toHaveCount($deletions)
        ->and($departure->fresh()->directory_cleaned_at !== null)->toBe($cleaned);

    $this->assertModelMissing($member);
})->with([
    'verified and deleted' => [
        [
            ['data' => ['users' => [['id' => 'alice', 'email' => 'alice@example.com']]]],
            ['data' => ['deleteUser' => ['ok' => true]]],
        ],
        1,
        true,
    ],
    'already absent' => [
        [['data' => ['users' => []]]],
        0,
        true,
    ],
    'different email' => [
        [['data' => ['users' => [['id' => 'alice', 'email' => 'someone-else@example.com']]]]],
        0,
        false,
    ],
    'failed lookup' => [
        [['errors' => [['message' => 'Lookup failed']]]],
        0,
        false,
    ],
    'failed deletion' => [
        [
            ['data' => ['users' => [['id' => 'alice', 'email' => 'alice@example.com']]]],
            ['errors' => [['message' => 'Deletion failed']]],
        ],
        1,
        false,
    ],
]);

test('portal access ends before LLDAP is contacted', function (): void {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->sso()->create();

    DB::table('sessions')->insert([
        'id' => 'desktop',
        'user_id' => $member->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->mock(Lldap::class)
        ->shouldReceive('findUser')
        ->once()
        ->andReturnUsing(function () use ($member): null {
            $this->assertModelMissing($member);
            $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);

            return null;
        });

    $this->actingAs($admin);

    app(EndMembership::class)->remove($admin, $member);
});

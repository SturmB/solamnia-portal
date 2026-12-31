<?php

use App\Models\Departure;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\MediaServerInviteComing;
use App\Services\LdapConnection;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Mockery\MockInterface;

/**
 * @param  array<string, mixed>  $response
 */
function fakeLldapDeletion(User $member, array $response): void
{
    Http::fake([
        'lldap/auth/simple/login' => Http::response(['token' => 'jwt-abc']),
        'lldap/api/graphql' => Http::sequence([
            ['data' => ['users' => [['id' => $member->username, 'email' => $member->email]]]],
            Http::response($response),
        ]),
        'api.pushover.net/*' => Http::response(),
    ]);
}

beforeEach(function (): void {
    Http::preventStrayRequests();

    config([
        'services.lldap.base_url' => 'http://lldap',
        'services.lldap.username' => 'solamnia-portal-svc',
        'services.lldap.password' => 'svc-secret',
        'services.pushover.token' => 'test-token',
        'services.pushover.user' => 'test-user',
    ]);
});

test('profile page is displayed', function (): void {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('the Admin is not offered the option to leave', function (): void {
    $html = $this->actingAs(User::factory()->admin()->create(['username' => 'admin']))
        ->get(route('profile.edit'))
        ->assertOk()
        ->getContent();

    expect(Str::squish($html))
        ->not->toContain('Delete account')
        ->not->toContain('Leave Solamnia');
});

test('ineligible users cannot leave Solamnia', function (array $attributes): void {
    $user = User::factory()->create($attributes);

    $this->actingAs($user);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertForbidden();

    $this->assertModelExists($user);
    $this->assertAuthenticatedAs($user);
})->with([
    'Admin with an LLDAP identity' => [['is_admin' => true, 'username' => 'admin']],
    'non-Admin without an LLDAP identity' => [['is_admin' => false, 'username' => null]],
]);

test('a Member can leave Solamnia', function (): void {
    $this->mock(LdapConnection::class, function (MockInterface $mock): void {
        $mock->shouldReceive('bind')->once()->andReturnTrue();
    });

    $member = User::factory()->sso()->create();

    fakeLldapDeletion(
        $member,
        ['data' => ['deleteUser' => ['ok' => true]]]
    );

    $passkey = $member->passkeys()->create([
        'name' => 'Test passkey',
        'credential_id' => 'test-credential',
        'credential' => [],
    ]);

    $subscriber = Subscriber::factory()->create([
        'email' => $member->email,
    ]);
    $otherSubscriber = Subscriber::factory()->create();

    $member->notify(new MediaServerInviteComing);
    $notification = $member->notifications()->sole();

    $this->actingAs($member);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'correct horse battery staple')
        ->call('deleteUser')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('home');

    $this->assertModelMissing($member);
    $this->assertModelMissing($subscriber);
    $this->assertModelExists($otherSubscriber);
    $this->assertModelMissing($notification);
    $this->assertModelMissing($passkey);
    $this->assertGuest();

    Http::assertSent(fn (Request $request): bool => Str::endsWith($request->url(), '/api/graphql')
        && Str::contains($request['query'], 'deleteUser')
        && $request['variables']['userId'] === $member->username
    );
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.pushover.net/1/messages.json'
        && $request['message'] === "{$member->name} ({$member->email}) left — remove their Plex share."
    );
});

test('a wrong current password prevents a Member from leaving Solamnia', function (): void {
    Http::fake([
        'lldap/*' => Http::response(),
        'api.pushover.net/*' => Http::response(),
    ]);

    $this->mock(LdapConnection::class, function (MockInterface $mock): void {
        $mock->shouldReceive('bind')->once()->andReturnFalse();
        $mock->shouldReceive('errno')->andReturn(49);
    });

    $member = User::factory()->sso()->create();

    $this->actingAs($member);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'incorrect horse battery staple')
        ->call('deleteUser')
        ->assertHasErrors('password')
        ->assertSet('password', '');

    $this->assertModelExists($member);
    $this->assertAuthenticatedAs($member);
    Http::assertNothingSent();
});

test('a Member is offered the option to leave Solamnia', function (): void {
    $html = $this->actingAs(User::factory()->sso()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->getContent();

    expect(Str::squish($html))
        ->toContain('Leave Solamnia')
        ->not->toContain('Delete account');
});

test('an LLDAP deletion failure does not stop a Member from leaving', function (array $response): void {
    $this->mock(LdapConnection::class, function (MockInterface $mock): void {
        $mock->shouldReceive('bind')->once()->andReturnTrue();
    });

    $member = User::factory()->sso()->create();

    fakeLldapDeletion($member, $response);

    $subscriber = Subscriber::factory()->create([
        'email' => $member->email,
    ]);

    $member->notify(new MediaServerInviteComing);
    $notification = $member->notifications()->sole();

    $this->actingAs($member);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'correct horse battery staple')
        ->call('deleteUser')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('home');

    $this->assertModelMissing($member);
    $this->assertModelMissing($subscriber);
    $this->assertModelMissing($notification);
    $this->assertGuest();
    expect(Departure::sole()->directory_cleaned_at)->toBeNull();

    Http::assertSent(fn (Request $request): bool => Str::endsWith($request->url(), '/api/graphql')
        && Str::contains($request['query'], 'deleteUser')
    );

    Http::assertSent(fn (Request $request): bool => Str::contains($request->url(), 'api.pushover.net')
    );
})->with([
    'GraphQL error' => [
        ['errors' => [['message' => 'Insufficient permissions']]],
    ],
    'deletion refused' => [
        ['data' => ['deleteUser' => ['ok' => false]]],
    ],
    'missing confirmation' => [
        ['data' => ['deleteUser' => []]],
    ],
    'missing data' => [
        [],
    ],
]);

test("a member's new display name is saved to LLDAP and the portal", function (): void {
    $member = User::factory()->sso()->create(['username' => 'brightblade']);

    Http::fake([
        'lldap/auth/simple/login' => Http::response(['token' => 'jwt-abc']),
        'lldap/api/graphql' => Http::response(['data' => ['updateUser' => ['ok' => true]]]),
    ]);

    $this->actingAs($member);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Sturm Brightblade')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($member->fresh())->name->toBe('Sturm Brightblade');

    Http::assertSent(fn (Request $request): bool => Str::endsWith($request->url(), '/api/graphql')
        && Str::contains($request['query'], 'updateUser')
        && $request['variables']['user'] === ['id' => 'brightblade', 'displayName' => 'Sturm Brightblade']);
});

test("a member's name is unchanged when LLDAP refuses the update", function (): void {
    $member = User::factory()->sso()->create(['name' => 'Sturm']);

    Http::fake([
        'lldap/auth/simple/login' => Http::response(['token' => 'jwt-abc']),
        'lldap/api/graphql' => Http::response(['errors' => [['message' => 'Entity not found']]]),
    ]);

    $this->actingAs($member);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Sturm Brightblade')
        ->call('updateProfileInformation')
        ->assertHasErrors('name');

    expect($member->fresh())->name->toBe('Sturm');
});

test('a blank or over-long display name is refused', function (string $name): void {
    $member = User::factory()->sso()->create(['name' => 'Sturm']);

    $this->actingAs($member);

    Livewire::test('pages::settings.profile')
        ->set('name', $name)
        ->call('updateProfileInformation')
        ->assertHasErrors('name');

    expect($member->fresh())->name->toBe('Sturm');
})->with([
    'blank' => [''],
    'over 255 characters' => [str_repeat('a', 256)],
]);

test('the email cannot be changed from the profile page', function (): void {
    $member = User::factory()->sso()->create(['email' => 'sturm359@gmail.com']);

    $this->actingAs($member);

    expect(fn () => Livewire::test('pages::settings.profile')->set('email', 'raistlin@example.com'))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    $member->refresh();

    expect($member->email)->toBe('sturm359@gmail.com')
        ->and($member->email_verified_at)->not->toBeNull();
});

test('an account with no LLDAP identity renames without touching LLDAP', function (): void {
    $account = User::factory()->create();

    $this->actingAs($account);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Sturm Brightblade')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($account->fresh()->name)->toBe('Sturm Brightblade');
});

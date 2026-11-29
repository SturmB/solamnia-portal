<?php

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function (): void {
    Http::preventStrayRequests();

    config([
        'services.lldap.base_url' => 'http://lldap',
        'services.lldap.username' => 'solamnia-portal-svc',
        'services.lldap.password' => 'svc-secret',
    ]);
});

test('profile page is displayed', function (): void {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile information can be updated', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when email address is unchanged', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});

test('a passwordless member is not offered account deletion', function (): void {
    $member = User::factory()->sso()->create();

    $this->actingAs($member)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee(__('Delete account'));
});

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

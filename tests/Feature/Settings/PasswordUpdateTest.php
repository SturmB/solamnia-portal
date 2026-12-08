<?php

use App\Exceptions\LldapException;
use App\Models\User;
use App\Services\LdapConnection;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Mockery\MockInterface;

beforeEach(function (): void {
    Http::fake([
        // Every range lookup reports one breached password: "password1234", seen 1,000 times.
        'api.pwnedpasswords.com/*' => Http::response('password1234'
            |> sha1(...)
            |> strtoupper(...)
            |> (fn (string $hash): string => substr($hash, 5).':1000')),
    ]);
    Http::preventStrayRequests();

    config([
        'services.lldap.username' => 'solamnia-portal-svc',
        'services.lldap.password' => 'svc-secret',
        'services.lldap.base_dn' => 'dc=solamnia,dc=tv',
    ]);
});

test("the password page links to Authelia's reset flow", function (): void {
    config(['services.authelia.base_url' => 'http://auth']);
    $member = User::factory()->sso()->create();

    $this->actingAs($member)
        ->get(route('password.edit'))
        ->assertOk()
        ->assertSee('http://auth/reset-password/step1');
});

test('an account with no LLDAP identity has no password page', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('password.edit'))
        ->assertNotFound();
});

test('a member changes their LLDAP password', function (): void {
    $this->mock(LdapConnection::class, function (MockInterface $mock): void {
        $mock->shouldReceive('bind')->once()->ordered()
            ->with('uid=brightblade,ou=people,dc=solamnia,dc=tv', 'old horse battery staple')
            ->andReturnTrue();
        $mock->shouldReceive('bind')->once()->ordered()
            ->with('uid=solamnia-portal-svc,ou=people,dc=solamnia,dc=tv', 'svc-secret')
            ->andReturnTrue();
        $mock->shouldReceive('exopPasswd')->once()->ordered()
            ->with('uid=brightblade,ou=people,dc=solamnia,dc=tv', 'new horse battery staple')
            ->andReturnTrue();
    });

    $this->actingAs(User::factory()->sso()->create(['username' => 'brightblade']));

    Livewire::test('pages::settings.password')
        ->set('current_password', 'old horse battery staple')
        ->set('password', 'new horse battery staple')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSet('current_password', '')
        ->assertSet('password', '');
});

test('a wrong current password is refused', function (): void {
    $this->mock(LdapConnection::class, function (MockInterface $mock): void {
        $mock->shouldReceive('bind')->once()->andReturnFalse();
        $mock->shouldReceive('errno')->andReturn(49);
        $mock->shouldNotReceive('exopPasswd');
    });

    $this->actingAs(User::factory()->sso()->create());

    Livewire::test('pages::settings.password')
        ->set('current_password', 'incorrect horse battery staple')
        ->set('password', 'new horse battery staple')
        ->call('updatePassword')
        ->assertHasErrors('current_password')
        ->assertSet('current_password', '')
        ->assertSet('password', '');
});

test('a short or breached new password is refused', function (string $password): void {
    $this->mock(LdapConnection::class, function (MockInterface $mock): void {
        $mock->shouldReceive('bind')->andReturnTrue();
        $mock->shouldNotReceive('exopPasswd');
    });

    $this->actingAs(User::factory()->sso()->create());

    Livewire::test('pages::settings.password')
        ->set('current_password', 'old horse battery staple')
        ->set('password', $password)
        ->call('updatePassword')
        ->assertHasErrors('password');
})->with([
    'under 12 characters' => ['eleven-char'],
    'breached' => ['password1234'],
]);

test('the member sees an error when LLDAP refuses the new password', function (): void {
    Exceptions::fake();
    $this->mock(LdapConnection::class, function (MockInterface $mock): void {
        $mock->shouldReceive('bind')->andReturnTrue();
        $mock->shouldReceive('exopPasswd')->andReturnFalse();
        $mock->shouldReceive('error')->andReturn('Insufficient access');
    });

    $this->actingAs(User::factory()->sso()->create());

    Livewire::test('pages::settings.password')
        ->set('current_password', 'old horse battery staple')
        ->set('password', 'new horse battery staple')
        ->call('updatePassword')
        ->assertHasErrors('password');

    Exceptions::assertReported(LldapException::class);
});

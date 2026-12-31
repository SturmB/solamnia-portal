<?php

use App\Actions\EndMembership;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Laravel\Fortify\Features;

test('login screen can be rendered', function (): void {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee(__('Sign in with Solamnia'))
        ->assertDontSee('type="password"', escape: false);
});

test('a stranger can not register themselves', function (): void {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Stranger',
        'email' => 'stranger@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'stranger@example.com']);
});

test('the login screen does not advertise self-registration', function (): void {
    $response = $this->get(route('login'));

    $response->assertDontSee('Sign up');
});

test('users can authenticate using the login screen', function (): void {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function (): void {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users with two factor enabled are redirected to two factor challenge', function (): void {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('users can logout', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('a remembered login cannot restore access after leaving', function (): void {
    fakeAbsentDirectoryUser();
    $member = User::factory()->sso()->create();

    Auth::login($member, remember: true);
    $cookie = Cookie::queued(Auth::guard()->getRecallerName());

    app(EndMembership::class)->leave($member);

    $this->flushSession();
    Auth::forgetGuards();

    $this->withCookie($cookie->getName(), $cookie->getValue())
        ->get(route('kb.index'))
        ->assertRedirectToRoute('login');

    $this->assertGuest();
});

test('an existing session cannot retain access after leaving', function (): void {
    fakeAbsentDirectoryUser();
    $member = User::factory()->sso()->create();

    Auth::login($member);

    app(EndMembership::class)->leave($member);

    Auth::forgetGuards();

    $this->get(route('kb.index'))
        ->assertRedirectToRoute('login');

    $this->assertGuest();
});

test('a backup login cannot restore access after leaving', function (): void {
    fakeAbsentDirectoryUser();
    $member = User::factory()->sso()->create(['password' => 'password']);

    $passkey = $member->passkeys()->create([
        'name' => 'Test passkey',
        'credential_id' => 'test-credential',
        'credential' => [],
    ]);

    Auth::login($member);

    app(EndMembership::class)->leave($member);

    $this->flushSession();
    Auth::forgetGuards();

    $this->assertModelMissing($passkey);

    $this->post(route('login.store'), [
        'email' => $member->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('the break-glass door lives at its own address with a password form', function (): void {
    $this->get('/backup/login')
        ->assertOk()
        ->assertSee('type="password"', escape: false);
});

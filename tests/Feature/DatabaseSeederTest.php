<?php

use App\Models\User;

it('seeds a persona who can sign in with the factory password', function (string $email, bool $isAdmin): void {
    $this->seed();

    $this->post(route('login.store'), [
        'email' => $email,
        'password' => 'password',
    ]);

    $user = User::firstWhere('email', $email);

    $this->assertAuthenticatedAs($user);
    expect($user->is_admin)->toBe($isAdmin);
})->with([
    'admin' => [
        'email' => 'admin@example.com',
        'isAdmin' => true,
    ],
    'member' => [
        'email' => 'member@example.com',
        'isAdmin' => false,
    ],
]);

it('gives the local member newsletters from multiple years to browse', function (): void {
    $this->seed();

    $this->actingAs(User::where('email', 'member@example.com')->firstOrFail())
        ->get(route('newsletter.index'))
        ->assertSeeTextInOrder(['October 9, 2026', 'July 11, 2025'])
        ->assertDontSeeText('Draft: A winter watchlist');
});

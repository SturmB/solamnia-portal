<?php

use App\Models\User;
use App\Notifications\MediaServerInviteComing;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

test('guests are redirected to the login page', function (): void {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('an sso member passes the verified middleware', function (): void {
    $member = User::factory()->sso()->create();

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertOk();
});

it('shows the media-server notice, naming the inviter and the Admin when configured', function (?string $inviter, ?string $admin, array $expected): void {
    config([
        'services.plex.inviter_email' => $inviter,
        'app.admin_contact_email' => $admin,
    ]);

    $member = User::factory()->sso()->create();
    $member->notify(new MediaServerInviteComing);

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($expected);
})->with([
    'with an inviter and an Admin address' => [
        'owner@example.com',
        'admin@example.com',
        [
            'One more email is on its way',
            'from Plex, from owner@example.com',
            'contact the Admin at admin@example.com',
        ],
    ],
    'with neither' => [
        null,
        null,
        [
            'One more email is on its way',
            'coming from Plex. Accept',
            'contact the Admin.',
        ],
    ],
]);

it('hides the notice once the Member dismisses it', function (): void {
    $member = User::factory()->sso()->create();
    $member->notify(new MediaServerInviteComing);

    $notification = $member->notifications()->sole();

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertSee(route('notifications.dismiss', $notification), escape: false);

    $this->post(route('notifications.dismiss', $notification))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($member->fresh())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('One more email is on its way');
});

it("will not let a Member dismiss someone else's notice", function (): void {
    $owner = User::factory()->sso()->create();
    $owner->notify(new MediaServerInviteComing);

    $notification = $owner->notifications()->sole();

    $this->actingAs(User::factory()->sso()->create())
        ->post(route('notifications.dismiss', $notification))
        ->assertNotFound();

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertSee('One more email is on its way');
});

it('shows no notice to a Member without notifications', function (): void {
    $member = User::factory()->sso()->create();

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('One more email is on its way');
});

it('lists every configured Service with an Open link', function (): void {
    config(['portal.services' => [
        ['name' => 'Requests', 'description' => 'Request a movie or show', 'url' => 'https://requests.example.test'],
        ['name' => 'E-books', 'description' => 'Find your next read', 'url' => 'https://books.example.test'],
    ]]);

    $member = User::factory()->sso()->create();

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Request a movie or show', 'Find your next read'])
        ->assertSee('href="https://requests.example.test"', escape: false)
        ->assertSee('aria-label="Open Requests"', escape: false)
        ->assertDontSee('app.plex.tv');
});

it('lists the shipped Services in prominence order', function (): void {
    $member = User::factory()->sso()->create();

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'Watch movies and shows',
            'Request a movie or show',
            'Find your next read',
            'Listen to your next book',
            'Find something good to cook',
        ])
        ->assertSee('href="https://app.plex.tv"', escape: false);
});

it('shows an up Service as Up', function (): void {
    config([
        'services.uptimekuma.url' => 'http://kuma.test',
        'portal.services' => [
            ['name' => 'Plex', 'description' => 'Watch movies and shows', 'url' => 'https://app.plex.tv', 'monitor' => 1],
        ],
    ]);

    Http::fake([
        'kuma.test/api/status-page/heartbeat/solamnia' => Http::response([
            'heartbeatList' => [
                1 => [
                    ['status' => 0, 'time' => '2026-12-12 21:22:14.364', 'msg' => '', 'ping' => 4],
                    ['status' => 1, 'time' => '2026-12-12 21:32:14.364', 'msg' => '', 'ping' => 4],
                ],
            ],
            'uptimeList' => ['1_24' => 1],
        ]),
    ]);

    $response = actingAs(User::factory()->sso()->create())
        ->get(route('dashboard'))
        ->assertOk();

    expect($response->content())->toMatch('/\bUp\b/');
});

it('does not make a Kuma call when the Kuma URL is not configured', function (): void {
    config(['services.uptimekuma.url' => null]);

    actingAs(User::factory()->sso()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Status unknown');
});

it('shows each Uptime Kuma state as text', function (int $kumaStatus, string $label): void {
    config([
        'services.uptimekuma.url' => 'http://kuma.test',
        'portal.services' => [
            ['name' => 'Plex', 'description' => 'Watch movies and shows', 'url' => 'https://app.plex.tv', 'monitor' => 1],
        ],
    ]);

    Http::fake([
        'kuma.test/api/status-page/heartbeat/solamnia' => Http::response([
            'heartbeatList' => [
                1 => [['status' => $kumaStatus, 'time' => '2026-12-12 21:32:14.364', 'msg' => '', 'ping' => 4]],
            ],
            'uptimeList' => ['1_24' => 1],
        ]),
    ]);

    $response = actingAs(User::factory()->sso()->create())
        ->get(route('dashboard'))
        ->assertOk();

    expect($response->content())->toMatch('/\b'.$label.'\b/');
})->with([
    'down' => [0, 'Down'],
    'pending' => [2, 'Having trouble'],
    'maintenance' => [3, 'Maintenance'],
]);

it('reads Status unknown on every row when Kuma fails', function (mixed $kumaResponse): void {
    config([
        'services.uptimekuma.url' => 'http://kuma.test',
        'portal.services' => [
            ['name' => 'Plex', 'description' => 'Watch movies and shows', 'url' => 'https://app.plex.tv', 'monitor' => 1],
            ['name' => 'Requests', 'description' => 'Request a movie or show', 'url' => 'https://requests.example.test', 'monitor' => 34],
        ],
    ]);

    Http::fake(['kuma.test/*' => $kumaResponse]);

    $response = actingAs(User::factory()->sso()->create())
        ->get(route('dashboard'))
        ->assertOk();

    expect(substr_count($response->content(), 'Status unknown'))->toBe(2);
})->with([
    'unreachable' => [fn () => Http::failedConnection()],
    'server error' => [fn () => Http::response('Internal Server Error', 500)],
]);

it('reads Status unknown for a Service without a monitor or heartbeat', function (): void {
    config([
        'services.uptimekuma.url' => 'http://kuma.test',
        'portal.services' => [
            ['name' => 'Plex', 'description' => 'Watch movies and shows', 'url' => 'https://app.plex.tv'],
            ['name' => 'Requests', 'description' => 'Request a movie or show', 'url' => 'https://requests.example.test', 'monitor' => 34],
            ['name' => 'E-books', 'description' => 'Find your next read', 'url' => 'https://books.example.test', 'monitor' => 35],
        ],
    ]);

    Http::fake([
        'kuma.test/api/status-page/heartbeat/solamnia' => Http::response([
            'heartbeatList' => [
                35 => [],
            ],
            'uptimeList' => [],
        ]),
    ]);

    $response = actingAs(User::factory()->sso()->create())
        ->get(route('dashboard'))
        ->assertOk();

    expect(substr_count($response->content(), 'Status unknown'))->toBe(3);
});

it('ignores Uptime Kuma monitors outside the Service config', function (): void {
    config([
        'services.uptimekuma.url' => 'http://kuma.test',
        'portal.services' => [
            ['name' => 'Plex', 'description' => 'Watch movies and shows', 'url' => 'https://app.plex.tv', 'monitor' => 1],
        ],
    ]);

    Http::fake([
        'kuma.test/api/status-page/heartbeat/solamnia' => Http::response([
            'heartbeatList' => [
                1 => [['status' => 1, 'time' => '2026-12-12 21:32:14.364', 'msg' => '', 'ping' => 4]],
                15 => [['status' => 0, 'time' => '2026-12-12 21:32:46.470', 'msg' => 'Request timeout', 'ping' => null]],
            ],
            'uptimeList' => ['1_24' => 1, '15_24' => 0.98],
        ]),
    ]);

    $response = actingAs(User::factory()->sso()->create())
        ->get(route('dashboard'))
        ->assertOk();

    expect($response->content())
        ->toMatch('/\bUp\b/')
        ->not->toMatch('/\bDown\b/')
        ->not->toContain('Request timeout');
});

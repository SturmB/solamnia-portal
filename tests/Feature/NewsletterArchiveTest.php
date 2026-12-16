<?php

use App\Models\Campaign;
use App\Models\Subscriber;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelBack;
use function Pest\Laravel\travelTo;

beforeEach(function (): void {
    config(['services.uptimekuma.url' => null]);

    Http::preventStrayRequests();
});

test('members see only sent campaigns, newest first', function (): void {
    travelTo('2026-12-14 14:09:00');

    Campaign::factory()->forEachSequence(
        ['subject' => 'Spring update', 'sent_at' => '2026-04-03'],
        ['subject' => 'Summer update', 'sent_at' => '2026-07-05'],
        ['subject' => 'Draft issue'],
        ['subject' => 'Scheduled issue', 'scheduled_at' => '2027-01-01'],
    )->create();

    actingAs(User::factory()->sso()->create(['created_at' => '2026-05-01 07:21:33']))
        ->get(route('newsletter.index'))
        ->assertOk()
        ->assertSeeTextInOrder([
            'Summer update',
            'July 5, 2026',
            'Spring update',
            'April 3, 2026',
        ])
        ->assertDontSeeText(['Draft issue', 'Scheduled issue']);

    travelBack();
});

test('members receive a 404 when opening an unsent campaign', function (Campaign $campaign): void {
    actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.show', $campaign))
        ->assertNotFound();
})->with([
    'draft' => fn (): Campaign => Campaign::factory()->create(),
    'scheduled' => fn (): Campaign => Campaign::factory()->create(['scheduled_at' => now()->addDay()]),
]);

test('members can read a sent campaign without subscriber links', function (): void {
    $member = User::factory()->sso()->create();

    Subscriber::factory()->create([
        'email' => $member->email,
    ]);

    $campaign = Campaign::factory()->sent()->create([
        'subject' => 'Summer update',
        'body_markdown' => 'Our **new server** is online.',
        'sent_at' => '2026-07-05',
    ]);

    actingAs($member)
        ->get(route('newsletter.show', $campaign))
        ->assertOk()
        ->assertSee('Summer update')
        ->assertSeeText('July 5, 2026')
        ->assertSeeHtml('<strong>new server</strong>')
        ->assertDontSee('/unsubscribe/')
        ->assertDontSee("/campaigns/{$campaign->id}/view/");
});

test('archived campaigns preserve images and their links', function (): void {
    $campaign = Campaign::factory()->sent()->create([
        'body_markdown' => <<<'MD'
            ![The new server](/storage/campaigns/server.webp)

            [![Open Plex](/storage/campaigns/plex.webp)](https://app.plex.tv)
            MD,
    ]);

    $html = actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.show', $campaign))
        ->assertOk()
        ->getContent();

    $document = HTMLDocument::createFromString($html);

    expect($document->querySelector(
        'article img[src="/storage/campaigns/server.webp"]')?->getAttribute('alt'))->toBe('The new server');

    expect($document->querySelector(
        'article a[href="https://app.plex.tv"] img[src="/storage/campaigns/plex.webp"]')?->getAttribute('alt'))->toBe('Open Plex');
});

test('archived campaigns display paired stories in reading order', function (): void {
    $campaign = Campaign::factory()->sent()->create([
        'body_markdown' => <<<'MD'
            ## What's new

            Two additions to Solamnia this month.

            ### Movie night

            The projector is booked for Friday.

            ### From the kitchen

            The cinnamon popcorn recipe is ready.
            MD,
    ]);

    $html = actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.show', $campaign))
        ->assertOk()
        ->assertSeeTextInOrder([
            "What's new",
            'Two additions to Solamnia this month.',
            'Movie night',
            'The projector is booked for Friday.',
            'From the kitchen',
            'The cinnamon popcorn recipe is ready.',
        ])
        ->getContent();

    $document = HTMLDocument::createFromString($html);

    expect($document->querySelectorAll('article hr'))->toHaveCount(1);
});

test('archived campaigns escape raw HTML and disable unsafe links', function (): void {
    $campaign = Campaign::factory()->sent()->create([
        'body_markdown' => <<<'MD'
            **Welcome** to Solamnia. Here is <b>raw HTML</b>.

            [Click me](javascript:alert('x'))
            MD,
    ]);

    actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.show', $campaign))
        ->assertOk()
        ->assertSeeHtml('<strong>Welcome</strong>')
        ->assertSee('<b>raw HTML</b>')
        ->assertDontSeeHtml('<b>raw HTML</b>')
        ->assertDontSeeHtml('href="javascript:');
});

test('guests are redirected to login when visiting the newsletter archive', function (string $url): void {
    $this->get($url)->assertRedirectToRoute('login');
})->with([
    'archive index' => fn (): string => route('newsletter.index'),
    'archived campaign' => fn (): string => route('newsletter.show', Campaign::factory()->sent()->create()),
]);

test('members can follow campaign subjects to their archived newsletters', function (): void {
    $campaigns = Campaign::factory()->sent()->forEachSequence(
        ['subject' => '<b>Spring</b> update'],
        ['subject' => 'Summer update'],
    )->create();

    $html = actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.index'))
        ->assertOk()
        ->getContent();

    $document = HTMLDocument::createFromString($html);

    foreach ($campaigns as $campaign) {
        $url = route('newsletter.show', $campaign);
        $link = $document->querySelector("a[href=\"{$url}\"]");

        expect(trim($link?->textContent ?? ''))->toBe($campaign->subject);
    }
});

test('members can reach the newsletter archive from navigation', function (string $selector): void {
    $html = actingAs(User::factory()->sso()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    $document = HTMLDocument::createFromString($html);
    $url = route('newsletter.index');
    $link = $document->querySelector("{$selector} a[href=\"{$url}\"]");

    expect(Str::squish($link?->textContent ?? ''))->toBe('Newsletter archive');
})->with([
    'desktop navbar' => '[data-flux-navbar]',
    'mobile drawer' => '[data-flux-sidebar-nav]',
]);

test('newsletter navigation indicates the current location', function (Closure $url, ?string $expected): void {
    $html = actingAs(User::factory()->sso()->create())
        ->get($url())
        ->assertOk()
        ->getContent();

    $document = HTMLDocument::createFromString($html);
    $archiveUrl = route('newsletter.index');

    foreach (['[data-flux-navbar]', '[data-flux-sidebar-nav]'] as $selector) {
        $link = $document->querySelector("{$selector} a[href=\"{$archiveUrl}\"]");

        expect($link?->hasAttribute('data-current'))->toBe($expected !== null);
        expect($link?->getAttribute('aria-current'))->toBe($expected);
    }
})->with([
    'on the dashboard' => [fn (): string => route('dashboard'), null],
    'on the archive' => [fn (): string => route('newsletter.index'), 'page'],
    'on a campaign' => [fn (): string => route('newsletter.show', Campaign::factory()->sent()->create()), 'location'],
]);

test('members see a message when no newsletters have been sent', function (): void {
    Campaign::factory()->create();

    actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.index'))
        ->assertOk()
        ->assertSeeText('No newsletters have been sent yet.');
});

test('members can return to the archive from a newsletter', function (): void {
    $campaign = Campaign::factory()->sent()->create();

    $html = actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.show', $campaign))
        ->assertOk()
        ->getContent();

    $document = HTMLDocument::createFromString($html);
    $url = route('newsletter.index');
    $link = $document->querySelector("article a[href=\"{$url}\"]");

    expect(Str::squish($link?->textContent ?? ''))->toContain('Newsletter archive');
});

test('the newsletter heading and page title escape the campaign subject', function (): void {
    $campaign = Campaign::factory()->sent()->create([
        'subject' => '<b>Summer</b> update',
    ]);

    $html = actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.show', $campaign))
        ->assertOk()
        ->assertDontSeeHtml($campaign->subject)
        ->getContent();

    $document = HTMLDocument::createFromString($html);

    expect($document->querySelector('head title')?->textContent ?? '')
        ->toContain($campaign->subject);
    expect(trim($document->querySelector('article h1')?->textContent ?? ''))
        ->toBe($campaign->subject);
});

test('the aurora dims when reading an archived newsletter', function (): void {
    $campaign = Campaign::factory()->sent()->create();

    actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.show', $campaign))
        ->assertOk()
        ->assertSeeHtml('data-aurora="0.1"');
});

test('archived campaign tables are wrapped so they can scroll', function (): void {
    $campaign = Campaign::factory()->sent()->create([
        'body_markdown' => <<<'MD'
            | Quality | Speed   |
            | ------- | ------- |
            | 4K      | 25 Mbps |
            MD,
    ]);

    actingAs(User::factory()->sso()->create())
        ->get(route('newsletter.show', $campaign))
        ->assertOk()
        ->assertSeeHtml('<div class="kb-table"><table>');
});

<?php

use App\Models\Campaign;
use Dom\HTMLDocument;

it('renders the Markdown body into branded HTML', function (): void {
    $campaign = Campaign::factory()->make([
        'subject' => 'Spring Update',
        'body_markdown' => "## Big news\n\nHello friends. [Reply](mailto:admin@solamnia.tv).",
    ]);

    $html = $campaign->renderHtml();

    expect($html)
        ->toContain('Big news')                         // heading text .tv)survives markdown→html
        ->toContain('Hello friends')                    // paragraph survives
        ->toContain('href="mailto:admin@solamnia.tv"')  // mailto CTA renders as a real link
        ->toContain('<html');                           // MJML compiled a full document
});

it('renders the Aurora treatment: night ground, violet links, gradient band, no legacy brand or OKLCH', function (): void {
    $html = Campaign::factory()->make()->renderHtml();

    expect($html)
        ->not->toContain('#400080')            // pre-Aurora purple is gone
        ->not->toContain('Marcellus')          // pre-Aurora display face is gone
        ->not->toContain('Instrument Sans')    // pre-Aurora body face is gone
        ->not->toContain('oklch')              // email clients get hex/rgb only
        ->toContain('Clash Display')           // masthead face
        ->toContain('Avenir Next')             // its email-safe fallback
        ->toContain('#010813')                 // night ground
        ->toContain('#cbaaff')                 // lifted violet, the only link color
        ->toContain('radial-gradient');        // the pre-baked aurora band (no shader, no JS)
});

it('promotes a standalone image paragraph to a full-width fluid image block', function (): void {
    $campaign = Campaign::factory()->make([
        'body_markdown' => "## The vault doubled\n\n![The rack, fully lit](https://solamnia.tv/img/rack.webp)\n\nMore room for 4K.",
    ]);

    $html = $campaign->renderHtml();

    expect($html)
        ->toContain('src="https://solamnia.tv/img/rack.webp"')
        ->toContain('alt="The rack, fully lit"')
        ->toContain('width="536"')                  // full column width (600 − 2×32 gutter), not an inline prose <img>
        ->toContain('More room for 4K');            // surrounding prose still renders
});

it('promotes a linked standalone image to a full-width image block that keeps its link', function (): void {
    $campaign = Campaign::factory()->make([
        'body_markdown' => "Intro.\n\n[![The rack](https://solamnia.tv/img/rack.webp)](https://solamnia.tv/kb/vault)\n\nOutro.",
    ]);

    $html = $campaign->renderHtml();

    expect($html)
        ->toContain('src="https://solamnia.tv/img/rack.webp"')
        ->toContain('width="536"')                              // full-width block, not inline prose
        ->toMatch('/<a\s+href="https:\/\/solamnia\.tv\/kb\/vault"[^>]*>\s*<img/');  // link survives around the image
});

it('pairs consecutive ### stories into a two-column row while the lead story stays full-width', function (): void {
    $campaign = Campaign::factory()->make([
        'body_markdown' => implode("\n\n", [
            '## The vault doubled',
            'Lead story prose, full width.',
            '### Immich learned faces',
            'Name the faces it found.',
            '### Movie night, democratized',
            'Overseerr is open to everyone.',
        ]),
    ]);

    $html = $campaign->renderHtml();

    expect($html)
        ->toContain('mj-column-per-50')             // the two ### stories sit side by side (and stack under 480px)
        ->toContain('Immich learned faces')
        ->toContain('Movie night, democratized')
        ->toContain('Lead story prose');

    // exactly one two-column row: both columns of the pair, nothing else halved
    expect(substr_count($html, 'class="mj-column-per-50'))->toBe(2);
});

it('keeps an unpaired story full width after a pair', function (): void {
    $campaign = Campaign::factory()->make([
        'body_markdown' => "### First story\n\nLeft.\n\n### Second story\n\nRight.\n\n### Third story\n\nFull width.",
    ]);

    $html = $campaign->renderHtml();
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');

    expect($document->querySelectorAll('.mj-column-per-50 h3'))->toHaveCount(2);
    expect($document->querySelector('.mj-column-per-100 h3')?->textContent)->toBe('Third story');
    expect(substr_count($html, 'border-top:1px solid #1b1f30'))->toBe(1);
});

it('rules a hairline before each new story after the first, but not before the first or between a story and its own image', function (): void {
    $campaign = Campaign::factory()->make([
        'body_markdown' => implode("\n\n", [
            '## The vault doubled',
            'Lead prose.',
            '![The rack](https://solamnia.tv/img/rack.webp)',      // the lead story's own image — no rule
            'Continuation prose, still the vault story.',
            '### Immich learned faces',                             // a new story band → ruled
            'Name the faces it found.',
            '### Movie night, democratized',
            'Overseerr is open to everyone.',
        ]),
    ]);

    $html = $campaign->renderHtml();

    // one hairline only: above the two-column story band, none above the lead or its image
    expect(substr_count($html, 'border-top:1px solid #1b1f30'))->toBe(1);
});

it('rules a hairline between consecutive full-width stories', function (): void {
    $campaign = Campaign::factory()->make([
        'body_markdown' => "## First story\n\nProse one.\n\n## Second story\n\nProse two.\n\n## Third story\n\nProse three.",
    ]);

    // two dividers for three stories (before the 2nd and 3rd), none before the 1st
    expect(substr_count($campaign->renderHtml(), 'border-top:1px solid #1b1f30'))->toBe(2);
});

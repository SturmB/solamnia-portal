<?php

namespace Database\Seeders;

use App\Models\Campaign;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
    public function run(): void
    {
        $curtains = asset('media/velvet-hero.webp');
        $dashboard = route('dashboard');

        Campaign::factory()->sent()->forEachSequence(
            [
                'sent_at' => '2025-07-11 18:00:00',
                'subject' => 'Friday night on Plex',
                'body_markdown' => <<<'MD'
                    We found the box of family movies. The first transfer is up on Plex, including the summer we took a camcorder camping and forgot the tent poles.

                    Look for **Home Movies** in the library. If you can put a year to the lake trip, let me know.
                    MD,
            ],
            [
                'sent_at' => '2025-10-10 18:00:00',
                'subject' => 'A bookshelf for the road',
                'body_markdown' => <<<'MD'
                    ## Audiobooks are here

                    I started with the mysteries everyone passed around last Christmas. Pick **Audiobooks** on the dashboard and sign in with your Solamnia account.

                    Taking a road trip? Download a chapter at home and try it in airplane mode before you leave.
                    MD,
            ],
            [
                'sent_at' => '2026-01-09 18:00:00',
                'subject' => 'The soup swap',
                'body_markdown' => <<<'MD'
                    The white bean soup from New Year’s Day is in **Recipes**. The handwritten card said “one pot” and neglected to mention that the pot held three gallons.

                    I’ve scaled it down to six servings. The original quantities are in the notes.
                    MD,
            ],
            [
                'sent_at' => '2026-04-10 18:00:00',
                'subject' => 'How to request a missing season, follow its progress, and find it in Plex when it’s ready for movie night',
                'body_markdown' => <<<'MD'
                    ## Filling a gap in a series

                    1. Open **Requests** from the dashboard.
                    2. Search for the show and check the year on the poster.
                    3. Select the missing season and submit your request.

                    You can check its progress under **My Requests**. Once it’s available, open the show in Plex.
                    MD,
            ],
            [
                'sent_at' => '2026-07-10 18:00:00',
                'subject' => 'Summer reading on the porch',
                'body_markdown' => <<<'MD'
                    A few short story collections have joined the e-book shelf. Each story takes about as long to read as it takes the ice to melt in a glass of tea.

                    What should go on the shelf next? Send me a title and the author’s name.
                    MD,
            ],
            [
                'sent_at' => '2026-10-09 18:00:00',
                'subject' => 'Behind the curtain at Solamnia',
                'body_markdown' => <<<MD
                    ## A new front door

                    Solamnia started with a movie library. When it came time to give all our services a home, I wanted the front door to feel like walking into a small theater.

                    ![Violet velvet stage curtains]({$curtains})

                    [Open your dashboard]({$dashboard}) to see what’s playing and check which services are up.

                    ### Movie night

                    The projector is booked for Friday. Pick a film from **Plex** or put in a request by Thursday evening.

                    ### From the kitchen

                    The cinnamon popcorn recipe is in **Recipes**. Make a double batch if you want any left by the opening credits.

                    ## One last thing

                    If you still have a shortcut to the old server, this is a good time to bookmark the dashboard.
                    MD,
            ],
        )->state(fn (array $attributes): array => [
            'scheduled_at' => $attributes['sent_at'],
            'created_at' => $attributes['sent_at'],
            'updated_at' => $attributes['sent_at'],
            'recipient_count' => 0,
        ])->create();

        Campaign::factory()->create([
            'subject' => 'Draft: A winter watchlist',
            'body_markdown' => 'Collect one snowy movie recommendation from each household before the holidays.',
        ]);
    }
}

<?php

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use Illuminate\Contracts\View\View;
use Livewire\Component;

new class extends Component {
    public Campaign $campaign;

    public function mount(Campaign $campaign): void
    {
        abort_unless($campaign->status() === CampaignStatus::Sent, 404);
    }

    public function render(): View
    {
        return $this->view()->title($this->campaign->subject);
    }
};
?>

<article class="max-w-184 wrap-anywhere mx-auto w-full">
    <a href="{{ route('newsletter.index') }}" wire:navigate class="text-violet-text text-sm font-semibold">
        <span aria-hidden="true">←</span> {{ __('Newsletter archive') }}
    </a>

    <h1
        class="font-display text-ink mt-6 text-balance text-[clamp(1.75rem,1.2rem+2vw,2.5rem)] font-semibold leading-tight">
        {{ $campaign->subject }}
    </h1>

    <p class="text-muted mb-8 mt-2 text-sm">
        {{ __('Sent') }}
        <time datetime="{{ $campaign->sent_at->toDateString() }}">
            {{ $campaign->sent_at->format('F j, Y') }}
        </time>
    </p>

    @foreach ($campaign->archiveSections() as $section)
        <div wire:key="campaign-{{ $campaign->id }}-section-{{ $loop->index }}">
            @if ($section['divider'] ?? false)
                <hr class="border-edge my-6">
            @endif

            @switch($section['kind'])
                @case('text')
                    <div class="newsletter-prose">{!! $section['html'] !!}</div>
                @break

                @case('image')
                    <div class="newsletter-prose my-5">
                        @if ($section['href'])
                            <a href="{{ $section['href'] }}" class="block">
                                <img src="{{ $section['src'] }}" alt="{{ $section['alt'] }}">
                            </a>
                        @else
                            <img src="{{ $section['src'] }}" alt="{{ $section['alt'] }}">
                        @endif
                    </div>
                @break

                @case('pair')
                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="newsletter-prose min-w-0">{!! $section['left'] !!}</div>
                        <div class="newsletter-prose min-w-0">{!! $section['right'] !!}</div>
                    </div>
                @break
            @endswitch
        </div>
    @endforeach
</article>

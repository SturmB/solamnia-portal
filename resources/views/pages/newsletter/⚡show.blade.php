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

<article>
    <a href="{{ route('newsletter.index') }}" wire:navigate class="text-violet-text text-sm font-semibold">
        <span aria-hidden="true">←</span> {{ __('Newsletter archive') }}
    </a>

    <h1>{{ $campaign->subject }}</h1>

    @foreach ($campaign->archiveSections() as $section)
        @switch($section['kind'])
            @case('text')
                <div>{!! $section['html'] !!}</div>
            @break

            @case('image')
                @if ($section['href'])
                    <a href="{{ $section['href'] }}">
                        <img src="{{ $section['src'] }}" alt="{{ $section['alt'] }}">
                    </a>
                @else
                    <img src="{{ $section['src'] }}" alt="{{ $section['alt'] }}">
                @endif
            @break

            @case('pair')
                <div class="grid gap-6 md:grid-cols-2">
                    <div>{!! $section['left'] !!}</div>
                    <div>{!! $section['right'] !!}</div>
                </div>
            @break
        @endswitch
    @endforeach
</article>

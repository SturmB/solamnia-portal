<?php

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Newsletter archive')] class extends Component {
    /**
     * @return Collection<int, Campaign>
     */
    #[Computed]
    public function campaigns(): Collection
    {
        return Campaign::query()
            ->select(['id', 'subject', 'sent_at'])
            ->whereNotNull('sent_at')
            ->latest('sent_at')
            ->get();
    }
};
?>

<section>
    <h1>{{ __('Newsletter archive') }}</h1>

    <ul>
        @foreach ($this->campaigns as $campaign)
            <li wire:key="campaign-{{ $campaign->id }}">
                <a href="{{ route('newsletter.show', $campaign) }}" wire:navigate>
                    {{ $campaign->subject }}
                </a>
                <time datetime="{{ $campaign->sent_at->toDateString() }}">
                    {{ $campaign->sent_at->format('F j, Y') }}
                </time>
            </li>
        @endforeach
    </ul>
</section>

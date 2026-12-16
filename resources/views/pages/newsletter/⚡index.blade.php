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

<section class="max-w-280 mx-auto w-full">
    <h1
        class="font-display text-ink mb-6 text-[clamp(1.5rem,1.1rem+1.6vw,2.1rem)] font-semibold leading-tight tracking-[-0.01em]">
        {{ __('Newsletter archive') }}
    </h1>

    @if ($this->campaigns->isNotEmpty())
        <ul role="list"
            class="bg-panel border-edge divide-edge divide-y rounded-[14px] border shadow-[inset_0_1px_0_0_var(--color-edge-top)]">
            @foreach ($this->campaigns as $campaign)
                <li wire:key="campaign-{{ $campaign->id }}"
                    class="relative flex flex-col gap-1 px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:gap-6">
                    <a href="{{ route('newsletter.show', $campaign) }}" wire:navigate
                        class="text-ink hover:text-violet-text wrap-anywhere font-medium after:absolute after:inset-0">
                        {{ $campaign->subject }}
                    </a>
                    <time datetime="{{ $campaign->sent_at->toDateString() }}"
                        class="text-muted shrink-0 text-sm tabular-nums">
                        {{ $campaign->sent_at->format('F j, Y') }}
                    </time>
                </li>
            @endforeach
        </ul>
    @else
        <p>{{ __('No newsletters have been sent yet.') }}</p>
    @endif
</section>

<?php

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use Livewire\Component;

new class extends Component {
    public Campaign $campaign;

    public function mount(Campaign $campaign): void
    {
        abort_unless($campaign->status() === CampaignStatus::Sent, 404);
    }
};
?>

<article>
    <h1>{{ $campaign->subject }}</h1>

    @foreach ($campaign->archiveSections() as $section)
        @switch($section['kind'])
            @case('text')
                <div>{!! $section['html'] !!}</div>
            @break
        @endswitch
    @endforeach
</article>

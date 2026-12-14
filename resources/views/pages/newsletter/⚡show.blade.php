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

<div>
    {{-- Breathing in, I calm body and mind. Breathing out, I smile. - Thich Nhat Hanh --}}
</div>

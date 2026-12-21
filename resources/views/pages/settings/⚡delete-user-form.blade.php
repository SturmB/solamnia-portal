<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Leave Solamnia') }}</flux:heading>
        <flux:subheading>{{ __("Permanently end your membership and remove your access to Solamnia's services") }}
        </flux:subheading>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <flux:button variant="outline" data-test="delete-user-button">
            {{ __('Leave Solamnia') }}
        </flux:button>
    </flux:modal.trigger>

    <livewire:pages::settings.delete-user-modal />
</section>

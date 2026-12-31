<?php

use App\Actions\EndMembership;
use App\Livewire\Actions\Logout;
use App\Rules\CurrentLldapPassword;
use App\Services\Pushover;
use Livewire\Component;

new class extends Component {
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout, EndMembership $endMembership, Pushover $pushover): void
    {
        $member = auth()->user();

        abort_unless($member?->canLeaveSolamnia(), 403);

        try {
            $this->validate([
                'password' => ['required', 'string', new CurrentLldapPassword($member->username)],
            ]);
        } finally {
            $this->reset('password');
        }

        $endMembership->leave($member);

        $logout();

        $pushover->send('Member left Solamnia', "{$member->name} ({$member->email}) left — remove their Plex share.");

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Are you sure you want to leave Solamnia?') }}</flux:heading>

            <flux:subheading>
                {{ __("Leaving permanently removes your Solamnia identity and newsletter subscription. You'll lose access to Solamnia's services. This cannot be undone.") }}
            </flux:subheading>
        </div>

        <flux:input wire:model="password" :label="__('Current password')" type="password" autocomplete="current-password"
            required viewable />

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="primary" type="submit" data-test="confirm-delete-user-button">
                {{ __('Leave Solamnia') }}
            </flux:button>
        </div>
    </form>
</flux:modal>

<?php

use App\Exceptions\LldapException;
use App\Livewire\Actions\Logout;
use App\Models\Subscriber;
use App\Rules\CurrentLldapPassword;
use App\Services\Lldap;
use App\Services\Pushover;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

new class extends Component {
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout, Lldap $lldap, Pushover $pushover): void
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

        try {
            $lldap->deleteUser($member->username);
        } catch (LldapException $e) {
            report($e);

            $this->addError('leaving', __("We couldn't complete your request to leave Solamnia. Please try again in a few minutes."));

            return;
        }

        $logout();

        DB::transaction(function () use ($member): void {
            $member->notifications()->delete();

            Subscriber::where('email', $member->email)->delete();

            $member->delete();
        });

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

        <flux:error name="leaving" />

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

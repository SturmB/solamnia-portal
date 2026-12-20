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

            $this->addError('password', __("We couldn't complete your request to leave Solamnia. Please try again in a few minutes."));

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
            <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

            <flux:subheading>
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </flux:subheading>
        </div>

        <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </div>
    </form>
</flux:modal>

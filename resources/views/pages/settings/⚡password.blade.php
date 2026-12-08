<?php

use App\Concerns\PasswordValidationRules;
use App\Exceptions\LldapException;
use App\Rules\CurrentLldapPassword;
use App\Services\Lldap;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Password settings')] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';

    public string $password = '';

    /** Only accounts with an LLDAP identity have a password to change here. */
    public function mount(): void
    {
        abort_unless(Auth::user()?->hasLldapIdentity(), 404);
    }

    /** Change the Member's LLDAP password, after checking their current one. */
    public function updatePassword(Lldap $lldap): void
    {
        $username = Auth::user()?->username ?? abort(404);

        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', new CurrentLldapPassword($username)],
                'password' => $this->memberPasswordRules(),
            ]);
        } finally {
            $this->reset('current_password', 'password');
        }

        try {
            $lldap->setPassword($username, $validated['password']);
        } catch (LldapException $e) {
            report($e);
            $this->addError('password', __("We couldn't change your password just now. Please try again in a few minutes."));

            return;
        }

        Flux::toast(variant: 'success', text: __('Password changed.'));
    }
};
?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Password settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Password')" :subheading="__('Change the password you use to sign in to Solamnia')">
        <form wire:submit="updatePassword" class="mt-6 space-y-6">
            <flux:input wire:model="current_password" :label="__('Current password')" type="password" required
                autocomplete="current-password" viewable />
            <flux:input wire:model="password" :label="__('New password')" type="password" required
                autocomplete="new-password" :description="__('At least 12 characters.')" viewable />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">{{ __('Change password') }}</flux:button>
                <flux:link :href="config('services.authelia.base_url').
                '/reset-password/step1'">
                    {{ __('Forgot your password?') }}
                </flux:link>
            </div>
        </form>
    </x-pages::settings.layout>
</section>

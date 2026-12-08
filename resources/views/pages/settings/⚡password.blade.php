<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Password settings')] class extends Component {
    public function mount(): void
    {
        abort_unless(Auth::user()?->username, 404);
    }
};
?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Password settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Password')" :subheading="__('Change the password you use to sign in to Solamnia')">
        <flux:link :href="config('services.authelia.base_url').
        '/reset-password/step1'">
            {{ __('Forgot your password?') }}
        </flux:link>
    </x-pages::settings.layout>
</section>

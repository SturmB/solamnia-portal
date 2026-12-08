<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Password settings')] class extends Component {
    //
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

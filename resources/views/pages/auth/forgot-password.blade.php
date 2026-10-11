<x-layouts::auth :title="__('Forgot password')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Forgot your password?')" :description="__('Enter the email address saved on your account. We\'ll email you a link to choose a new password.')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="name@gmail.com"
            />

            <flux:button variant="primary" type="submit" class="w-full" data-test="email-password-reset-link-button">
                {{ __('Email me a reset link') }}
            </flux:button>
        </form>

        <flux:text class="text-center text-sm">
            {{ __('The link works once and expires after :minutes minutes.', ['minutes' => config('auth.passwords.users.expire')]) }}
        </flux:text>

        <div class="flex flex-col items-center gap-2 text-sm">
            <flux:link :href="route('password.question')" class="font-medium" wire:navigate>{{ __('Answer your security question instead') }}</flux:link>
            <flux:link :href="route('login')" variant="subtle" wire:navigate>{{ __('Back to sign in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>

<x-layouts::auth :title="__('Reset with security question')">
    <div class="flex flex-col gap-6">
        @if ($login === null)
            <x-auth-header :title="__('Reset with security question')" :description="__('Enter your username or email. You\'ll then answer your security question and choose a new password.')" />

            <form method="POST" action="{{ route('password.question.find') }}" class="flex flex-col gap-6">
                @csrf

                <flux:input
                    name="login"
                    :label="__('Username or email')"
                    :value="old('login')"
                    type="text"
                    required
                    autofocus
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                />

                <flux:button variant="primary" type="submit" class="w-full" data-test="security-question-continue-button">
                    {{ __('Continue') }}
                </flux:button>
            </form>
        @else
            <x-auth-header :title="__('Answer your security question')" :description="__('Answer correctly to choose a new password.')" />

            <div class="flex items-center justify-between gap-3 rounded-lg bg-zinc-50 px-3 py-2 text-sm">
                <span class="min-w-0 truncate text-zinc-600">{{ __('Account:') }} <span class="font-medium text-zinc-900">{{ $login }}</span></span>
                <flux:link :href="route('password.question', ['restart' => 1])" class="shrink-0 text-sm">{{ __('Change') }}</flux:link>
            </div>

            <form method="POST" action="{{ route('password.question.reset') }}" class="flex flex-col gap-5">
                @csrf

                <flux:input
                    name="answer"
                    :label="$question"
                    type="password"
                    required
                    autofocus
                    autocomplete="off"
                    viewable
                />

                <flux:input
                    name="password"
                    :label="__('New password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />

                <flux:input
                    name="password_confirmation"
                    :label="__('Confirm new password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    viewable
                />

                <flux:button variant="primary" type="submit" class="w-full" data-test="security-question-reset-button">
                    {{ __('Change password') }}
                </flux:button>
            </form>
        @endif

        <div class="flex flex-col items-center gap-2 text-sm">
            <flux:link :href="route('password.request')" variant="subtle" wire:navigate>{{ __('Email me a reset link instead') }}</flux:link>
            <flux:link :href="route('login')" variant="subtle" wire:navigate>{{ __('Back to sign in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>

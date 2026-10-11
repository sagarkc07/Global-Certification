<x-layouts::auth :title="__('Admin sign in')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Sign in to the admin')" :description="__('For staff managing the website. Customers don\'t need an account.')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <x-passkey-verify :separator="__('Or sign in with your username')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="username"
                :label="__('Username or email')"
                :value="old('username')"
                type="text"
                required
                autofocus
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 end-0 text-sm font-medium" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot password?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Keep me signed in on this device')" :checked="old('remember')" />

            <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                {{ __('Sign in') }}
            </flux:button>
        </form>

        <p class="text-center text-sm">
            <flux:link :href="route('home')" variant="subtle">{{ __('Back to the website') }}</flux:link>
        </p>
    </div>
</x-layouts::auth>

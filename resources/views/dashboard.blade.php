<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</flux:heading>
            <flux:text class="mt-2">{{ __('This is your customer dashboard.') }}</flux:text>
        </div>

        <div class="grid auto-rows-min gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
                <flux:heading>{{ __('My certifications') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Your certifications will appear here.') }}</flux:text>
            </div>
            <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
                <flux:heading>{{ __('Applications') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Track the status of your applications.') }}</flux:text>
            </div>
            <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
                <flux:heading>{{ __('Account') }}</flux:heading>
                <flux:text class="mt-2">
                    <flux:link :href="route('profile.edit')" wire:navigate>{{ __('Manage your profile and security') }}</flux:link>
                </flux:text>
            </div>
        </div>
    </div>
</x-layouts::app>

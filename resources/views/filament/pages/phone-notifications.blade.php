<x-filament-panels::page>
    @if (! $configured)
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning" heading="Not set up on the server yet">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Phone notifications need a key pair on the server. Run <code class="rounded bg-gray-100 px-1 dark:bg-white/10">php artisan push:keys --write</code>
                once (see DEPLOYMENT.md), then reload this page.
            </p>
        </x-filament::section>
    @else
        <x-filament::section heading="This device">
            <div
                wire:ignore
                x-data="adminPhoneNotifications({ publicKey: @js($publicKey) })"
                class="space-y-4 text-sm text-gray-600 dark:text-gray-300"
            >
                <p x-show="state === 'checking'">Checking this device…</p>

                <div x-cloak x-show="state === 'install'" class="space-y-2">
                    <p class="font-medium text-gray-950 dark:text-white">First add the admin to your Home Screen.</p>
                    <p>On iPhone, notifications only work in the app on your Home Screen: tap the Share button, then <strong>Add to Home Screen</strong>. Open <strong>{{ \App\Http\Controllers\AdminAppController::SHORT_NAME }}</strong> from the Home Screen, sign in and come back to this page.</p>
                </div>

                <p x-cloak x-show="state === 'unsupported'">
                    This browser can't show notifications. On iPhone you need iOS 16.4 or newer; on a computer use Chrome, Edge, Firefox or Safari.
                </p>

                <div x-cloak x-show="state === 'denied'" class="space-y-2">
                    <p class="font-medium text-danger-600 dark:text-danger-400">Notifications are blocked on this device.</p>
                    <p>iPhone: open Settings → Notifications → {{ \App\Http\Controllers\AdminAppController::SHORT_NAME }} and switch on Allow Notifications. Computer: click the icon next to the web address, allow notifications, then reload this page.</p>
                </div>

                <div x-cloak x-show="state === 'off'" class="space-y-3">
                    <p>This device does not get notifications yet.</p>
                    <x-filament::button icon="heroicon-o-bell-alert" x-on:click="enable()" x-bind:disabled="busy">
                        Turn on notifications
                    </x-filament::button>
                </div>

                <div x-cloak x-show="state === 'on'" class="space-y-3">
                    <p class="font-medium text-success-700 dark:text-success-400">This device gets a notification for every new request.</p>
                    <div class="flex flex-wrap gap-3">
                        <x-filament::button icon="heroicon-o-paper-airplane" x-on:click="$wire.sendTest()" x-bind:disabled="busy">
                            Send a test notification
                        </x-filament::button>
                        <x-filament::button color="gray" x-on:click="disable()" x-bind:disabled="busy">
                            Turn off on this device
                        </x-filament::button>
                    </div>
                </div>

                <p x-cloak x-show="error" x-text="error" class="text-danger-600 dark:text-danger-400"></p>
            </div>
        </x-filament::section>
    @endif

    <x-filament::section heading="Set up on an iPhone" collapsible :collapsed="$devices->isNotEmpty()">
        <ol class="list-decimal space-y-1 ps-5 text-sm text-gray-600 dark:text-gray-300">
            <li>Open this website in <strong>Safari</strong> on the iPhone and sign in to the admin.</li>
            <li>Tap the Share button, then <strong>Add to Home Screen</strong>, then <strong>Add</strong>.</li>
            <li>Open <strong>{{ \App\Http\Controllers\AdminAppController::SHORT_NAME }}</strong> from the Home Screen and sign in.</li>
            <li>Open the menu, go to <strong>Phone notifications</strong>, tap <strong>Turn on notifications</strong> and then <strong>Allow</strong>.</li>
        </ol>
        <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Needs iOS 16.4 or newer. On Android, open the admin in Chrome and tap Turn on notifications (adding it to the Home Screen is optional).</p>
    </x-filament::section>

    <x-filament::section heading="Your devices">
        @if ($devices->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">No device gets notifications yet.</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/10">
                @foreach ($devices as $device)
                    <li wire:key="device-{{ $device->id }}" class="flex items-center justify-between gap-4 py-3 text-sm">
                        <span>
                            <span class="font-medium text-gray-950 dark:text-white">{{ $device->device ?? 'Device' }}</span>
                            <span class="block text-gray-500 dark:text-gray-400">Added {{ $device->created_at?->timezone(config('site.timezone'))->format('j M Y, g:i A') }}</span>
                        </span>
                        <x-filament::button
                            size="sm"
                            color="danger"
                            outlined
                            wire:click="removeDevice({{ $device->id }})"
                            wire:confirm="Stop notifications on this device?"
                        >
                            Remove
                        </x-filament::button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-panels::page>

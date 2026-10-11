<?php

namespace App\Filament\Pages;

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\AdminPush;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Each admin switches phone notifications on per device. The browser part (asking for
 * permission and subscribing) is in resources/js/admin-app.js.
 */
class PhoneNotifications extends Page
{
    /** Base64url, as browsers send the subscription keys. */
    private const KEY_PATTERN = '/^[A-Za-z0-9_-]+={0,2}$/';

    protected static ?string $slug = 'phone-notifications';

    protected static ?string $title = 'Phone notifications';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.phone-notifications';

    public function getSubheading(): string
    {
        return 'Get a notification on your phone for every new request, even when the admin panel is closed.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $push = app(AdminPush::class);

        return [
            'configured' => $push->isConfigured(),
            'publicKey' => $push->publicKey(),
            'devices' => $this->devices(),
        ];
    }

    /**
     * @param  array<mixed>  $subscription  PushSubscription.toJSON() from the browser.
     */
    public function saveSubscription(array $subscription, bool $quietly = false): bool
    {
        $validator = Validator::make($subscription, [
            'endpoint' => ['required', 'string', 'max:2000', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! PushSubscription::isAllowedEndpoint($value)) {
                    $fail('This browser uses a push service that is not supported.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:200', 'regex:'.self::KEY_PATTERN],
            'keys.auth' => ['required', 'string', 'max:100', 'regex:'.self::KEY_PATTERN],
        ]);

        if ($validator->fails()) {
            Notification::make()->danger()->title('This device could not be set up')->body($validator->errors()->first())->send();

            return false;
        }

        /** @var array{endpoint: string, keys: array{p256dh: string, auth: string}} $data */
        $data = $validator->validated();

        // The same phone may have been set up by another admin before; it now belongs to whoever is signed in.
        $device = PushSubscription::query()->firstOrNew(['endpoint_hash' => PushSubscription::hashEndpoint($data['endpoint'])]);
        $device->fill([
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => 'aes128gcm',
            'device' => $this->deviceName(),
        ]);
        $device->user()->associate($this->admin());
        $device->save();

        if (! $quietly) {
            Notification::make()->success()->title('Notifications are on for this device')->send();
        }

        return true;
    }

    public function removeSubscription(string $endpoint): void
    {
        $this->admin()->pushSubscriptions()->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))->delete();

        Notification::make()->success()->title('Notifications are off for this device')->send();
    }

    public function removeDevice(int $id): void
    {
        $this->admin()->pushSubscriptions()->whereKey($id)->delete();

        Notification::make()->success()->title('Device removed')->body('It no longer gets notifications.')->send();
    }

    public function sendTest(): void
    {
        $sent = app(AdminPush::class)->toUser($this->admin(), [
            'title' => 'Test notification',
            'body' => 'Phone notifications are working. New requests will show up like this.',
            'url' => static::getUrl(),
            'tag' => 'test',
        ]);

        $sent > 0
            ? Notification::make()->success()->title('Test sent to '.Str::plural('device', $sent, prependCount: true))->send()
            : Notification::make()->warning()->title('No device got the test')->body('Turn notifications on again on your phone, then try once more.')->send();
    }

    /**
     * @return Collection<int, PushSubscription>
     */
    private function devices(): Collection
    {
        return $this->admin()->pushSubscriptions()->latest()->get();
    }

    private function admin(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isAdmin(), 403);

        return $user;
    }

    /**
     * A readable name for the list of devices, e.g. "iPhone · Safari".
     */
    private function deviceName(): string
    {
        $agent = request()->userAgent() ?? '';

        $device = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Macintosh') => 'Mac',
            str_contains($agent, 'Windows') => 'Windows PC',
            str_contains($agent, 'Linux') => 'Linux PC',
            default => 'Device',
        };

        $browser = match (true) {
            str_contains($agent, 'Edg') => 'Edge',
            str_contains($agent, 'Firefox'), str_contains($agent, 'FxiOS') => 'Firefox',
            str_contains($agent, 'Chrome'), str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari') => 'Safari',
            default => null,
        };

        return Str::limit(implode(' · ', array_filter([$device, $browser])), 100);
    }
}

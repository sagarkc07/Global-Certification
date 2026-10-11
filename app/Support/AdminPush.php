<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\ContactMessage;
use App\Models\Enquiry;
use App\Models\IsoRequest;
use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;

/**
 * Sends phone notifications (Web Push) to admins who switched them on in "Phone notifications".
 *
 * @phpstan-type PushMessage array{title: string, body: string, url: string, tag?: string}
 */
class AdminPush
{
    /**
     * @param  ClientInterface|null  $client  Only passed in tests; otherwise Guzzle with a short timeout.
     */
    public function __construct(private ?ClientInterface $client = null) {}

    public function isConfigured(): bool
    {
        return $this->publicKey() !== null && $this->privateKey() !== null;
    }

    public function publicKey(): ?string
    {
        $key = config('webpush.vapid.public_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * Sends to every admin's devices. Nothing happens until the VAPID keys are set.
     *
     * @param  PushMessage  $message
     */
    public function toAdmins(array $message): int
    {
        if (! $this->isConfigured()) {
            return 0;
        }

        $subscriptions = PushSubscription::query()
            ->whereHas('user', fn ($query) => $query->where('role', UserRole::Admin))
            ->get();

        return $this->send($subscriptions, $message);
    }

    /**
     * @param  PushMessage  $message
     * @return int How many devices accepted the notification.
     */
    public function toUser(User $user, array $message): int
    {
        if (! $this->isConfigured()) {
            return 0;
        }

        return $this->send($user->pushSubscriptions()->get(), $message);
    }

    /**
     * Requests still marked "New", shown as the number on the app icon.
     */
    public static function newRequestCount(): int
    {
        return array_sum(array_map(
            fn (string $model): int => $model::query()->where('status', SubmissionStatus::New)->count(),
            [IsoRequest::class, Order::class, Enquiry::class, ContactMessage::class],
        ));
    }

    /**
     * Devices that the push service says are gone (app removed, notifications switched off) are forgotten.
     *
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @param  PushMessage  $message
     */
    private function send(Collection $subscriptions, array $message): int
    {
        $subscriptions = $subscriptions->filter(
            fn (PushSubscription $subscription): bool => PushSubscription::isAllowedEndpoint($subscription->endpoint),
        );

        $publicKey = $this->publicKey();
        $privateKey = $this->privateKey();

        if ($subscriptions->isEmpty() || $publicKey === null || $privateKey === null) {
            return 0;
        }

        $timeout = config()->integer('webpush.timeout', 5);

        $webPush = new WebPush(
            ['VAPID' => [
                'subject' => config()->string('webpush.vapid.subject'),
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ]],
            // A day to reach a phone that is switched off; "high" wakes it straight away.
            ['TTL' => 86400, 'urgency' => 'high'],
            $this->client ?? new Client(['timeout' => $timeout, 'connect_timeout' => $timeout, 'allow_redirects' => false]),
        );

        $payload = json_encode([...$message, 'badge' => self::newRequestCount()], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification($subscription->toWebPush(), $payload);
        }

        $delivered = 0;
        $expired = [];

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                $delivered++;
            } elseif ($report->isSubscriptionExpired()) {
                $expired[] = PushSubscription::hashEndpoint($report->getEndpoint());
            } else {
                Log::warning('Phone notification not delivered', ['reason' => $report->getReason()]);
            }
        }

        if ($expired !== []) {
            PushSubscription::query()->whereIn('endpoint_hash', $expired)->delete();
        }

        return $delivered;
    }

    private function privateKey(): ?string
    {
        $key = config('webpush.vapid.private_key');

        return is_string($key) && $key !== '' ? $key : null;
    }
}

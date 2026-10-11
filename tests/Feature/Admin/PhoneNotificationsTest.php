<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\PhoneNotifications;
use App\Filament\Resources\IsoRequests\IsoRequestResource;
use App\Models\ContactMessage;
use App\Models\IsoRequest;
use App\Models\IsoStandard;
use App\Models\Order;
use App\Models\Product;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\AdminPush;
use Database\Factories\PushSubscriptionFactory;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Minishlink\WebPush\VAPID;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

class PhoneNotificationsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{request: RequestInterface}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $keys = VAPID::createVapidKeys();
        config([
            'mail.default' => 'array',
            'queue.default' => 'database',
            'webpush.vapid.subject' => 'mailto:office@gcnpl.com',
            'webpush.vapid.public_key' => $keys['publicKey'],
            'webpush.vapid.private_key' => $keys['privateKey'],
        ]);
    }

    /**
     * Push services answer with these responses, in order; what was sent is kept in $this->sent.
     *
     * @param  list<Response|ConnectException>  $responses
     */
    private function fakePushServices(array $responses): void
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        $this->app->instance(AdminPush::class, new AdminPush(new Client(['handler' => $stack])));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withSpamGuard(array $data): array
    {
        return [
            ...$data,
            'company_website' => '',
            'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ];
    }

    private function requestIsoQuotation(): void
    {
        $this->post(route('iso-requests.store'), $this->withSpamGuard([
            'iso_standard_id' => IsoStandard::factory()->create(['code' => 'ISO 9001', 'name' => 'Quality Management'])->id,
            'company_name' => 'Himalayan Dairy',
            'contact_name' => 'Sita Sharma',
            'email' => 'sita@example.com',
            'phone' => '+977 9800000000',
        ]))->assertRedirect(route('thank-you'));
    }

    /**
     * @return array{endpoint: string, keys: array{p256dh: string, auth: string}}
     */
    private function browserSubscription(string $endpoint = 'https://web.push.apple.com/QGd0aGVyZS1waG9uZQ'): array
    {
        $subscription = PushSubscriptionFactory::browserSubscription($endpoint);

        return ['endpoint' => $endpoint, 'keys' => ['p256dh' => $subscription['public_key'], 'auth' => $subscription['auth_token']]];
    }

    public function test_the_admin_app_can_be_added_to_a_home_screen(): void
    {
        $manifest = $this->get(route('admin-app.manifest'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->json();

        $this->assertSame('GC Admin', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame(url('admin'), $manifest['start_url']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(str_replace(url('/'), '', $icon['src'])));
        }

        $this->assertFileExists(public_path('admin-sw.js'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee(route('admin-app.manifest'))
            ->assertSee('apple-mobile-web-app-title', escape: false)
            ->assertSee(asset('admin-sw.js'));
    }

    public function test_the_public_website_is_not_the_admin_app(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('admin-app.webmanifest')->assertDontSee('admin-sw.js');
    }

    public function test_admin_pages_carry_the_number_of_new_requests_for_the_app_icon(): void
    {
        foreach (['Opening hours', 'Training dates'] as $subject) {
            ContactMessage::query()->create(['name' => 'Hari KC', 'email' => 'hari@example.com', 'subject' => $subject, 'message' => 'Hello']);
        }

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('data-admin-new-requests="2"', escape: false);
    }

    public function test_admins_open_the_phone_notifications_page_and_others_cannot(): void
    {
        $this->get('/admin/phone-notifications')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin/phone-notifications')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/phone-notifications')
            ->assertOk()
            ->assertSee('Turn on notifications')
            ->assertSee('Add to Home Screen')
            ->assertSee(config('webpush.vapid.public_key'));
    }

    public function test_the_page_explains_when_the_server_has_no_keys(): void
    {
        config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/phone-notifications')
            ->assertOk()
            ->assertSee('Not set up on the server yet')
            ->assertDontSee('adminPhoneNotifications');
    }

    public function test_an_admin_switches_a_device_on_and_it_is_saved_once(): void
    {
        $admin = User::factory()->admin()->create();
        $subscription = $this->browserSubscription();

        Livewire::actingAs($admin)
            ->test(PhoneNotifications::class)
            ->assertSee('No device gets notifications yet.')
            ->call('saveSubscription', $subscription)
            ->assertReturned(true)
            ->assertNotified('Notifications are on for this device')
            ->call('saveSubscription', $subscription, true)
            ->assertReturned(true)
            ->assertDontSee('No device gets notifications yet.');

        $device = PushSubscription::query()->sole();
        $this->assertTrue($device->user->is($admin));
        $this->assertNotEmpty($device->device);
        $this->assertSame($subscription['endpoint'], $device->endpoint);
        $this->assertSame($subscription['keys']['p256dh'], $device->public_key);

        // The same phone signed in as another admin now notifies that admin.
        $other = User::factory()->admin()->create();
        Livewire::actingAs($other)->test(PhoneNotifications::class)->call('saveSubscription', $subscription, true);

        $this->assertTrue(PushSubscription::query()->sole()->user->is($other));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unsafeEndpoints(): array
    {
        return [
            'own server' => ['http://127.0.0.1/admin'],
            'not https' => ['http://web.push.apple.com/abc'],
            'other website' => ['https://evil.example.com/collect'],
            'look-alike host' => ['https://push.apple.com.evil.example.com/abc'],
            'custom port' => ['https://fcm.googleapis.com:8443/abc'],
            'with a login' => ['https://user:pass@fcm.googleapis.com/abc'],
        ];
    }

    #[DataProvider('unsafeEndpoints')]
    public function test_only_real_push_services_are_accepted(string $endpoint): void
    {
        Livewire::actingAs(User::factory()->admin()->create())
            ->test(PhoneNotifications::class)
            ->call('saveSubscription', $this->browserSubscription($endpoint))
            ->assertReturned(false)
            ->assertNotified('This device could not be set up');

        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_broken_keys_are_rejected(): void
    {
        $subscription = $this->browserSubscription();
        $subscription['keys']['auth'] = '<script>';

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(PhoneNotifications::class)
            ->call('saveSubscription', $subscription)
            ->assertReturned(false);

        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_an_admin_switches_off_only_their_own_devices(): void
    {
        $admin = User::factory()->admin()->create();
        $mine = PushSubscription::factory()->for($admin)->create();
        $theirs = PushSubscription::factory()->create();

        Livewire::actingAs($admin)
            ->test(PhoneNotifications::class)
            ->call('removeSubscription', $theirs->endpoint)
            ->call('removeDevice', $theirs->id)
            ->assertSee('iPhone');

        $this->assertModelExists($theirs);

        Livewire::actingAs($admin)->test(PhoneNotifications::class)->call('removeSubscription', $mine->endpoint);

        $this->assertModelMissing($mine);
    }

    public function test_a_new_quotation_request_sends_a_phone_notification_to_every_admin_device(): void
    {
        $iphone = PushSubscription::factory()->create();
        $android = PushSubscription::factory()->create(PushSubscriptionFactory::browserSubscription('https://fcm.googleapis.com/fcm/send/abc123'));
        $customerDevice = PushSubscription::factory()->for(User::factory())->create();

        // The iPhone accepts it; the Android app was removed, so the push service says the device is gone.
        $this->fakePushServices([new Response(201), new Response(410)]);

        $this->requestIsoQuotation();

        $this->assertCount(2, $this->sent);
        $endpoints = array_map(fn (array $sent): string => (string) $sent['request']->getUri(), $this->sent);
        $this->assertEqualsCanonicalizing([$iphone->endpoint, $android->endpoint], $endpoints);
        $this->assertNotContains($customerDevice->endpoint, $endpoints);

        $request = $this->sent[0]['request'];
        $this->assertSame('high', $request->getHeaderLine('Urgency'));
        $this->assertStringStartsWith('vapid t=', $request->getHeaderLine('Authorization'));
        $this->assertSame('aes128gcm', $request->getHeaderLine('Content-Encoding'));
        $this->assertStringNotContainsString('Sita', (string) $request->getBody(), 'The message is encrypted.');

        $this->assertModelExists($iphone);
        $this->assertModelMissing($android);
    }

    public function test_the_phone_notification_says_what_was_asked_for_and_by_whom(): void
    {
        $push = new class extends AdminPush
        {
            /** @var list<array<string, string>> */
            public array $messages = [];

            public function isConfigured(): bool
            {
                return true;
            }

            public function toAdmins(array $message): int
            {
                $this->messages[] = $message;

                return 1;
            }
        };
        $this->app->instance(AdminPush::class, $push);

        $this->requestIsoQuotation();

        $product = Product::factory()->create(['name' => 'Samsung 55 inch QLED', 'stock_quantity' => 3]);
        $this->post(route('orders.store', $product), $this->withSpamGuard([
            'quantity' => 5,
            'name' => 'Ram Thapa',
            'email' => 'ram@example.com',
            'phone' => '9800000001',
            'address' => 'Lakeside, Pokhara',
        ]))->assertRedirect(route('thank-you'));

        [$iso, $order] = $push->messages;

        $this->assertSame("ISO 9001 – Quality Management\nSita Sharma · +977 9800000000", $iso['body']);
        $this->assertSame(IsoRequestResource::getUrl('view', ['record' => IsoRequest::query()->sole()], panel: 'admin'), $iso['url']);
        $this->assertSame(IsoRequest::query()->sole()->reference(), $iso['tag']);

        $this->assertSame("5 × Samsung 55 inch QLED (only 3 in stock)\nRam Thapa · 9800000001", $order['body']);
        $this->assertSame(Order::query()->sole()->reference(), $order['tag']);
    }

    public function test_a_push_service_that_is_down_never_breaks_the_form(): void
    {
        PushSubscription::factory()->create();
        $this->fakePushServices([new ConnectException('Timed out', new Request('POST', 'https://web.push.apple.com'))]);

        $this->requestIsoQuotation();

        $this->assertSame(1, IsoRequest::query()->count());
        $this->assertSame(1, PushSubscription::query()->count(), 'A temporary failure keeps the device.');
    }

    public function test_nothing_is_sent_while_the_server_has_no_keys(): void
    {
        config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);
        PushSubscription::factory()->create();
        $this->fakePushServices([]);

        $this->requestIsoQuotation();

        $this->assertSame([], $this->sent);
    }

    public function test_an_admin_sends_a_test_notification_to_their_devices(): void
    {
        $admin = User::factory()->admin()->create();
        PushSubscription::factory()->for($admin)->create();
        PushSubscription::factory()->create();
        $this->fakePushServices([new Response(201)]);

        Livewire::actingAs($admin)
            ->test(PhoneNotifications::class)
            ->call('sendTest')
            ->assertNotified('Test sent to 1 device');

        $this->assertCount(1, $this->sent);
    }

    public function test_the_test_notification_reports_when_no_device_got_it(): void
    {
        $this->fakePushServices([]);

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(PhoneNotifications::class)
            ->call('sendTest')
            ->assertNotified('No device got the test');
    }
}

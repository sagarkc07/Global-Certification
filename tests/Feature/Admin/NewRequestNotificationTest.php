<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\IsoRequests\IsoRequestResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\IsoRequest;
use App\Models\IsoStandard;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class NewRequestNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        // A database queue with no worker running: notifications must still arrive straight away.
        config(['mail.default' => 'array', 'queue.default' => 'database', 'site.notification_email' => 'office@example.com']);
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

    public function test_admins_get_a_notification_with_the_contact_details_and_a_link_to_the_quotation(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $this->post(route('iso-requests.store'), $this->withSpamGuard([
            'iso_standard_id' => IsoStandard::factory()->create(['code' => 'ISO 22000', 'name' => 'Food Safety'])->id,
            'company_name' => 'Himalayan <b>Dairy</b>',
            'contact_name' => 'Sita Sharma',
            'email' => 'sita@example.com',
            'phone' => '+977 9800000000',
        ]))->assertRedirect(route('thank-you'));

        $request = IsoRequest::query()->sole();

        $this->assertSame(0, $customer->notifications()->count());
        $notification = $admin->unreadNotifications()->sole();
        $this->assertInstanceOf(DatabaseNotification::class, $notification);

        $this->assertStringContainsString($request->reference(), $notification->data['title']);
        $body = $notification->data['body'];
        $this->assertStringStartsWith('<strong>ISO 22000 – Food Safety</strong>', $body);
        $this->assertStringContainsString('Sita Sharma', $body);
        $this->assertStringContainsString('sita@example.com', $body);
        $this->assertStringContainsString('+977 9800000000', $body);
        $this->assertStringContainsString('Himalayan &lt;b&gt;Dairy&lt;/b&gt;', $body);
        $this->assertStringNotContainsString('<b>', $body);

        $viewUrl = IsoRequestResource::getUrl('view', ['record' => $request], panel: 'admin');
        $view = collect($notification->data['actions'])->firstWhere('url', $viewUrl);
        $this->assertIsArray($view);
        $this->assertStringContainsString('markAsRead()', $view['alpineClickHandler']);
        $this->assertStringContainsString("'close-modal', { id: 'database-notifications' }", $view['alpineClickHandler']);

        $this->actingAs($admin)->get($viewUrl)
            ->assertOk()
            ->assertSee('Sita Sharma')
            ->assertSee('sita@example.com')
            ->assertSee('+977 9800000000');
    }

    public function test_every_kind_of_request_notifies_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->post(route('orders.store', $product), $this->withSpamGuard([
            'quantity' => 1,
            'name' => 'Ram Thapa',
            'email' => 'ram@example.com',
            'phone' => '9800000001',
            'address' => 'Lakeside, Pokhara',
        ]))->assertRedirect(route('thank-you'));

        $this->post(route('enquiries.store'), $this->withSpamGuard([
            'service' => 'iso_certification',
            'name' => 'Gita Rai',
            'email' => 'gita@example.com',
            'message' => 'Please call me about training.',
        ]))->assertRedirect(route('thank-you'));

        $this->post(route('contact.store'), $this->withSpamGuard([
            'name' => 'Hari KC',
            'email' => 'hari@example.com',
            'subject' => 'Opening hours',
            'message' => 'Are you open on Saturday?',
        ]))->assertRedirect(route('thank-you'));

        $this->assertSame(3, $admin->unreadNotifications()->count());

        $orderUrl = OrderResource::getUrl('view', ['record' => Order::query()->sole()], panel: 'admin');
        $this->assertTrue($admin->notifications->contains(
            fn (DatabaseNotification $notification): bool => in_array($orderUrl, array_column($notification->data['actions'], 'url'), true),
        ));
    }

    public function test_an_order_notification_shows_the_product_and_quantity_and_warns_when_stock_is_short(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['name' => 'Samsung 55 inch QLED', 'stock_quantity' => 3]);

        foreach ([2, 5] as $quantity) {
            $this->post(route('orders.store', $product), $this->withSpamGuard([
                'quantity' => $quantity,
                'name' => 'Ram Thapa',
                'email' => 'ram@example.com',
                'phone' => '9800000001',
                'address' => 'Lakeside, Pokhara',
            ]))->assertRedirect(route('thank-you'));

            $this->travel(1)->minute();
        }

        $bodies = $admin->notifications()->reorder()->oldest()->get()->map(fn (DatabaseNotification $n): string => $n->data['body']);

        $this->assertStringStartsWith('<strong>2 × Samsung 55 inch QLED</strong><br>Ram Thapa', $bodies[0]);
        $this->assertStringNotContainsString('in stock', $bodies[0]);
        $this->assertStringStartsWith('<strong>5 × Samsung 55 inch QLED</strong><br><strong>Only 3 in stock</strong>', $bodies[1]);

        $shortOrder = Order::query()->where('quantity', 5)->sole();
        $this->assertTrue($shortOrder->exceedsStock());
        $this->actingAs($admin)->get(OrderResource::getUrl('view', ['record' => $shortOrder], panel: 'admin'))
            ->assertOk()
            ->assertSee('In stock now')
            ->assertSee('3 units')
            ->assertSee('Less than the customer asked for.');
    }

    public function test_the_admin_panel_shows_the_notification_bell(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('database-notifications', escape: false);
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Enums\EnquiryService;
use App\Enums\SubmissionStatus;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\IsoRequests\IsoRequestResource;
use App\Filament\Resources\IsoRequests\Pages\ListIsoRequests;
use App\Filament\Resources\IsoRequests\Pages\ViewIsoRequest;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\ContactMessage;
use App\Models\Enquiry;
use App\Models\IsoRequest;
use App\Models\IsoStandard;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubmissionInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    private function isoRequest(array $attributes = []): IsoRequest
    {
        return IsoRequest::query()->create([
            'company_name' => 'Himalayan Dairy Pvt. Ltd.',
            'contact_name' => 'Sita Sharma',
            'email' => 'sita@example.com',
            'phone' => '+977 9800000000',
            'industry' => 'Food',
            'employees' => '11-50',
            'message' => 'We need ISO 22000 before exporting.',
            'iso_standard_id' => IsoStandard::factory()->create(['code' => 'ISO 22000'])->id,
            ...$attributes,
        ]);
    }

    private function order(array $attributes = []): Order
    {
        $product = Product::factory()->create(['name' => 'Samsung 55 inch QLED']);

        return Order::query()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => '98000',
            'quantity' => 2,
            'name' => 'Ram Thapa',
            'email' => 'ram@example.com',
            'phone' => '9811111111',
            'address' => 'Lalitpur',
            ...$attributes,
        ]);
    }

    public function test_quotation_requests_are_listed_newest_first_with_new_ones_in_their_own_tab(): void
    {
        $new = $this->isoRequest();
        $handled = $this->isoRequest(['company_name' => 'Older Co', 'status' => SubmissionStatus::Completed]);

        Livewire::test(ListIsoRequests::class)
            ->assertOk()
            ->assertSet('activeTab', 'new')
            ->assertCanSeeTableRecords([$new])
            ->assertCanNotSeeTableRecords([$handled])
            ->set('activeTab', 'closed')
            ->assertCanSeeTableRecords([$handled])
            ->assertCanNotSeeTableRecords([$new])
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$new, $handled]);
    }

    public function test_admin_can_open_a_quotation_request_and_see_every_detail(): void
    {
        $request = $this->isoRequest();

        $this->get(IsoRequestResource::getUrl('view', ['record' => $request]))
            ->assertOk()
            ->assertSee('Sita Sharma')
            ->assertSee('Himalayan Dairy Pvt. Ltd.')
            ->assertSee('ISO 22000')
            ->assertSee('We need ISO 22000 before exporting.')
            ->assertSee('mailto:sita@example.com', false)
            ->assertSee($request->reference());
    }

    public function test_admin_can_update_the_status_and_add_internal_notes(): void
    {
        $request = $this->isoRequest();

        Livewire::test(ViewIsoRequest::class, ['record' => $request->getKey()])
            ->callAction('updateStatus', ['status' => SubmissionStatus::Quoted->value, 'internal_notes' => 'Sent quote of Rs. 85,000.'])
            ->assertHasNoActionErrors();

        $request->refresh();
        $this->assertSame(SubmissionStatus::Quoted, $request->status);
        $this->assertSame('Sent quote of Rs. 85,000.', $request->internal_notes);
    }

    public function test_status_can_be_updated_straight_from_the_list(): void
    {
        $order = $this->order();

        Livewire::test(ListOrders::class)
            ->callTableAction('updateStatus', $order, ['status' => SubmissionStatus::InProgress->value])
            ->assertHasNoTableActionErrors();

        $this->assertSame(SubmissionStatus::InProgress, $order->refresh()->status);
    }

    public function test_product_requests_show_the_product_quantity_and_customer(): void
    {
        $order = $this->order();

        Livewire::test(ListOrders::class)->assertCanSeeTableRecords([$order]);

        Livewire::test(ViewOrder::class, ['record' => $order->getKey()])
            ->assertOk()
            ->assertSee('Samsung 55 inch QLED')
            ->assertSee('Ram Thapa')
            ->assertSee('Rs. 98,000')
            ->assertSee('Lalitpur');
    }

    public function test_enquiries_can_be_filtered_to_those_about_a_product(): void
    {
        $general = Enquiry::query()->create(['name' => 'A', 'email' => 'a@example.com', 'service' => EnquiryService::Other, 'message' => 'Hello']);
        $aboutProduct = Enquiry::query()->create([
            'name' => 'B', 'email' => 'b@example.com', 'service' => EnquiryService::SmartTv, 'message' => 'Price?',
            'product_id' => Product::factory()->create()->id,
        ]);

        Livewire::test(ListEnquiries::class)
            ->assertCanSeeTableRecords([$general, $aboutProduct])
            ->filterTable('product_id', true)
            ->assertCanSeeTableRecords([$aboutProduct])
            ->assertCanNotSeeTableRecords([$general]);
    }

    public function test_admin_can_read_and_delete_a_contact_message(): void
    {
        $message = ContactMessage::query()->create([
            'name' => 'Hari', 'email' => 'hari@example.com', 'subject' => 'Office hours', 'message' => 'Are you open on Saturday?',
        ]);

        Livewire::test(ListContactMessages::class)->assertCanSeeTableRecords([$message]);

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->assertSee('Are you open on Saturday?')
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($message);
    }

    public function test_the_sidebar_shows_how_many_requests_are_new(): void
    {
        $this->isoRequest();
        $this->isoRequest(['status' => SubmissionStatus::Contacted]);

        $this->assertSame('1', IsoRequestResource::getNavigationBadge());

        IsoRequest::query()->update(['status' => SubmissionStatus::Completed]);

        $this->assertNull(IsoRequestResource::getNavigationBadge());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function inboxPaths(): array
    {
        return [
            'quotation requests' => ['/admin/iso-requests'],
            'product requests' => ['/admin/orders'],
            'enquiries' => ['/admin/enquiries'],
            'messages' => ['/admin/contact-messages'],
        ];
    }

    #[DataProvider('inboxPaths')]
    public function test_inboxes_open_for_admins_but_requests_cannot_be_created_by_hand(string $path): void
    {
        $this->get($path)->assertOk();
        $this->get($path.'/create')->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->get($path)->assertForbidden();
    }
}

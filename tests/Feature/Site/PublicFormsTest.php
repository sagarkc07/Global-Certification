<?php

namespace Tests\Feature\Site;

use App\Enums\EnquiryService;
use App\Enums\SubmissionStatus;
use App\Models\ContactMessage;
use App\Models\Enquiry;
use App\Models\IsoRequest;
use App\Models\IsoStandard;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewSubmissionReceived;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class PublicFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        config(['site.notification_email' => 'office@example.com']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withSpamGuard(array $data, int $secondsAgo = 60): array
    {
        return [
            ...$data,
            'company_website' => '',
            'form_token' => Crypt::encryptString((string) now()->subSeconds($secondsAgo)->timestamp),
        ];
    }

    private function assertCompanyNotified(string $reference): void
    {
        Notification::assertSentOnDemand(
            NewSubmissionReceived::class,
            fn (NewSubmissionReceived $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notification->reference === $reference
                && $notifiable->routes['mail'] === 'office@example.com',
        );
    }

    public function test_every_request_form_asks_the_visitor_to_confirm_their_email_and_phone(): void
    {
        $product = Product::factory()->create();

        foreach ([
            route('iso-requests.create') => 1,
            route('orders.create', $product) => 1,
            route('products.show', $product) => 1,
            route('contact') => 1,
            route('contact', ['form' => 'enquiry']) => 1,
        ] as $url => $expected) {
            $html = $this->get($url)->assertOk()
                ->assertSee('data-confirm-details', escape: false)
                ->assertSee('Are these details correct?')
                ->assertSee('data-confirm-value="email"', escape: false)
                ->assertSee('data-confirm-value="phone"', escape: false)
                ->getContent() ?: '';

            $this->assertSame($expected, substr_count($html, 'data-confirm-dialog'), $url);
        }
    }

    public function test_iso_request_is_saved_emailed_and_confirmed(): void
    {
        $standard = IsoStandard::factory()->create();

        $response = $this->post(route('iso-requests.store'), $this->withSpamGuard([
            'iso_standard_id' => $standard->id,
            'company_name' => 'Himalayan Foods Pvt. Ltd.',
            'contact_name' => 'Sita Sharma',
            'email' => 'sita@example.com',
            'phone' => '+977 9800000000',
            'employees' => '11-50',
            'message' => 'We need ISO 9001 before a tender.',
        ]));

        $request = IsoRequest::query()->sole();
        $response->assertRedirect(route('thank-you'))->assertSessionHas('submission.reference', $request->reference());

        $this->assertSame('Himalayan Foods Pvt. Ltd.', $request->company_name);
        $this->assertTrue($request->standard?->is($standard));
        $this->assertSame(SubmissionStatus::New, $request->status);
        $this->assertNull($request->user_id);
        $this->assertCompanyNotified($request->reference());

        $this->get(route('thank-you'))->assertOk()->assertSee($request->reference());
    }

    public function test_iso_request_links_signed_in_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('iso-requests.store'), $this->withSpamGuard([
            'company_name' => 'Acme',
            'contact_name' => 'Ram',
            'email' => 'ram@example.com',
            'phone' => '9800000000',
        ]))->assertRedirect(route('thank-you'));

        $this->assertSame($user->id, IsoRequest::query()->sole()->user_id);
    }

    public function test_iso_request_rejects_inactive_standard(): void
    {
        $standard = IsoStandard::factory()->create(['is_active' => false]);

        $this->post(route('iso-requests.store'), $this->withSpamGuard([
            'iso_standard_id' => $standard->id,
            'company_name' => 'Acme',
            'contact_name' => 'Ram',
            'email' => 'ram@example.com',
            'phone' => '9800000000',
        ]))->assertSessionHasErrors('iso_standard_id');

        $this->assertDatabaseCount('iso_requests', 0);
    }

    public function test_order_snapshots_product_details(): void
    {
        $product = Product::factory()->create(['name' => '55" 4K Smart TV', 'price' => 85000]);

        $this->post(route('orders.store', $product), $this->withSpamGuard([
            'quantity' => 2,
            'name' => 'Hari Thapa',
            'email' => 'hari@example.com',
            'phone' => '9811111111',
            'address' => 'Lalitpur',
        ]))->assertRedirect(route('thank-you'));

        $order = Order::query()->sole();
        $this->assertTrue($order->product?->is($product));
        $this->assertSame('55" 4K Smart TV', $order->product_name);
        $this->assertSame('85000.00', $order->unit_price);
        $this->assertSame(2, $order->quantity);
        $this->assertCompanyNotified($order->reference());

        $product->update(['name' => 'Renamed', 'price' => 1]);
        $this->assertSame('55" 4K Smart TV', $order->fresh()?->product_name);
    }

    public function test_quote_on_request_order_has_no_price(): void
    {
        $product = Product::factory()->quoteOnRequest()->create();

        $this->post(route('orders.store', $product), $this->withSpamGuard([
            'quantity' => 1,
            'name' => 'Hari Thapa',
            'email' => 'hari@example.com',
            'phone' => '9811111111',
            'address' => 'Lalitpur',
        ]))->assertRedirect(route('thank-you'));

        $this->assertNull(Order::query()->sole()->unit_price);
    }

    public function test_inactive_product_cannot_be_ordered(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->post(route('orders.store', $product), $this->withSpamGuard([
            'quantity' => 1,
            'name' => 'Hari Thapa',
            'email' => 'hari@example.com',
            'phone' => '9811111111',
            'address' => 'Lalitpur',
        ]))->assertNotFound();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_enquiry_is_saved_and_emailed(): void
    {
        $this->post(route('enquiries.store'), $this->withSpamGuard([
            'name' => 'Gita',
            'email' => 'gita@example.com',
            'service' => 'website_development',
            'message' => 'We need a new company website.',
        ]))->assertRedirect(route('thank-you'));

        $enquiry = Enquiry::query()->sole();
        $this->assertSame('website_development', $enquiry->service->value);
        $this->assertCompanyNotified($enquiry->reference());
    }

    public function test_product_enquiry_is_linked_to_the_product(): void
    {
        $product = Product::factory()->create(['name' => 'LG 55 OLED']);

        $this->post(route('enquiries.store'), $this->withSpamGuard([
            'name' => 'Gita',
            'email' => 'gita@example.com',
            'phone' => '9800000000',
            'service' => 'smart_tv',
            'product_id' => $product->id,
            'message' => 'Is this TV available for delivery in Pokhara?',
        ]))->assertRedirect(route('thank-you'));

        $enquiry = Enquiry::query()->sole();
        $this->assertTrue($enquiry->product?->is($product));

        Notification::assertSentOnDemand(
            NewSubmissionReceived::class,
            fn (NewSubmissionReceived $notification): bool => str_contains((string) ($notification->fields['Product'] ?? ''), 'LG 55 OLED'),
        );
    }

    public function test_enquiry_rejects_inactive_product(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->post(route('enquiries.store'), $this->withSpamGuard([
            'name' => 'Gita',
            'email' => 'gita@example.com',
            'service' => 'smart_tv',
            'product_id' => $product->id,
            'message' => 'Is this TV available for delivery?',
        ]))->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_contact_message_is_saved_and_emailed(): void
    {
        $this->post(route('contact.store'), $this->withSpamGuard([
            'name' => 'Bikash',
            'email' => 'bikash@example.com',
            'subject' => 'Office visit',
            'message' => 'Can I visit your office on Sunday?',
        ]))->assertRedirect(route('thank-you'));

        $message = ContactMessage::query()->sole();
        $this->assertSame('Office visit', $message->subject);
        $this->assertCompanyNotified($message->reference());
    }

    public function test_visitors_cannot_set_status_or_internal_notes(): void
    {
        $this->post(route('contact.store'), $this->withSpamGuard([
            'name' => 'Bikash',
            'email' => 'bikash@example.com',
            'subject' => 'Hello',
            'message' => 'Just saying hello to the team.',
            'status' => 'completed',
            'internal_notes' => 'VIP',
        ]));

        $message = ContactMessage::query()->sole();
        $this->assertSame(SubmissionStatus::New, $message->status);
        $this->assertNull($message->internal_notes);
    }

    public function test_validation_errors_are_friendly_and_nothing_is_saved(): void
    {
        $this->from(route('contact'))
            ->post(route('contact.store'), $this->withSpamGuard([
                'name' => '',
                'email' => 'not-an-email',
                'subject' => 'Hi',
                'message' => 'Short',
                'phone' => 'abc',
            ]))
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors([
                'name',
                'email' => 'Please enter a valid email address, e.g. name@company.com.',
                'phone' => 'Please enter a valid phone number, e.g. +977 98XXXXXXXX.',
                'message',
            ]);

        $this->assertDatabaseCount('contact_messages', 0);
        Notification::assertNothingSent();
    }

    public function test_honeypot_submissions_are_rejected(): void
    {
        $this->post(route('contact.store'), [
            ...$this->withSpamGuard([
                'name' => 'Bot',
                'email' => 'bot@example.com',
                'subject' => 'Buy now',
                'message' => 'Cheap followers for sale!',
            ]),
            'company_website' => 'https://spam.example',
        ])->assertSessionHasErrors('form_token');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_instant_submissions_are_rejected(): void
    {
        $this->post(route('contact.store'), $this->withSpamGuard([
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'subject' => 'Buy now',
            'message' => 'Cheap followers for sale!',
        ], secondsAgo: 0))->assertSessionHasErrors('form_token');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_missing_or_tampered_token_is_rejected(): void
    {
        $data = [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'subject' => 'Buy now',
            'message' => 'Cheap followers for sale!',
        ];

        $this->post(route('contact.store'), $data)->assertSessionHasErrors('form_token');
        $this->post(route('contact.store'), [...$data, 'form_token' => '12345'])->assertSessionHasErrors('form_token');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_forms_are_rate_limited_without_losing_what_the_visitor_typed(): void
    {
        $data = [
            'name' => 'Bikash',
            'email' => 'bikash@example.com',
            'subject' => 'Hello',
            'message' => 'Just saying hello to the team.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('contact.store'), $this->withSpamGuard($data))->assertRedirect(route('thank-you'));
        }

        $this->from(route('contact'))->post(route('contact.store'), $this->withSpamGuard($data))
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['form_token' => 'Too many attempts. Please wait a minute and try again.'])
            ->assertSessionHasInput('message', 'Just saying hello to the team.');
        $this->assertDatabaseCount('contact_messages', 5);
    }

    public function test_order_quantity_errors_are_friendly(): void
    {
        $product = Product::factory()->create();
        $order = ['name' => 'Sita Sharma', 'email' => 'sita@example.com', 'phone' => '9800000000', 'address' => 'Lakeside, Pokhara'];

        foreach ([
            '500' => 'You can order up to 100 at a time. For more, mention it in the notes or call us.',
            '0' => 'Please order at least 1.',
            '1.5' => 'Please enter how many you need as a whole number, e.g. 1.',
        ] as $quantity => $message) {
            $this->post(route('orders.store', $product), $this->withSpamGuard([...$order, 'quantity' => (string) $quantity]))
                ->assertSessionHasErrors(['quantity' => $message]);
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_names_and_addresses_made_of_numbers_or_symbols_are_rejected(): void
    {
        $product = Product::factory()->create();
        $nameError = 'Please enter your name using letters only, e.g. Ram Bahadur Thapa.';

        $this->post(route('orders.store', $product), $this->withSpamGuard([
            'quantity' => 2,
            'name' => '2345',
            'email' => 'sita@example.com',
            'phone' => '9800000000',
            'address' => '2345',
            'company' => '2345',
            'notes' => '!!!',
        ]))->assertSessionHasErrors([
            'name' => $nameError,
            'address' => 'Please enter a proper delivery or office address in words, not only numbers or symbols.',
            'company',
            'notes',
        ]);

        $this->post(route('iso-requests.store'), $this->withSpamGuard([
            'company_name' => '12345',
            'contact_name' => 'Sita 2',
            'email' => 'sita@example.com',
            'phone' => '9800000000',
            'address' => '44600',
            'industry' => '99',
        ]))->assertSessionHasErrors(['company_name', 'contact_name' => $nameError, 'address', 'industry']);

        $this->post(route('enquiries.store'), $this->withSpamGuard([
            'name' => '...',
            'email' => 'sita@example.com',
            'service' => EnquiryService::SoftwareDevelopment->value,
            'message' => '1234567890 1234567890',
        ]))->assertSessionHasErrors(['name' => $nameError, 'message']);

        $this->post(route('contact.store'), $this->withSpamGuard([
            'name' => '9800000000',
            'email' => 'sita@example.com',
            'subject' => '123',
            'message' => '1234567890 1234567890',
        ]))->assertSessionHasErrors(['name' => $nameError, 'subject', 'message']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('iso_requests', 0);
        $this->assertDatabaseCount('enquiries', 0);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_real_names_and_addresses_in_any_script_are_accepted(): void
    {
        $product = Product::factory()->create();

        $this->post(route('orders.store', $product), $this->withSpamGuard([
            'quantity' => 1,
            'name' => "Ram B. Thapa-Magar O'Neil",
            'email' => 'ram@example.com',
            'phone' => '9800000000',
            'address' => 'Pokhara-27, Talchowk',
            'company' => '3M Nepal Pvt. Ltd.',
        ]))->assertSessionHasNoErrors();

        $this->post(route('contact.store'), $this->withSpamGuard([
            'name' => 'सीता शर्मा',
            'email' => 'sita@example.com',
            'subject' => 'ISO 9001',
            'message' => 'नमस्ते, हामीलाई ISO 9001 बारे जानकारी चाहियो।',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('orders', ['name' => "Ram B. Thapa-Magar O'Neil", 'address' => 'Pokhara-27, Talchowk']);
        $this->assertDatabaseHas('contact_messages', ['name' => 'सीता शर्मा']);
    }

    public function test_order_address_longer_than_the_database_column_is_a_friendly_error(): void
    {
        $product = Product::factory()->create();

        $this->post(route('orders.store', $product), $this->withSpamGuard([
            'quantity' => 1,
            'name' => 'Sita',
            'email' => 'sita@example.com',
            'phone' => '9800000000',
            'address' => str_repeat('a', 256),
        ]))->assertSessionHasErrors('address');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_the_same_form_cannot_be_sent_twice(): void
    {
        $data = $this->withSpamGuard([
            'name' => 'Bikash',
            'email' => 'bikash@example.com',
            'subject' => 'Hello',
            'message' => 'Just saying hello to the team.',
        ]);

        $this->post(route('contact.store'), $data)->assertRedirect(route('thank-you'));
        $this->post(route('contact.store'), $data)
            ->assertSessionHasErrors(['form_token' => 'This form has already been sent. Refresh the page to send another.']);

        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_a_form_with_a_mistake_can_be_corrected_and_sent(): void
    {
        $data = $this->withSpamGuard([
            'name' => 'Bikash',
            'email' => 'not-an-email',
            'subject' => 'Hello',
            'message' => 'Just saying hello to the team.',
        ]);

        $this->post(route('contact.store'), $data)->assertSessionHasErrors('email');
        $this->post(route('contact.store'), [...$data, 'email' => 'bikash@example.com'])->assertRedirect(route('thank-you'));

        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_an_expired_page_goes_back_to_the_form_with_the_typed_details(): void
    {
        // The CSRF check is normally skipped in tests; this copy runs it.
        $this->app->singleton(PreventRequestForgery::class, fn ($app): PreventRequestForgery => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->from(route('contact'))->post(route('contact.store'), $this->withSpamGuard([
            '_token' => 'expired',
            'name' => 'Bikash',
            'email' => 'bikash@example.com',
            'subject' => 'Hello',
            'message' => 'Typed before lunch, sent after.',
        ]))
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('form_token')
            ->assertSessionHasInput('message', 'Typed before lunch, sent after.')
            ->assertSessionMissing('_old_input.form_token');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_unexpected_input_types_are_rejected_without_an_error_page(): void
    {
        $this->post(route('contact.store'), [
            'name' => ['Bot'],
            'email' => 'bot@example.com',
            'subject' => 'Hi',
            'message' => 'Array payload test.',
            'form_token' => ['x'],
        ])->assertRedirect()->assertSessionHasErrors(['name', 'form_token']);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_notification_email_shows_visitor_text_without_links_or_images(): void
    {
        $mail = (new NewSubmissionReceived('New contact message', 'CM-1', [
            'Message' => 'Please [verify your account](https://evil.example) ![pixel](https://tracker.example/p.gif) O\'Brien & Co.',
        ]))->toMail(new AnonymousNotifiable);

        $html = (string) $mail->render();

        $this->assertStringNotContainsString('href="https://evil.example', $html);
        $this->assertStringNotContainsString('<img src="https://tracker.example', $html);
        $this->assertStringContainsString('Please [verify your account](https://evil.example)', $html);
    }

    public function test_mail_failure_does_not_lose_the_submission(): void
    {
        Notification::swap(new class
        {
            public function route(): never
            {
                throw new RuntimeException('SMTP down');
            }
        });

        $this->post(route('contact.store'), $this->withSpamGuard([
            'name' => 'Bikash',
            'email' => 'bikash@example.com',
            'subject' => 'Hello',
            'message' => 'Just saying hello to the team.',
        ]))->assertRedirect(route('thank-you'));

        $this->assertDatabaseCount('contact_messages', 1);
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::resetPasswords());
    }

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.request'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_sign_in_page_links_to_forgot_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'), false)
            ->assertSee('Forgot password?');
    }

    public function test_the_answer_is_the_same_whether_or_not_the_email_has_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->admin()->create(['email' => 'owner@gmail.com']);
        $message = 'If that email address belongs to an account, we have sent it a link to choose a new password.';

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'stranger@gmail.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors();
        $this->get(route('password.request'))->assertSee($message);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'Owner@Gmail.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors();
        $this->get(route('password.request'))->assertSee($message);

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_emails_are_stored_in_lowercase(): void
    {
        $user = User::factory()->create(['email' => '  Owner@Gmail.COM ']);

        $this->assertSame('owner@gmail.com', $user->refresh()->email);
    }

    public function test_a_mail_server_outage_shows_a_message_instead_of_an_error_page(): void
    {
        Exceptions::fake();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 9, 'mail.mailers.smtp.timeout' => 2]);
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'We could not send the email right now. Please try again in a few minutes.']);

        Exceptions::assertReported(TransportException::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.request'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get(route('password.reset', $notification->token));

            $response->assertOk();

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.request'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login', absolute: false));

            return true;
        });
    }
}

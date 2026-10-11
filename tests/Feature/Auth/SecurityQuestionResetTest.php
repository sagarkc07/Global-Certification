<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\PasswordChangedWithSecurityQuestion;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityQuestionResetTest extends TestCase
{
    use RefreshDatabase;

    private const QUESTION = 'Which school did you attend first?';

    private const ANSWER = 'Example Campus';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['username' => 'admin', 'password' => 'old-password-1']);
        $this->admin->setSecurityQuestion(self::QUESTION, self::ANSWER);
    }

    public function test_forgot_password_page_offers_the_security_question(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee(route('password.question'), false)
            ->assertSee('Answer your security question instead');
    }

    public function test_the_answer_is_stored_hashed_and_never_shown(): void
    {
        $this->admin->refresh();

        $this->assertNotSame(self::ANSWER, $this->admin->security_answer);
        $this->assertStringNotContainsStringIgnoringCase('example', (string) $this->admin->security_answer);
        $this->assertTrue(Hash::isHashed((string) $this->admin->security_answer));
        $this->assertArrayNotHasKey('security_answer', $this->admin->toArray());
    }

    public function test_naming_the_account_shows_its_question(): void
    {
        $this->post(route('password.question.find'), ['login' => 'Admin'])
            ->assertRedirect(route('password.question'));

        $this->get(route('password.question'))
            ->assertOk()
            ->assertSee(self::QUESTION)
            ->assertSee('admin');
    }

    public function test_unknown_accounts_get_the_default_question_so_accounts_cannot_be_discovered(): void
    {
        $this->post(route('password.question.find'), ['login' => 'nobody@gmail.com']);

        $this->get(route('password.question'))->assertOk()->assertSee(User::DEFAULT_SECURITY_QUESTION);

        $this->post(route('password.question.reset'), $this->resetData(self::ANSWER))
            ->assertSessionHasErrors(['answer' => 'That answer is not correct.']);
    }

    #[DataProvider('acceptedAnswers')]
    public function test_the_right_answer_lets_the_user_choose_a_new_password(string $answer): void
    {
        Event::fake([PasswordReset::class]);
        $this->post(route('password.question.find'), ['login' => $this->admin->email]);

        $this->post(route('password.question.reset'), $this->resetData($answer))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your password has been changed. Sign in with your new password.')
            ->assertSessionMissing('security_question.login');

        $this->assertTrue(Hash::check('new-password-2', $this->admin->refresh()->password));
        Event::assertDispatched(PasswordReset::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function acceptedAnswers(): array
    {
        return [
            'exact' => [self::ANSWER],
            'different capitals' => ['example campus'],
            'extra spaces' => ['  Example   Campus '],
        ];
    }

    #[DataProvider('rejectedAnswers')]
    public function test_any_other_answer_is_rejected_and_the_password_stays(string $answer): void
    {
        $this->post(route('password.question.find'), ['login' => 'admin']);

        $this->post(route('password.question.reset'), $this->resetData($answer))
            ->assertSessionHasErrors(['answer' => 'That answer is not correct.']);

        $this->assertTrue(Hash::check('old-password-1', $this->admin->refresh()->password));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedAnswers(): array
    {
        return [
            'only part of it' => ['Example'],
            'something else' => ['Another Campus'],
            'extra words' => ['Example Campus Kathmandu'],
        ];
    }

    public function test_a_weak_new_password_is_rejected_even_with_the_right_answer(): void
    {
        $this->post(route('password.question.find'), ['login' => 'admin']);

        $this->post(route('password.question.reset'), ['answer' => self::ANSWER, 'password' => 'abc', 'password_confirmation' => 'xyz'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password-1', $this->admin->refresh()->password));
    }

    public function test_the_answer_is_never_kept_in_the_session(): void
    {
        $this->post(route('password.question.find'), ['login' => 'admin']);

        $this->post(route('password.question.reset'), $this->resetData('Wrong Guess'));

        $this->assertNull(session()->getOldInput('answer'));
    }

    public function test_five_wrong_answers_lock_the_account_for_a_while(): void
    {
        $this->post(route('password.question.find'), ['login' => 'admin']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('password.question.reset'), $this->resetData('Guess '.$attempt));
        }

        $this->post(route('password.question.reset'), $this->resetData(self::ANSWER))
            ->assertSessionHasErrors(['answer' => 'Too many wrong answers. Try again in 15 minutes.']);

        $this->assertTrue(Hash::check('old-password-1', $this->admin->refresh()->password));
    }

    public function test_naming_the_account_by_username_and_by_email_shares_one_set_of_attempts(): void
    {
        $this->post(route('password.question.find'), ['login' => 'admin']);
        foreach (range(1, 3) as $attempt) {
            $this->post(route('password.question.reset'), $this->resetData('Guess '.$attempt));
        }

        $this->post(route('password.question.find'), ['login' => $this->admin->email]);
        foreach (range(4, 5) as $attempt) {
            $this->post(route('password.question.reset'), $this->resetData('Guess '.$attempt));
        }

        $this->post(route('password.question.reset'), $this->resetData(self::ANSWER))
            ->assertSessionHasErrors(['answer' => 'Too many wrong answers. Try again in 15 minutes.']);
        $this->assertTrue(Hash::check('old-password-1', $this->admin->refresh()->password));
    }

    public function test_one_network_address_cannot_keep_guessing_across_many_accounts(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        foreach (range(1, 10) as $attempt) {
            $this->post(route('password.question.find'), ['login' => "someone{$attempt}@example.com"]);
            $this->post(route('password.question.reset'), $this->resetData('Guess'));
        }

        $this->post(route('password.question.find'), ['login' => 'admin']);
        $this->post(route('password.question.reset'), $this->resetData(self::ANSWER))
            ->assertSessionHasErrors(['answer' => 'Too many wrong answers. Try again in 15 minutes.']);
        $this->assertTrue(Hash::check('old-password-1', $this->admin->refresh()->password));
    }

    public function test_the_owner_is_emailed_when_the_password_is_changed_this_way(): void
    {
        Notification::fake();
        $this->post(route('password.question.find'), ['login' => 'admin']);

        $this->post(route('password.question.reset'), $this->resetData(self::ANSWER))->assertRedirect(route('login'));

        Notification::assertSentTo($this->admin, PasswordChangedWithSecurityQuestion::class);
    }

    public function test_accounts_without_a_question_cannot_be_reset_this_way(): void
    {
        $staff = User::factory()->admin()->create(['username' => 'staff']);
        $this->post(route('password.question.find'), ['login' => 'staff']);

        $this->get(route('password.question'))->assertSee(User::DEFAULT_SECURITY_QUESTION);
        $this->post(route('password.question.reset'), $this->resetData(''))->assertSessionHasErrors('answer');
        $this->assertFalse($staff->checkSecurityAnswer(''));
    }

    public function test_the_reset_step_needs_an_account_first(): void
    {
        $this->post(route('password.question.reset'), $this->resetData(self::ANSWER))
            ->assertRedirect(route('password.question'));
    }

    public function test_change_account_link_starts_over(): void
    {
        $this->post(route('password.question.find'), ['login' => 'admin']);

        $this->get(route('password.question', ['restart' => 1]))
            ->assertOk()
            ->assertSee('Username or email')
            ->assertDontSee(self::QUESTION);
    }

    public function test_signed_in_users_set_their_question_in_security_settings(): void
    {
        $staff = User::factory()->admin()->create();
        $this->actingAs($staff)->withSession(['auth.password_confirmed_at' => time()]);

        $this->get(route('security.edit'))->assertOk()->assertSee('Not set yet');

        Livewire::test('pages::settings.security')
            ->assertSet('security_question', User::DEFAULT_SECURITY_QUESTION)
            ->set('security_answer', 'Kathmandu Campus')
            ->call('saveSecurityQuestion')
            ->assertHasNoErrors()
            ->assertSet('security_answer', '')
            ->assertSet('hasSecurityQuestion', true);

        $this->assertTrue($staff->refresh()->checkSecurityAnswer('kathmandu campus'));
        $this->assertSame(User::DEFAULT_SECURITY_QUESTION, $staff->security_question);
    }

    /**
     * @return array<string, string>
     */
    private function resetData(string $answer): array
    {
        return ['answer' => $answer, 'password' => 'new-password-2', 'password_confirmation' => 'new-password-2'];
    }
}

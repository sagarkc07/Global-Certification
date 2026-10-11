<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\ResetUserPassword;
use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordChangedWithSecurityQuestion;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * "Forgot password" without email: the user names their account, answers its security question
 * and chooses a new password. Unknown accounts get the default question and every answer fails,
 * so the form can't be used to find out which accounts exist.
 */
class SecurityQuestionController extends Controller
{
    use PasswordValidationRules;

    private const SESSION_KEY = 'security_question.login';

    /** Wrong answers allowed per account before it is locked for DECAY_SECONDS. */
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 15 * 60;

    /** Wrong answers allowed from one network address (across all accounts) in DECAY_SECONDS. */
    private const MAX_ATTEMPTS_PER_IP = 10;

    /** bcrypt hash of a random value, checked when there is no real answer to compare against. */
    private const DUMMY_HASH = '$2y$12$5bg55fTIfKkS.0HtZ6G/g.UeBzJF/HLX9whdwdwTwdaptihCAyd0q';

    public function show(Request $request): View
    {
        if ($request->boolean('restart')) {
            $request->session()->forget(self::SESSION_KEY);
        }

        $login = $request->session()->get(self::SESSION_KEY);
        $login = is_string($login) ? $login : null;

        return view('pages::auth.security-question', [
            'login' => $login,
            'question' => $login !== null ? $this->questionFor($login) : null,
        ]);
    }

    public function find(Request $request): RedirectResponse
    {
        $validated = $request->validate(['login' => ['required', 'string', 'max:255']]);

        $request->session()->put(self::SESSION_KEY, Str::lower(trim($validated['login'])));

        return to_route('password.question');
    }

    public function reset(Request $request, ResetUserPassword $resetUserPassword): RedirectResponse
    {
        $login = $request->session()->get(self::SESSION_KEY);

        if (! is_string($login)) {
            return to_route('password.question');
        }

        $request->validate([
            'answer' => ['required', 'string', 'max:255'],
            'password' => $this->passwordRules(),
        ]);

        $user = User::findForLogin($login);

        // Keyed by account, so naming it by username and by email doesn't give two sets of attempts.
        $throttleKeys = [
            'security-question|'.($user?->getKey() ?? 'unknown:'.$login) => self::MAX_ATTEMPTS,
            'security-question-ip|'.$request->ip() => self::MAX_ATTEMPTS_PER_IP,
        ];

        foreach ($throttleKeys as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw ValidationException::withMessages([
                    'answer' => __('Too many wrong answers. Try again in :minutes minutes.', [
                        'minutes' => ceil(RateLimiter::availableIn($key) / 60),
                    ]),
                ]);
            }
        }

        $answer = $request->string('answer')->toString();

        if ($user === null || ! $user->hasSecurityQuestion()) {
            // Same work as a real check, so the response time doesn't reveal which accounts exist.
            Hash::check($answer, self::DUMMY_HASH);
        }

        if ($user === null || ! $user->checkSecurityAnswer($answer)) {
            foreach (array_keys($throttleKeys) as $key) {
                RateLimiter::hit($key, self::DECAY_SECONDS);
            }

            throw ValidationException::withMessages(['answer' => __('That answer is not correct.')]);
        }

        $resetUserPassword->reset($user, [
            'password' => $request->string('password')->toString(),
            'password_confirmation' => $request->string('password_confirmation')->toString(),
        ]);
        $user->setRememberToken(Str::random(60));
        $user->save();

        RateLimiter::clear('security-question|'.$user->getKey());
        $request->session()->forget(self::SESSION_KEY);
        event(new PasswordReset($user));

        try {
            $user->notify(new PasswordChangedWithSecurityQuestion($request->ip() ?? 'unknown'));
        } catch (Throwable $e) {
            report($e);
        }

        return to_route('login')->with('status', __('Your password has been changed. Sign in with your new password.'));
    }

    private function questionFor(string $login): string
    {
        $user = User::findForLogin($login);
        $question = $user?->hasSecurityQuestion() ? $user->security_question : null;

        return $question ?? User::DEFAULT_SECURITY_QUESTION;
    }
}

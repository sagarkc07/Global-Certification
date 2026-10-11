<?php

namespace App\Http\Requests\Site;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Validator;

/**
 * Base request for public website forms. Adds spam protection on top of the field rules:
 * a hidden honeypot field and a signed timestamp that rejects instant (bot) submissions.
 * Rate limiting is applied separately by the `throttle:public-forms` route middleware.
 */
abstract class PublicFormRequest extends FormRequest
{
    public const MIN_SECONDS = 3;

    public const MAX_SECONDS = 60 * 60 * 24;

    /**
     * @return array<string, mixed>
     */
    abstract protected function fieldRules(): array;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->fieldRules(),
            'company_website' => ['nullable', 'string'],
            'form_token' => ['required', 'string'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (filled($this->input('company_website'))) {
                    $validator->errors()->add('form_token', __('Sorry, your submission could not be processed. Please try again.'));

                    return;
                }

                $seconds = $this->secondsSinceFormLoaded();

                if ($seconds === null || $seconds > self::MAX_SECONDS) {
                    $validator->errors()->add('form_token', __('This form has expired. Please check your details and submit again.'));
                } elseif ($seconds < self::MIN_SECONDS) {
                    $validator->errors()->add('form_token', __('That was very quick! Please wait a moment and submit again.'));
                } elseif ($validator->errors()->isEmpty() && ! $this->claimFormToken()) {
                    $validator->errors()->add('form_token', __('This form has already been sent. Refresh the page to send another.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'form_token.required' => __('This form has expired. Please refresh the page and try again.'),
            'email.email' => __('Please enter a valid email address, e.g. name@company.com.'),
            'phone.regex' => __('Please enter a valid phone number, e.g. +977 98XXXXXXXX.'),
            'name.regex' => __('Please enter your name using letters only, e.g. Ram Bahadur Thapa.'),
            'contact_name.regex' => __('Please enter your name using letters only, e.g. Ram Bahadur Thapa.'),
            'regex' => __('Please enter a proper :attribute in words, not only numbers or symbols.'),
        ];
    }

    /**
     * Validated form fields without the spam-protection fields.
     *
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return $this->safe()->except(['company_website', 'form_token']);
    }

    /**
     * @return array<int, string>
     */
    protected function phoneRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'];
    }

    /**
     * A person's name in any script (e.g. Nepali): letters, spaces, dots, apostrophes and hyphens, never digits.
     *
     * @return array<int, string>
     */
    protected function personNameRules(): array
    {
        return ['required', 'string', 'regex:/^\p{L}[\p{L}\p{M}\s.\'’-]*$/u', 'min:2', 'max:255'];
    }

    /**
     * Free text such as an address, company or message: digits are fine ("Pokhara-27"),
     * but it must contain at least one real word, so "2345" or "!!!" are rejected.
     *
     * @return array<int, string>
     */
    protected function textRules(bool $required = true, int $min = 2, int $max = 255): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'regex:/\p{L}{2,}/u', "min:{$min}", "max:{$max}"];
    }

    /**
     * Each rendered form can be sent once, so a double click, a resubmit after pressing Back,
     * or a replayed request never creates a second copy of the same submission.
     */
    private function claimFormToken(): bool
    {
        $token = $this->input('form_token');

        return is_string($token) && Cache::add('public-form-token:'.hash('sha256', $token), true, self::MAX_SECONDS);
    }

    private function secondsSinceFormLoaded(): ?int
    {
        $token = $this->input('form_token');

        if (! is_string($token)) {
            return null;
        }

        try {
            $timestamp = (int) Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        return now()->getTimestamp() - $timestamp;
    }
}

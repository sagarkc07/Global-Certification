<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string $email
 * @property UserRole $role
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $security_question
 * @property string|null $security_answer
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'username', 'email', 'password'])]
#[Hidden(['password', 'security_answer', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public const USERNAME_PATTERN = '/^[A-Za-z0-9._-]+$/';

    /** Suggested when setting a question, and shown for unknown accounts so the reset form doesn't reveal who has one. */
    public const DEFAULT_SECURITY_QUESTION = 'Which college did you complete your Bachelors?';

    /**
     * `role` is intentionally not fillable so it can never be set from user input.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'customer',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'security_answer' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Usernames are case-insensitive, so they are always stored in lowercase.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => filled($value) ? Str::lower(trim($value)) : null,
        );
    }

    /**
     * Stored in lowercase because sign-in and the password reset form lowercase what is typed.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::lower(trim($value)),
        );
    }

    /**
     * A mail server outage shows a message on the form instead of an error page.
     *
     * @param  string  $token
     *
     * @throws ValidationException
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        try {
            parent::sendPasswordResetNotification($token);
        } catch (TransportExceptionInterface $e) {
            report($e);

            throw ValidationException::withMessages([
                'email' => __('We could not send the email right now. Please try again in a few minutes.'),
            ]);
        }
    }

    public function setSecurityQuestion(string $question, #[\SensitiveParameter] string $answer): void
    {
        $this->forceFill([
            'security_question' => Str::squish($question),
            'security_answer' => self::normaliseSecurityAnswer($answer),
        ])->save();
    }

    public function hasSecurityQuestion(): bool
    {
        return filled($this->security_question) && filled($this->security_answer);
    }

    /**
     * Capital letters and extra spaces don't matter ("my  answer" matches "My Answer"); anything else does.
     */
    public function checkSecurityAnswer(#[\SensitiveParameter] string $answer): bool
    {
        $hash = $this->security_answer;

        return filled($this->security_question) && $hash !== null && $hash !== ''
            && Hash::check(self::normaliseSecurityAnswer($answer), $hash);
    }

    private static function normaliseSecurityAnswer(string $answer): string
    {
        return Str::lower(Str::squish($answer));
    }

    /**
     * Staff sign in with either their username or their email address. Usernames can't contain "@".
     */
    public static function findForLogin(string $login): ?self
    {
        $login = Str::lower(trim($login));

        if ($login === '') {
            return null;
        }

        return static::query()->where(str_contains($login, '@') ? 'email' : 'username', $login)->first();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer;
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * @return HasMany<PushSubscription, $this>
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->isAdmin();
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}

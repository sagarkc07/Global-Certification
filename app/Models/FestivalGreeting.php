<?php

namespace App\Models;

use App\Enums\FestivalTheme;
use App\Support\SafeUrl;
use Carbon\CarbonImmutable;
use Database\Factories\FestivalGreetingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A festival greeting shown full screen, with confetti and fireworks, once per visitor session.
 *
 * @property int $id
 * @property string $name
 * @property FestivalTheme $theme
 * @property string $greeting_ne
 * @property string|null $heading
 * @property string|null $message
 * @property string $link_label
 * @property string|null $link_url
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'name', 'theme', 'greeting_ne', 'heading', 'message', 'link_label', 'link_url', 'starts_at', 'ends_at', 'is_active',
])]
class FestivalGreeting extends Model
{
    /** @use HasFactory<FestivalGreetingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'theme' => FestivalTheme::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Switched on and inside its dates right now. When dates overlap, the most recently started greeting wins.
     *
     * @param  Builder<static>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $now = now();

        $query->where('is_active', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now)
            ->orderByDesc('starts_at')
            ->orderByDesc('id');
    }

    /**
     * @return 'live'|'scheduled'|'ended'|'off'
     */
    public function state(): string
    {
        return match (true) {
            ! $this->is_active => 'off',
            $this->ends_at->isPast() => 'ended',
            $this->starts_at->isFuture() => 'scheduled',
            default => 'live',
        };
    }

    /**
     * The Nepali greeting as the card's title: with three or more words, the last word
     * ("शुभकामना") gets a line of its own in the second colour.
     *
     * @return array{0: string, 1: string|null}
     */
    public function titleLines(): array
    {
        $words = preg_split('/\s+/u', trim($this->greeting_ne), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) < 3) {
            return [implode(' ', $words), null];
        }

        $last = array_pop($words);

        return [implode(' ', $words), $last];
    }

    /**
     * Where the text link goes: the admin's link, or the ISO certification request page.
     */
    public function linkUrl(): string
    {
        return SafeUrl::sanitize($this->link_url) ?? route('iso-requests.create');
    }

    /**
     * Changes whenever the greeting is edited, so an updated greeting is shown again in the same session.
     */
    public function sessionKey(): string
    {
        return 'festive-'.$this->id.'-'.($this->updated_at->timestamp ?? 0);
    }
}

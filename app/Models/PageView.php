<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One public page view. `visitor` is a keyed hash of IP + browser + day: it counts unique
 * visitors per day but can't be turned back into an IP address or followed across days.
 *
 * @property int $id
 * @property string $viewed_on Y-m-d, kept as a plain string so day comparisons behave the same on MySQL and SQLite
 * @property string $path
 * @property string $visitor
 * @property string|null $referrer_host
 * @property string $device
 * @property Carbon|null $created_at
 */
#[Fillable(['viewed_on', 'path', 'visitor', 'referrer_host', 'device'])]
class PageView extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    public const DEVICES = ['desktop' => 'Computer', 'mobile' => 'Phone', 'tablet' => 'Tablet'];

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('viewed_on', '<', today(config('site.timezone'))->subDays((int) config('site.visits_retention_days'))->toDateString());
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayOrder;
use Database\Factories\IsoStandardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $code
 * @property string $slug
 * @property string $name
 * @property string $short_description
 * @property string $description
 * @property array<int, string>|null $benefits
 * @property string $color
 * @property bool $is_featured
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'slug', 'name', 'short_description', 'description', 'benefits', 'color', 'is_featured', 'sort_order', 'is_active'])]
class IsoStandard extends Model
{
    /** @use HasFactory<IsoStandardFactory> */
    use HasDisplayOrder, HasFactory;

    public const COLORS = ['teal', 'navy', 'gold', 'emerald', 'sky', 'rose'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'benefits' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Short number shown inside the seal, e.g. "9001".
     */
    public function sealNumber(): string
    {
        return preg_match('/\d{4,5}/', $this->code, $m) === 1 ? $m[0] : $this->code;
    }

    /**
     * Code without the edition year, e.g. "ISO 9001" or "ISO/IEC 27001".
     */
    public function shortCode(): string
    {
        return trim(Str::before($this->code, ':'));
    }

    /**
     * Photo for the standard's page: images/site/{slug}.jpg when bundled, otherwise a general audit photo.
     */
    public function imageUrl(): string
    {
        $path = "images/site/{$this->slug}.jpg";

        return asset(is_file(public_path($path)) ? $path : 'images/site/iso-audit.jpg');
    }

    /**
     * @return HasMany<IsoRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(IsoRequest::class);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayOrder;
use App\Support\PublicDisk;
use App\Support\SafeUrl;
use Database\Factories\AccreditationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An accreditation or membership mark shown next to the ISO services.
 *
 * @property int $id
 * @property string $name
 * @property string|null $reference
 * @property string|null $logo_path
 * @property string|null $url
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'reference', 'logo_path', 'url', 'sort_order', 'is_active'])]
class Accreditation extends Model
{
    /** @use HasFactory<AccreditationFactory> */
    use HasDisplayOrder, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function logoUrl(): ?string
    {
        return PublicDisk::url($this->logo_path);
    }

    public function link(): ?string
    {
        return SafeUrl::sanitize($this->url);
    }
}

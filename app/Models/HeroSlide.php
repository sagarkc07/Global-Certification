<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayOrder;
use App\Support\PublicDisk;
use App\Support\SafeUrl;
use Database\Factories\HeroSlideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $eyebrow
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $image_path
 * @property bool $image_on_right
 * @property string|null $primary_label
 * @property string|null $primary_url
 * @property string|null $secondary_label
 * @property string|null $secondary_url
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'eyebrow', 'title', 'subtitle', 'image_path', 'image_on_right', 'primary_label', 'primary_url',
    'secondary_label', 'secondary_url', 'sort_order', 'is_active',
])]
class HeroSlide extends Model
{
    /** @use HasFactory<HeroSlideFactory> */
    use HasDisplayOrder, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'image_on_right' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function imageUrl(): ?string
    {
        return PublicDisk::url($this->image_path);
    }

    /**
     * Buttons with both a label and a safe URL.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function actions(): array
    {
        $actions = [];

        foreach ([[$this->primary_label, $this->primary_url], [$this->secondary_label, $this->secondary_url]] as [$label, $url]) {
            $url = SafeUrl::sanitize($url);

            if (filled($label) && $url !== null) {
                $actions[] = ['label' => (string) $label, 'url' => $url];
            }
        }

        return $actions;
    }
}

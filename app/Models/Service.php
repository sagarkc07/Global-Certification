<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayOrder;
use App\Support\PublicDisk;
use App\Support\SafeUrl;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A "What we do" card on the home page.
 *
 * @property int $id
 * @property string $title
 * @property string $summary
 * @property string|null $image_path
 * @property string|null $link_label
 * @property string|null $link_url
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'summary', 'image_path', 'link_label', 'link_url', 'sort_order', 'is_active'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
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

    public function imageUrl(): ?string
    {
        return PublicDisk::url($this->image_path);
    }

    public function url(): ?string
    {
        return SafeUrl::sanitize($this->link_url);
    }
}

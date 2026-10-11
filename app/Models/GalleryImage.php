<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayOrder;
use App\Support\PublicDisk;
use Database\Factories\GalleryImageFactory;
use ErrorException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A photo in the gallery carousel on the home and Clients pages.
 *
 * @property int $id
 * @property string $title
 * @property string $image_path
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'image_path', 'sort_order', 'is_active'])]
class GalleryImage extends Model
{
    /** @use HasFactory<GalleryImageFactory> */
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

    /**
     * Width and height of the photo, so the carousel shows it uncropped and reserves its space
     * before it loads. Falls back to 4:3 when the file is missing or not a readable image.
     *
     * @return array{int, int}
     */
    public function dimensions(): array
    {
        $disk = Storage::disk('public');

        try {
            $size = $this->image_path !== '' && $disk->exists($this->image_path) ? getimagesize($disk->path($this->image_path)) : false;
        } catch (ErrorException) {
            $size = false; // a truncated upload must not take the page down
        }

        return $size !== false && $size[0] > 0 && $size[1] > 0 ? [$size[0], $size[1]] : [800, 600];
    }
}

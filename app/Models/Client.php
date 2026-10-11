<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayOrder;
use App\Support\PublicDisk;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $logo_path
 * @property bool $logo_has_name
 * @property string|null $website
 * @property string|null $industry
 * @property string|null $case_note
 * @property bool $show_on_home
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'logo_path', 'logo_has_name', 'website', 'industry', 'case_note', 'show_on_home', 'sort_order', 'is_active'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasDisplayOrder, HasFactory;

    /** Legal suffixes ignored when building initials. */
    private const SUFFIXES = ['pvt', 'pvt.', 'ltd', 'ltd.', 'limited', 'private', 'p.', 'l.', 'co', 'co.', 'inc', 'inc.', '&', 'and', 'the'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'logo_has_name' => 'boolean',
            'show_on_home' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function logoUrl(): ?string
    {
        return PublicDisk::url($this->logo_path);
    }

    /**
     * Whether the company name should be printed next to the logo.
     */
    public function showsName(): bool
    {
        return $this->logo_path === null || ! $this->logo_has_name;
    }

    /**
     * Up to two initials for the fallback monogram, e.g. "Pokhara Dairy Udhyog" => "PD".
     */
    public function initials(): string
    {
        $words = array_values(array_filter(
            preg_split('/\s+/', trim($this->name)) ?: [],
            fn (string $word): bool => ! in_array(mb_strtolower($word), self::SUFFIXES, true),
        ));

        $initials = implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2)));

        return mb_strtoupper($initials !== '' ? $initials : mb_substr($this->name, 0, 1));
    }
}

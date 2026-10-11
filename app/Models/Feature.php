<?php

namespace App\Models;

use App\Enums\FeatureGroup;
use App\Models\Concerns\HasDisplayOrder;
use Database\Factories\FeatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A software or web design capability shown on the home page.
 *
 * @property int $id
 * @property FeatureGroup $group
 * @property string $icon
 * @property string $title
 * @property string $description
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['group', 'icon', 'title', 'description', 'sort_order', 'is_active'])]
class Feature extends Model
{
    /** @use HasFactory<FeatureFactory> */
    use HasDisplayOrder, HasFactory;

    /** Icons offered in the admin panel; each must exist in components/site/icon.blade.php. */
    public const ICONS = [
        'squares' => 'Modules / ERP',
        'banknotes' => 'Billing & accounts',
        'device-phone' => 'Mobile app',
        'cloud' => 'Cloud & hosting',
        'chart' => 'Reports & analytics',
        'bolt' => 'Integrations & speed',
        'paint-brush' => 'Design',
        'search' => 'SEO & search',
        'cart' => 'E-commerce',
        'lock' => 'Security',
        'document' => 'Content',
        'wrench' => 'Support & maintenance',
        'users' => 'Users & teams',
        'cog' => 'Automation',
        'code' => 'Custom code',
        'globe' => 'Website',
        'chat' => 'Chat & support',
        'shield-check' => 'Compliance',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group' => FeatureGroup::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}

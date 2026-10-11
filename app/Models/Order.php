<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\Models\Concerns\IsSubmission;
use App\Models\Contracts\Submission;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $product_id
 * @property string $product_name
 * @property string|null $unit_price
 * @property int $quantity
 * @property string $name
 * @property string|null $company
 * @property string $email
 * @property string $phone
 * @property string $address
 * @property string|null $notes
 * @property SubmissionStatus $status
 * @property string|null $internal_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Product|null $product
 * @property-read User|null $user
 */
#[Fillable(['product_id', 'product_name', 'unit_price', 'quantity', 'name', 'company', 'email', 'phone', 'address', 'notes', 'status', 'internal_notes'])]
class Order extends Model implements Submission
{
    use IsSubmission;

    public const REFERENCE_PREFIX = 'ORD';

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'new',
    ];

    public function senderName(): string
    {
        return $this->name;
    }

    public function subjectLine(): string
    {
        return "{$this->quantity} × {$this->product_name}";
    }

    /**
     * True when the product's tracked stock is lower than the quantity asked for.
     */
    public function exceedsStock(): bool
    {
        $inStock = $this->product?->stock_quantity;

        return $inStock !== null && $this->quantity > $inStock;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
            'status' => SubmissionStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

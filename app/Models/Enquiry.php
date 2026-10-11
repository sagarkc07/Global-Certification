<?php

namespace App\Models;

use App\Enums\EnquiryService;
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
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $company
 * @property EnquiryService $service
 * @property int|null $product_id
 * @property string $message
 * @property SubmissionStatus $status
 * @property string|null $internal_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Product|null $product
 * @property-read User|null $user
 */
#[Fillable(['name', 'email', 'phone', 'company', 'service', 'product_id', 'message', 'status', 'internal_notes'])]
class Enquiry extends Model implements Submission
{
    use IsSubmission;

    public const REFERENCE_PREFIX = 'ENQ';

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
        return $this->product ? "{$this->service->getLabel()}: {$this->product->name}" : $this->service->getLabel();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service' => EnquiryService::class,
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

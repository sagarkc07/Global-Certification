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
 * @property int|null $iso_standard_id
 * @property string $company_name
 * @property string $contact_name
 * @property string $email
 * @property string $phone
 * @property string|null $address
 * @property string|null $industry
 * @property string|null $employees
 * @property string|null $message
 * @property SubmissionStatus $status
 * @property string|null $internal_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read IsoStandard|null $standard
 * @property-read User|null $user
 */
#[Fillable(['company_name', 'contact_name', 'email', 'phone', 'address', 'industry', 'employees', 'message', 'iso_standard_id', 'status', 'internal_notes'])]
class IsoRequest extends Model implements Submission
{
    use IsSubmission;

    public const REFERENCE_PREFIX = 'ISO';

    public const EMPLOYEE_RANGES = ['1-10', '11-50', '51-200', '201-500', '500+'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'new',
    ];

    public function senderName(): string
    {
        return $this->contact_name;
    }

    public function subjectLine(): string
    {
        return $this->standard ? "{$this->standard->code} – {$this->standard->name}" : __('Standard not chosen yet');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
        ];
    }

    /**
     * @return BelongsTo<IsoStandard, $this>
     */
    public function standard(): BelongsTo
    {
        return $this->belongsTo(IsoStandard::class, 'iso_standard_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

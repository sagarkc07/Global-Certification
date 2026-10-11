<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\Models\Concerns\IsSubmission;
use App\Models\Contracts\Submission;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $subject
 * @property string $message
 * @property SubmissionStatus $status
 * @property string|null $internal_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'subject', 'message', 'status', 'internal_notes'])]
class ContactMessage extends Model implements Submission
{
    use IsSubmission;

    public const REFERENCE_PREFIX = 'MSG';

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
        return $this->subject;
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
}

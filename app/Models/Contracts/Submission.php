<?php

namespace App\Models\Contracts;

use App\Enums\SubmissionStatus;

/**
 * @property SubmissionStatus $status
 * @property string $email
 * @property string|null $internal_notes
 */
interface Submission
{
    public function reference(): string;

    public function senderName(): string;

    public function subjectLine(): string;
}

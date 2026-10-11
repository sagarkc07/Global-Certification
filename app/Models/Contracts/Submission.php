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

    /**
     * What the request is about, e.g. "2 × Samsung 55″ QLED" or "ISO 9001 – Quality Management".
     */
    public function subjectLine(): string;
}

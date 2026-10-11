<?php

namespace App\Models\Concerns;

/**
 * Shared behaviour for form submissions (ISO requests, enquiries, messages, orders).
 * Models using this must define the REFERENCE_PREFIX constant.
 */
trait IsSubmission
{
    /**
     * Human-friendly reference shown to customers, e.g. "ISO-00042".
     */
    public function reference(): string
    {
        return static::REFERENCE_PREFIX.'-'.str_pad((string) $this->getKey(), 5, '0', STR_PAD_LEFT);
    }
}

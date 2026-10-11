<?php

namespace App\Models\Concerns;

trait IsSubmission
{
    public function reference(): string
    {
        return static::REFERENCE_PREFIX.'-'.str_pad((string) $this->getKey(), 5, '0', STR_PAD_LEFT);
    }
}

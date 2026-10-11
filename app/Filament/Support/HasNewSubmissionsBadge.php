<?php

namespace App\Filament\Support;

use App\Enums\SubmissionStatus;

/**
 * Shows how many submissions are still "New" next to the inbox in the sidebar.
 */
trait HasNewSubmissionsBadge
{
    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()->where('status', SubmissionStatus::New)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'New, not handled yet';
    }
}

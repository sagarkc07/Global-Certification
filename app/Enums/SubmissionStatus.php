<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubmissionStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Contacted = 'contacted';
    case Quoted = 'quoted';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Being worked on: the customer has been contacted but the request isn't finished.
     *
     * @return array<int, self>
     */
    public static function inProgress(): array
    {
        return [self::Contacted, self::Quoted, self::InProgress];
    }

    /**
     * @return array<int, self>
     */
    public static function closed(): array
    {
        return [self::Completed, self::Cancelled];
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Contacted => __('Contacted'),
            self::Quoted => __('Quote sent'),
            self::InProgress => __('In progress'),
            self::Completed => __('Completed'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted, self::Quoted => 'warning',
            self::InProgress => 'primary',
            self::Completed => 'success',
            self::Cancelled => 'gray',
        };
    }
}

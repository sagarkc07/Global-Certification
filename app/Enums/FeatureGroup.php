<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FeatureGroup: string implements HasLabel
{
    case Software = 'software';
    case Web = 'web';

    public function getLabel(): string
    {
        return match ($this) {
            self::Software => __('Software development'),
            self::Web => __('Web design & development'),
        };
    }
}

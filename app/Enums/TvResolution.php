<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TvResolution: string implements HasLabel
{
    case Hd = 'hd';
    case FullHd = 'full_hd';
    case Uhd4k = 'uhd_4k';
    case Uhd8k = 'uhd_8k';

    public function getLabel(): string
    {
        return match ($this) {
            self::Hd => 'HD Ready (720p)',
            self::FullHd => 'Full HD (1080p)',
            self::Uhd4k => '4K Ultra HD',
            self::Uhd8k => '8K',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Hd => 'HD',
            self::FullHd => 'Full HD',
            self::Uhd4k => '4K',
            self::Uhd8k => '8K',
        };
    }
}

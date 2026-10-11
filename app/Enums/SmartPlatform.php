<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SmartPlatform: string implements HasLabel
{
    case GoogleTv = 'google_tv';
    case AndroidTv = 'android_tv';
    case WebOs = 'webos';
    case Tizen = 'tizen';
    case Vidaa = 'vidaa';

    public function getLabel(): string
    {
        return match ($this) {
            self::GoogleTv => 'Google TV',
            self::AndroidTv => 'Android TV',
            self::WebOs => 'webOS',
            self::Tizen => 'Tizen',
            self::Vidaa => 'VIDAA',
        };
    }
}

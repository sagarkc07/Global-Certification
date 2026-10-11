<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PanelType: string implements HasLabel
{
    case Led = 'led';
    case Qled = 'qled';
    case MiniLed = 'mini_led';
    case Oled = 'oled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Led => 'LED',
            self::Qled => 'QLED',
            self::MiniLed => 'Mini LED',
            self::Oled => 'OLED',
        };
    }
}

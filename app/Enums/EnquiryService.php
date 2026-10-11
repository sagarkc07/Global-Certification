<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EnquiryService: string implements HasLabel
{
    case IsoCertification = 'iso_certification';
    case SoftwareDevelopment = 'software_development';
    case WebsiteDevelopment = 'website_development';
    case SmartTv = 'smart_tv';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::IsoCertification => __('ISO certification'),
            self::SoftwareDevelopment => __('Software development'),
            self::WebsiteDevelopment => __('Website development'),
            self::SmartTv => __('Smart TVs'),
            self::Other => __('Something else'),
        };
    }
}

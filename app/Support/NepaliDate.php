<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class NepaliDate
{
    private const DIGITS = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

    public static function year(CarbonInterface $date): int
    {
        $startedThisYear = $date->month > 4 || ($date->month === 4 && $date->day >= 14);

        return $date->year + ($startedThisYear ? 57 : 56);
    }

    public static function digits(int $number): string
    {
        return str_replace(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], self::DIGITS, "{$number}");
    }
}

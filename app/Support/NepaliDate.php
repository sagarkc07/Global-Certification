<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Just enough of the Bikram Sambat calendar for festival greetings.
 */
final class NepaliDate
{
    private const DIGITS = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

    /**
     * The Bikram Sambat year. It starts on 1 Baisakh, which falls on 13 or 14 April; the 14th is
     * used, so the answer can be a year early on 13 April.
     */
    public static function year(CarbonInterface $date): int
    {
        $startedThisYear = $date->month > 4 || ($date->month === 4 && $date->day >= 14);

        return $date->year + ($startedThisYear ? 57 : 56);
    }

    /**
     * Writes a number with Devanagari digits, e.g. 2083 as २०८३.
     */
    public static function digits(int $number): string
    {
        return str_replace(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], self::DIGITS, "{$number}");
    }
}

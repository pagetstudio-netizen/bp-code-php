<?php

namespace App\Support;

final class ProductEarnings
{
    public const MULTIPLIER = 2;

    public static function cycleTotal(float $storedTotal): float
    {
        return round(max(0, $storedTotal) * self::MULTIPLIER, 2);
    }

    public static function daily(float $storedTotal, int $cycleDays): float
    {
        return self::cycleTotal($storedTotal) / max(1, $cycleDays);
    }

    public static function storedTotalFromFcfa(float $displayedFcfa): float
    {
        return round(fcfa_to_usd($displayedFcfa) / self::MULTIPLIER, 2);
    }
}

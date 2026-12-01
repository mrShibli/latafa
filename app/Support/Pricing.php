<?php

namespace App\Support;

class Pricing
{
    public static function sellingFromCost(int|float|null $cost, int|float|null $marginPercent): ?int
    {
        if ($cost === null || $cost <= 0) {
            return null;
        }

        $margin = max(0, (float) ($marginPercent ?? 0));

        return (int) round(((float) $cost) * (1 + ($margin / 100)));
    }

    public static function marginFromCost(int|float|null $cost, int|float|null $selling): ?float
    {
        if ($cost === null || $cost <= 0 || $selling === null) {
            return null;
        }

        return round(((((float) $selling) - (float) $cost) / (float) $cost) * 100, 2);
    }
}

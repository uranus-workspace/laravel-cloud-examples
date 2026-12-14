<?php

namespace App\Support;

use Brick\Money\Money;

class Price
{
    public static function format(int $cents, string $currency = 'USD'): string
    {
        return (string) Money::ofMinor($cents, $currency);
    }
}

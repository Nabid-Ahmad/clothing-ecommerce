<?php

namespace App\Support;

class Money
{
    /**
     * Round a monetary amount to whole paisa. Every price in the system goes through this.
     */
    public static function round(float|int|string|null $amount): float
    {
        return round((float) $amount, 2);
    }

    /**
     * Catalogue style: "৳1,299" for whole amounts and "৳1,299.50" otherwise.
     */
    public static function catalog(float|int|string|null $amount): string
    {
        $value = self::round($amount);
        $decimals = floor($value) === $value ? 0 : 2;

        return self::symbol().number_format($value, $decimals);
    }

    /**
     * Financial documents style: always two decimals, e.g. "৳1,299.00".
     */
    public static function format(float|int|string|null $amount): string
    {
        return self::symbol().number_format(self::round($amount), 2);
    }

    private static function symbol(): string
    {
        return (string) config('ecommerce.currency.symbol', '৳');
    }
}

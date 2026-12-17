<?php

declare(strict_types=1);

namespace VirtueMartModelZasilkovna\Order;

/**
 * Default packet weight in kg for orders whose products have no weight.
 * Call normalize() first, then validate(), then format().
 */
class DefaultWeight
{
    private const DECIMALS = 4;
    private const LIMIT = 1000000;
    private const ERROR_INVALID = 'PLG_VMSHIPMENT_PACKETERY_DEFAULT_WEIGHT_INVALID';
    private const ERROR_TOO_HIGH = 'PLG_VMSHIPMENT_PACKETERY_DEFAULT_WEIGHT_TOO_HIGH';

    public static function normalize(string $value): string
    {
        return str_replace(',', '.', trim($value));
    }

    /**
     * Returns the language key of the error, or null when the value is valid.
     */
    public static function validate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            return self::ERROR_INVALID;
        }

        $weight = round((float) $value, self::DECIMALS);
        if ($weight <= 0) {
            return self::ERROR_INVALID;
        }

        if ($weight >= self::LIMIT) {
            return self::ERROR_TOO_HIGH;
        }

        return null;
    }

    public static function format(string $value): string
    {
        if ($value === '') {
            return '';
        }

        return (string) round((float) $value, self::DECIMALS);
    }

    public static function resolve(float $cartWeight, ?float $defaultWeight): float
    {
        if (round($cartWeight, self::DECIMALS) === 0.0 && $defaultWeight !== null) {
            return $defaultWeight;
        }

        return $cartWeight;
    }
}

<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function normalize(string|int $amount): string
    {
        $value = (string) $amount;

        if (preg_match('/^-/', $value) === 1) {
            throw new InvalidArgumentException('Money amounts cannot be negative.');
        }

        if (preg_match('/^\d+(?:\.\d{1,2})?$/D', $value) !== 1) {
            throw new InvalidArgumentException(
                'Money amounts must have at most 10 whole digits and 2 decimal places.'
            );
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';

        if (strlen($whole) > 10) {
            throw new InvalidArgumentException('Money amounts cannot exceed DECIMAL(12,2).');
        }

        return $whole.'.'.str_pad($fraction, 2, '0');
    }

    public static function compare(string|int $left, string|int $right): int
    {
        [$leftWhole, $leftFraction] = explode('.', self::normalize($left));
        [$rightWhole, $rightFraction] = explode('.', self::normalize($right));

        if (strlen($leftWhole) !== strlen($rightWhole)) {
            return strlen($leftWhole) <=> strlen($rightWhole);
        }

        $wholeComparison = strcmp($leftWhole, $rightWhole);

        return $wholeComparison !== 0 ? $wholeComparison : strcmp($leftFraction, $rightFraction);
    }

    public static function tryExchangeRate(?string $rate): ?float
    {
        if ($rate === null || trim($rate) === '' || ! is_numeric($rate)) {
            return null;
        }

        $value = (float) $rate;

        return $value > 0 ? $value : null;
    }

    public static function estimateTry(string|int|float $usdAmount, ?string $rate): ?string
    {
        $exchangeRate = self::tryExchangeRate($rate);

        if ($exchangeRate === null) {
            return null;
        }

        return number_format(round((float) $usdAmount * $exchangeRate, 2), 2);
    }

    /**
     * Calculate net profit, gross margin percentage ((profit / sellingPrice) * 100),
     * and margin health status ('loss', 'break_even', 'low', 'healthy').
     *
     * @return array{profit: float, margin_percent: float, status: string}
     */
    public static function calculateMargin(string|int|float $sellingPrice, string|int|float $costPrice): array
    {
        $selling = (float) $sellingPrice;
        $cost = (float) $costPrice;
        $profit = round($selling - $cost, 2);
        $marginPercent = $selling > 0 ? round(($profit / $selling) * 100, 1) : 0.0;

        if ($profit < 0) {
            $status = 'loss';
        } elseif ($profit == 0.0) {
            $status = 'break_even';
        } elseif ($marginPercent < 5.0) {
            $status = 'low';
        } else {
            $status = 'healthy';
        }

        return [
            'profit' => $profit,
            'margin_percent' => $marginPercent,
            'status' => $status,
        ];
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

// ── Core: NumericValue ───────────────────────────────────────────────
// Reads ints, finite floats and numeric strings without losing a digit.
// ─────────────────────────────────────────────────────────────────────

/**
 * Turns what the cast rules accept into a number: an int, a finite
 * float, or a numeric string (PHP's is_numeric(), so surrounding
 * whitespace and exponents are allowed) read as an int when it is one
 * and as a float otherwise. integer() keeps only whole numbers inside the
 * int range, so 1.0 and "1e3" become 1 and 1000 while 1.5, "1.5" and a
 * float past PHP_INT_MAX are not integers. Nothing else converts: no
 * booleans, no null, no INF or NAN.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\NumericValue;
 *
 * assert(NumericValue::of(' 12 ') === 12);
 * assert(NumericValue::integer('1e3') === 1000);
 * assert(NumericValue::integer(1.5) === null);
 * ```
 *
 * References: PHP manual, is_numeric() and FILTER_VALIDATE_INT; SPEC-002.
 *
 * @api
 */
final class NumericValue
{
    public static function of(mixed $value): int|float|null
    {
        if (is_string($value) && is_numeric($value)) {
            $value = filter_var(value: $value, filter: FILTER_VALIDATE_INT, options: FILTER_NULL_ON_FAILURE) ?? (float) $value;
        }

        if (is_int($value) || (is_float($value) && is_finite($value))) {
            return $value;
        }

        return null;
    }

    public static function integer(mixed $value): ?int
    {
        $number = self::of($value);

        if (is_float($number) && fmod($number, 1.0) === 0.0 && $number >= -9.2233720368547758E18 && $number < 9.2233720368547758E18) {
            return (int) $number;
        }

        return is_int($number) ? $number : null;
    }
}

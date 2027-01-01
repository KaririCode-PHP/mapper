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
 * float past PHP_INT_MAX are not integers. It reads text by its digits, so
 * "9007199254740993.0" keeps the last one, which a float drops. Nothing
 * else converts: no booleans, no null, no INF or NAN.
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
 * assert(NumericValue::integer('9007199254740993.0') === 9007199254740993);
 * assert(NumericValue::integer(1.5) === null);
 * ```
 *
 * References: PHP manual, is_numeric() and FILTER_VALIDATE_INT; SPEC-002.
 *
 * @api
 */
final class NumericValue
{
    private const string WHITESPACE = " \t\n\v\f\r";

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

        if (is_string($value) && is_float($number)) {
            return self::integerIn($value);
        }

        if (is_float($number) && fmod($number, 1.0) === 0.0 && $number >= -9.2233720368547758E18 && $number < 9.2233720368547758E18) {
            return (int) $number;
        }

        return is_int($number) ? $number : null;
    }

    /**
     * The integer that text with a point, an exponent or a leading zero names,
     * or null when it names none. It reads the digits, because a float rounds
     * past 2^53.
     */
    private static function integerIn(string $text): ?int
    {
        $scientific = explode('e', strtolower(trim($text, self::WHITESPACE)));
        $decimal = explode('.', ltrim($scientific[0], '+-'));
        $digits = ltrim(implode('', $decimal), '0');

        if ($digits === '') {
            return 0;
        }

        $significant = rtrim($digits, '0');
        $zeros = (int) ($scientific[1] ?? '0') - strlen($decimal[1] ?? '') + strlen($digits) - strlen($significant);
        $sign = str_starts_with($scientific[0], '-') ? '-' : '';

        // More than 18 zeros after a digit never fit in an int, and the exponent is
        // the caller's: without the bound it says how much memory to ask for.
        return $zeros < 0 || $zeros > 18
            ? null
            : filter_var(value: $sign . $significant . str_repeat('0', $zeros), filter: FILTER_VALIDATE_INT, options: FILTER_NULL_ON_FAILURE);
    }
}

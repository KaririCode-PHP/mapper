<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use Stringable;

// ── Core: Text ───────────────────────────────────────────────────────
// Writes strings, numbers and Stringable objects as text, digit for digit.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives the text form cast_string and concat write: a string as it is, an
 * int in decimal, a finite float in its shortest form that reads back as
 * the same float (var_export(), so 0.1 + 0.2 is "0.30000000000000004"
 * and 1.0 is "1.0", never rounded to the precision setting), and a
 * Stringable through __toString(). Booleans, null, arrays, other objects
 * and non-finite floats have no text form here: of() returns null and
 * the rule decides what that means.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none beyond a Stringable's __toString().
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\Text;
 *
 * assert(Text::of(19.9) === '19.9');
 * assert(Text::of(1.0) === '1.0');
 * assert(Text::of(true) === null);
 * ```
 *
 * References: PHP manual, var_export() and serialize_precision; SPEC-002.
 *
 * @api
 */
final class Text
{
    public static function of(mixed $value): ?string
    {
        return match (true) {
            is_string($value) => $value,
            is_int($value) => (string) $value,
            is_float($value) => is_finite($value) ? var_export($value, true) : null,
            $value instanceof Stringable => (string) $value,
            default => null,
        };
    }
}

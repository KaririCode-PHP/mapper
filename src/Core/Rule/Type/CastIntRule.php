<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Type;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\NumericValue;

// ── Rule: CastIntRule ────────────────────────────────────────────────
// Whole numbers, and numeric strings that hold one, to integers.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts a value that holds a whole number inside PHP's int range into
 * an int: an int as it is, a float with no fraction (2.0), a numeric
 * string such as "30", " 30 " or "3e1". A fraction is never cut: 1.9,
 * "1.9", floats past PHP_INT_MAX, booleans, null and everything else are
 * returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['age' => ['rules' => ['cast_int']]]
 *
 * References: ADR-005; SPEC-002 §1.
 *
 * @internal
 */
final readonly class CastIntRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        return NumericValue::integer($value) ?? $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'type.cast_int';
    }
}

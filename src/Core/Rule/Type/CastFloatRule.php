<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Type;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\NumericValue;
use KaririCode\Mapper\Core\RuleParameters;

// ── Rule: CastFloatRule ──────────────────────────────────────────────
// Numbers and numeric strings to floats, optionally rounded.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts a finite float, an int a float holds exactly (up to 2^53 in
 * magnitude), or a numeric string ("19.90", "1e3") into a float. With
 * 'precision' (an integer of 0 or more), the float is rounded half away
 * from zero to that many decimals: the one loss this rule makes, and only
 * on request. Larger ints, INF, NAN, booleans, null and everything else
 * are returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['price' => ['rules' => [['cast_float', ['precision' => 2]]]]]
 *
 * References: ADR-005; SPEC-002 §1.
 *
 * @internal
 */
final readonly class CastFloatRule implements MappingRule
{
    /** 2^53: every int up to this magnitude has an exact float. */
    private const int EXACT = 9_007_199_254_740_992;

    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $precision = $context->hasParameter('precision') ? RuleParameters::atLeast(context: $context, name: 'precision', default: null, minimum: 0) : null;
        $number = NumericValue::of($value);

        if ($number === null) {
            return $value;
        }

        if (is_int($number) && ($number > self::EXACT || $number < -self::EXACT)) {
            return $value;
        }

        return $precision === null ? (float) $number : round(num: $number, precision: $precision);
    }

    #[\Override]
    public function name(): string
    {
        return 'type.cast_float';
    }
}

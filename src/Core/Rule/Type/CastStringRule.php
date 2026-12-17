<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Type;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\Text;

// ── Rule: CastStringRule ─────────────────────────────────────────────
// Scalars, null and Stringable objects to strings.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts a value into its text: an int in decimal, a finite float in
 * the shortest form that reads back as the same float ("0.1", "1.0"), a
 * Stringable through __toString(), true into "1", false and null into
 * "" (so cast_bool reads them back). A string stays as it is; arrays,
 * other objects, INF and NAN are returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none beyond a Stringable's __toString().
 *
 * Example:
 *
 *     ['zipCode' => ['rules' => ['cast_string']]]
 *
 * References: ADR-005; SPEC-002 §1.
 *
 * @internal
 */
final readonly class CastStringRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        return match (true) {
            $value === null, $value === false => '',
            $value === true => '1',
            default => Text::of($value) ?? $value,
        };
    }

    #[\Override]
    public function name(): string
    {
        return 'type.cast_string';
    }
}

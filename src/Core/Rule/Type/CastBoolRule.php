<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Type;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;

// ── Rule: CastBoolRule ───────────────────────────────────────────────
// The words and numbers forms use for yes and no, to booleans.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts the values that name a boolean: 1 and the strings "true",
 * "yes", "1" and "on" become true; 0 and "false", "no", "0", "off" and
 * "" become false. Strings are compared without case and surrounding
 * whitespace. A boolean stays as it is; other integers (2, -1), floats,
 * other strings, null and everything else are returned unchanged rather
 * than guessed.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['newsletter' => ['rules' => ['cast_bool']]]
 *
 * References: ADR-005; SPEC-002 §1.
 *
 * @internal
 */
final readonly class CastBoolRule implements MappingRule
{
    private const array TRUE = ['true', 'yes', '1', 'on'];

    private const array FALSE = ['false', 'no', '0', 'off', ''];

    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        if (is_int($value)) {
            return match ($value) {
                1 => true,
                0 => false,
                default => $value,
            };
        }

        if (!is_string($value)) {
            return $value;
        }

        $word = strtolower(trim($value));

        return match (true) {
            in_array(needle: $word, haystack: self::TRUE, strict: true) => true,
            in_array(needle: $word, haystack: self::FALSE, strict: true) => false,
            default => $value,
        };
    }

    #[\Override]
    public function name(): string
    {
        return 'type.cast_bool';
    }
}

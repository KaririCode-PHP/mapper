<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Format;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\Words;

// ── Rule: SnakeToCamelRule ───────────────────────────────────────────
// Strings written in words or snake_case to camelCase.
// ─────────────────────────────────────────────────────────────────────

/**
 * Rewrites a string in camelCase: "user_name" is "userName", and so are
 * "user-name" and "User Name", because the string is split into words
 * at every character that is not a letter, a mark or a digit and at the
 * case changes of an identifier (Words). The first word is lower-cased,
 * the others capitalized; letters outside ASCII keep their accents. A
 * string without words, and any other value, is returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['sortBy' => ['source' => 'sort_by', 'rules' => ['snake_to_camel']]]
 *
 * References: ADR-005; SPEC-002 §5.
 *
 * @internal
 */
final readonly class SnakeToCamelRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $words = is_string($value) ? Words::of($value) : [];

        if ($words === []) {
            return $value;
        }

        return mb_strtolower(array_shift($words), 'UTF-8') . implode('', array_map(Words::capitalize(...), $words));
    }

    #[\Override]
    public function name(): string
    {
        return 'format.snake_to_camel';
    }
}

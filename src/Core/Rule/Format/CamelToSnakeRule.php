<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Format;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\Words;

// ── Rule: CamelToSnakeRule ───────────────────────────────────────────
// Strings written in camelCase or in words to snake_case.
// ─────────────────────────────────────────────────────────────────────

/**
 * Rewrites a string in snake_case: "userName" is "user_name", acronyms
 * stay one word ("HTTPServer" is "http_server", not "h_t_t_p_server"),
 * and separators other than letters, marks and digits become one
 * underscore (Words). Every word is lower-cased; letters outside ASCII
 * keep their accents. A string without words, and any other value, is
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
 *     ['sort_by' => ['source' => 'sortBy', 'rules' => ['camel_to_snake']]]
 *
 * References: ADR-005; SPEC-002 §5.
 *
 * @internal
 */
final readonly class CamelToSnakeRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $words = is_string($value) ? Words::of($value) : [];

        return $words === [] ? $value : implode('_', array_map(static fn(string $word): string => mb_strtolower($word, 'UTF-8'), $words));
    }

    #[\Override]
    public function name(): string
    {
        return 'format.camel_to_snake';
    }
}

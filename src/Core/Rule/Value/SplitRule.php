<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Value;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\RuleParameters;

// ── Rule: SplitRule ──────────────────────────────────────────────────
// A string to the list of its parts, or to one part by index.
// ─────────────────────────────────────────────────────────────────────

/**
 * Splits a string at 'separator' (a non-empty string, "," unless set)
 * and trims each part. Without 'index' the result is the list of parts;
 * with 'index' (an integer of 0 or more) it is that part, or null when
 * the string has fewer parts, so the field is left out unless a default
 * follows. Other values are returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['firstName' => ['source' => 'name', 'rules' => [['split', ['separator' => ' ', 'index' => 0]]]]]
 *
 * References: ADR-002; SPEC-002 §2.
 *
 * @internal
 */
final readonly class SplitRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $separator = RuleParameters::nonEmpty(context: $context, name: 'separator', default: ',');
        $index = $context->hasParameter('index') ? RuleParameters::atLeast(context: $context, name: 'index', default: null, minimum: 0) : null;

        if (!is_string($value)) {
            return $value;
        }

        $parts = array_map(trim(...), explode($separator, $value));

        return $index === null ? $parts : ($parts[$index] ?? null);
    }

    #[\Override]
    public function name(): string
    {
        return 'value.split';
    }
}

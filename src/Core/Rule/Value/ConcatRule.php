<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Value;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\Text;

// ── Rule: ConcatRule ─────────────────────────────────────────────────
// The value joined with other source fields into one string.
// ─────────────────────────────────────────────────────────────────────

/**
 * Joins the value and the source fields named in 'fields' (a list of
 * source paths, required) with 'separator' (one space unless set), in
 * that order. Strings, numbers (floats digit for digit) and Stringable
 * objects take part; null, missing fields and empty strings are left
 * out, so no separator doubles. When the value or a named field holds
 * anything else (an array, a boolean, another object), the value is
 * returned unchanged rather than written as "Array" or "1".
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none beyond a Stringable's __toString() and the get
 * hooks of the public properties a path walks.
 *
 * Example:
 *
 *     ['fullName' => ['source' => 'first', 'rules' => [['concat', ['fields' => ['last']]]]]]
 *
 * References: ADR-002; SPEC-002 §2.
 *
 * @internal
 */
final readonly class ConcatRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $fields = RuleParameters::names($context, 'fields');
        $separator = $context->stringParameter('separator', ' ');
        $parts = [];

        /** @var mixed $part Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ([$value, ...array_map($context->sourceValue(...), $fields)] as $part) {
            $text = $part === null ? '' : Text::of($part);

            if ($text === null) {
                return $value;
            }

            if ($text !== '') {
                $parts[] = $text;
            }
        }

        return implode($separator, $parts);
    }

    #[\Override]
    public function name(): string
    {
        return 'value.concat';
    }
}

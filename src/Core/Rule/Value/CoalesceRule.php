<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Value;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\RuleParameters;

// ── Rule: CoalesceRule ───────────────────────────────────────────────
// The value, or else the first other source field that is not null.
// ─────────────────────────────────────────────────────────────────────

/**
 * Returns the value when it is not null; otherwise reads the source
 * fields named in 'fallback_fields' (a list of source paths, required)
 * in order and returns the first that exists and is not null, or null
 * when none is. False, 0 and the empty string count as values.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none beyond the get hooks of the public properties a
 * path walks.
 *
 * Example:
 *
 *     ['displayName' => ['source' => 'nickname', 'rules' => [['coalesce', ['fallback_fields' => ['firstName', 'email']]]]]]
 *
 * References: ADR-002; SPEC-002 §2.
 *
 * @internal
 */
final readonly class CoalesceRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $fields = RuleParameters::names($context, 'fallback_fields');

        foreach ($fields as $field) {
            if ($value !== null) {
                return $value;
            }

            /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $value = $context->sourceValue($field);
        }

        return $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'value.coalesce';
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Value;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Exception\InvalidRuleException;

// ── Rule: DefaultValueRule ───────────────────────────────────────────
// A missing or null value, and on request an empty string, to a default.
// ─────────────────────────────────────────────────────────────────────

/**
 * Replaces null (a missing source field arrives as null) with the
 * 'default' parameter, which is required and may be any value; with
 * 'treat_empty' (false unless set) the empty string is replaced too.
 * Any other value is returned unchanged. A field map's own default does
 * the same before the rules run; this rule places the default inside the
 * pipeline, after rules that may produce null.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['role' => ['rules' => [['default_value', ['default' => 'member', 'treat_empty' => true]]]]]
 *
 * References: ADR-002; SPEC-002 §2.
 *
 * @internal
 */
final readonly class DefaultValueRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        if (!$context->hasParameter('default')) {
            throw InvalidRuleException::missingParameter(field: $context->targetField, parameter: 'default');
        }

        $treatEmpty = $context->boolParameter('treat_empty', false);

        return $value === null || ($treatEmpty && $value === '') ? $context->parameter('default') : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'value.default';
    }
}

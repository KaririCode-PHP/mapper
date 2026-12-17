<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Format;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\RuleParameters;

// ── Rule: PrefixRule ─────────────────────────────────────────────────
// Strings with a prefix added, or with it removed.
// ─────────────────────────────────────────────────────────────────────

/**
 * Puts 'prefix' (a non-empty string, required) in front of a string, or,
 * with 'strip' (false unless set), removes it from the front of a string
 * that starts with it; a string that does not is returned as it is. Any
 * other value is returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['sku' => ['rules' => [['prefix', ['prefix' => 'KC-']]]]]
 *
 * References: ADR-005; SPEC-002 §5.
 *
 * @internal
 */
final readonly class PrefixRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $prefix = RuleParameters::nonEmpty($context, 'prefix');
        $strip = $context->boolParameter('strip', false);

        if (!is_string($value)) {
            return $value;
        }

        if (!$strip) {
            return $prefix . $value;
        }

        return str_starts_with($value, $prefix) ? substr($value, strlen($prefix)) : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'format.prefix';
    }
}

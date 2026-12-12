<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Exception\InvalidRuleException;

// ── Core: RuleParameters ─────────────────────────────────────────────
// Reads the bounded, non-empty and list parameters several rules share.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads a parameter with the context's typed readers and refuses the
 * values a rule cannot use: an index, depth or precision below its
 * minimum, an empty separator, prefix or path, a list of field names
 * that holds something else. Each refusal is the application's mistake
 * and throws InvalidRuleException, naming the target field.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $depth = RuleParameters::atLeast(context: $context, name: 'depth', default: 1, minimum: 1);
 *     $fields = RuleParameters::names($context, 'fields');
 *
 * References: ADR-001; SPEC-002.
 *
 * @api
 */
final class RuleParameters
{
    public static function atLeast(MappingContext $context, string $name, ?int $default, int $minimum): int
    {
        $value = $context->intParameter($name, $default);

        return $value >= $minimum
            ? $value
            : throw InvalidRuleException::invalidParameter(field: $context->targetField, parameter: $name, expected: "an integer of {$minimum} or more", given: (string) $value);
    }

    /**
     * @return non-empty-string
     */
    public static function nonEmpty(MappingContext $context, string $name, ?string $default = null): string
    {
        $value = $context->stringParameter($name, $default);

        return $value !== ''
            ? $value
            : throw InvalidRuleException::invalidParameter(field: $context->targetField, parameter: $name, expected: 'a non-empty string', given: 'an empty string');
    }

    /**
     * Reads a list of source paths, such as the fields concat joins.
     *
     * @return list<non-empty-string>
     */
    public static function names(MappingContext $context, string $name): array
    {
        $names = $context->arrayParameter($name);

        if (!array_is_list($names)) {
            throw InvalidRuleException::invalidParameter(field: $context->targetField, parameter: $name, expected: 'a list of field names', given: 'a map');
        }

        foreach ($names as $path) {
            if (!is_string($path) || $path === '') {
                throw InvalidRuleException::invalidParameter(field: $context->targetField, parameter: $name, expected: 'a list of field names', given: 'a list holding ' . get_debug_type($path));
            }
        }

        /** @var list<non-empty-string> $names */
        return $names;
    }
}

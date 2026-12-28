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
 * ```php
 * use KaririCode\Mapper\Core\RuleContext;
 * use KaririCode\Mapper\Core\RuleParameters;
 * use KaririCode\Mapper\Exception\InvalidRuleException;
 * use KaririCode\Mapper\Exception\MapperCode;
 *
 * $context = new RuleContext(targetField: 'tags', parameters: ['depth' => 0]);
 *
 * try {
 *     RuleParameters::atLeast($context, 'depth', default: 1, minimum: 1);
 * } catch (InvalidRuleException $e) {
 *     $refused = $e->errorCode;
 * }
 *
 * assert(isset($refused));
 * assert($refused === MapperCode::InvalidRuleParameter);
 * ```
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
            : throw InvalidRuleException::parameterBelowMinimum(field: $context->targetField, parameter: $name, minimum: $minimum);
    }

    /**
     * @return non-empty-string
     */
    public static function nonEmpty(MappingContext $context, string $name, ?string $default = null): string
    {
        $value = $context->stringParameter($name, $default);

        return $value !== ''
            ? $value
            : throw InvalidRuleException::parameterEmpty(field: $context->targetField, parameter: $name);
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
            throw InvalidRuleException::parameterNotAList(field: $context->targetField, parameter: $name);
        }

        foreach ($names as $path) {
            if (!is_string($path) || $path === '') {
                throw InvalidRuleException::parameterListHoldsANonName(field: $context->targetField, parameter: $name, givenType: get_debug_type($path));
            }
        }

        /** @var list<non-empty-string> $names the analysers do not carry a check of each item in a loop to the type of the list (E-077) */
        return $names;
    }
}

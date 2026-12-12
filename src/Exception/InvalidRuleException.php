<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidRuleException ──────────────────────────────────
// A rule is defined, registered or configured wrongly (codes 3701–3705).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a mistake in how rules are written down: an alias registered
 * twice or never registered, a rule definition that is neither an alias,
 * a MappingRule nor [rule, parameters], a parameter a rule needs and did
 * not get or got with the wrong type. Rules never fail because of the
 * data, so every exception here is the application's mistake.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw InvalidRuleException::unknownAlias('cast_itn');
 *
 * References: ADR-004; SPEC-001 §11.
 *
 * @api
 */
final class InvalidRuleException extends ConfigurationBase implements MapperException
{
    public static function duplicateAlias(string $alias): self
    {
        return new self(MapperCode::DuplicateRuleAlias, 'A rule is already registered under the alias ' . self::quote($alias) . '.');
    }

    public static function unknownAlias(string $alias): self
    {
        return new self(MapperCode::UnknownRuleAlias, 'No rule is registered under the alias ' . self::quote($alias) . '.');
    }

    public static function invalidDefinition(string $field, string $reason): self
    {
        return new self(MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ": {$reason}.");
    }

    public static function emptyAlias(): self
    {
        return new self(MapperCode::InvalidRuleDefinition, 'A rule alias must not be empty.');
    }

    public static function missingParameter(string $field, string $parameter): self
    {
        return new self(MapperCode::MissingRuleParameter, 'A rule on field ' . self::quote($field) . ' needs the parameter ' . self::quote($parameter) . '.');
    }

    public static function invalidParameter(string $field, string $parameter, string $expected, string $given = ''): self
    {
        $given = $given === '' ? '' : ", {$given} given";

        return new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be {$expected}{$given}.");
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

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
 * ```php
 * use KaririCode\Mapper\Core\InMemoryRuleRegistry;
 * use KaririCode\Mapper\Exception\InvalidRuleException;
 *
 * try {
 *     InMemoryRuleRegistry::withDefaults()->resolve('cast_itn');
 * } catch (InvalidRuleException $e) {
 *     $alias = $e->alias;
 * }
 *
 * assert(isset($alias));
 * assert($alias === 'cast_itn');
 * ```
 *
 * References: ADR-004; SPEC-001 §11.
 *
 * @api
 */
final class InvalidRuleException extends ConfigurationBase implements MapperException
{
    /** The alias of a rule that is registered twice or not at all. */
    public private(set) ?string $alias = null;

    /** The target field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The rule parameter that is missing or wrong. */
    public private(set) ?string $parameter = null;

    /** The smallest value the parameter takes. */
    public private(set) ?int $minimum = null;

    /** The debug type of the value the parameter was given. */
    public private(set) ?string $givenType = null;

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-008).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function duplicateAlias(string $alias): self
    {
        $duplicate = new self(MapperCode::DuplicateRuleAlias, 'A rule is already registered under the alias ' . self::quote($alias) . '.');
        $duplicate->alias = $alias;

        return $duplicate;
    }

    public static function unknownAlias(string $alias): self
    {
        $unknown = new self(MapperCode::UnknownRuleAlias, 'No rule is registered under the alias ' . self::quote($alias) . '.');
        $unknown->alias = $alias;

        return $unknown;
    }

    public static function emptyAlias(): self
    {
        return new self(MapperCode::InvalidRuleDefinition, 'A rule alias must not be empty.');
    }

    public static function rulesNotAList(string $field): self
    {
        $invalid = new self(MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the rules of a field are a list.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleMalformed(string $field): self
    {
        $invalid = new self(MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': a rule is an alias, a MappingRule, or [alias or rule, parameters].');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleNameMissing(string $field): self
    {
        $invalid = new self(MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the first item names the rule, by alias or as a MappingRule.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleParametersNotAMap(string $field): self
    {
        $invalid = new self(MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the parameters of a rule are a map of names to values.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function missingParameter(string $field, string $parameter): self
    {
        $missing = new self(MapperCode::MissingRuleParameter, 'A rule on field ' . self::quote($field) . ' needs the parameter ' . self::quote($parameter) . '.');
        $missing->field = $field;
        $missing->parameter = $parameter;

        return $missing;
    }

    public static function parameterNotAnInteger(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAString(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a string, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotABoolean(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a boolean, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAnArray(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an array, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterListHoldsANonName(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a list of field names, a list holding {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterEmpty(string $field, string $parameter): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . ' must be a non-empty string, an empty string given.');
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    public static function parameterNotAList(string $field, string $parameter): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . ' must be a list of field names, a map given.');
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    public static function enumClassInvalid(string $field): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . '"enum_class"' . ' of a rule on field ' . self::quote($field) . ' must be the name of an enum.');
        $invalid->field = $field;
        $invalid->parameter = 'enum_class';

        return $invalid;
    }

    public static function dateOutputInvalid(string $field): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . '"output"' . ' of a rule on field ' . self::quote($field) . ' must be "auto", "string" or "object".');
        $invalid->field = $field;
        $invalid->parameter = 'output';

        return $invalid;
    }

    public static function timezoneInvalid(string $field): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . '"timezone"' . ' of a rule on field ' . self::quote($field) . ' must be a time zone identifier.');
        $invalid->field = $field;
        $invalid->parameter = 'timezone';

        return $invalid;
    }

    public static function parameterBelowMinimum(string $field, string $parameter, int $minimum): self
    {
        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer of {$minimum} or more.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->minimum = $minimum;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as rulesNotAList() (Specification 4.8.1 §8.4; ADR-008).
     */
    public static function invalidDefinition(string $field, string $reason): self
    {
        $invalid = new self(MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ": {$reason}.");
        $invalid->field = $field;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as parameterNotAnInteger(), which does not repeat the rejected value (E-047) (Specification 4.8.1 §8.4; ADR-008).
     */
    public static function invalidParameter(string $field, string $parameter, string $expected, string $given = ''): self
    {
        $given = $given === '' ? '' : ", {$given} given";

        $invalid = new self(MapperCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be {$expected}{$given}.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }
}

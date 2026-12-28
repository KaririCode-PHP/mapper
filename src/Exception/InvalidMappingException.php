<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

// ── Exception: InvalidMappingException ───────────────────────────────
// A field map given to the engine is malformed (code 3706).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a field map the engine cannot read: a map keyed by position
 * instead of by target field, or a definition that is neither a source
 * path nor an array of source, rules and default. The engine checks
 * every definition before it reads the data, so the mistake surfaces on
 * the first call, whatever the data.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\MapperEngine;
 * use KaririCode\Mapper\Exception\InvalidMappingException;
 *
 * try {
 *     new MapperEngine()->map([], ['fullName' => ['from' => 'name']]);   // the key is "source"
 * } catch (InvalidMappingException $e) {
 *     $target = $e->target;
 * }
 *
 * assert(isset($target));
 * assert($target === 'fullName');
 * ```
 *
 * References: ADR-001; ADR-004; SPEC-001 §3.
 *
 * @api
 */
final class InvalidMappingException extends ConfigurationBase implements MapperException
{
    /** The target field whose map is wrong. */
    public private(set) string $target = '';

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-008).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function fieldMapNotKeyedByName(string $target): self
    {
        $invalid = new self(MapperCode::InvalidFieldMap, 'Invalid field map for target ' . self::quote($target) . ': a field map is keyed by target field name.');
        $invalid->target = $target;

        return $invalid;
    }

    public static function sourcePathEmpty(string $target): self
    {
        $invalid = new self(MapperCode::InvalidFieldMap, 'Invalid field map for target ' . self::quote($target) . ': the source is a non-empty path.');
        $invalid->target = $target;

        return $invalid;
    }

    public static function definitionMalformed(string $target): self
    {
        $invalid = new self(MapperCode::InvalidFieldMap, 'Invalid field map for target ' . self::quote($target) . ': a definition is a source path or an array of source, rules and default.');
        $invalid->target = $target;

        return $invalid;
    }

    public static function definitionKeyUnknown(string $target): self
    {
        $invalid = new self(MapperCode::InvalidFieldMap, 'Invalid field map for target ' . self::quote($target) . ': a definition takes only the keys source, rules and default.');
        $invalid->target = $target;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as sourcePathEmpty() (Specification 4.8.1 §8.4; ADR-008).
     */
    public static function invalidFieldMap(string $target, string $reason): self
    {
        $invalid = new self(MapperCode::InvalidFieldMap, 'Invalid field map for target ' . self::quote($target) . ": {$reason}.");
        $invalid->target = $target;

        return $invalid;
    }
}

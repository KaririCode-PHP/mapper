<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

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
 *     throw InvalidMappingException::invalidFieldMap('fullName', 'unknown key "target"');
 *
 * References: ADR-001; ADR-004; SPEC-001 §3.
 *
 * @api
 */
final class InvalidMappingException extends ConfigurationBase implements MapperException
{
    public static function invalidFieldMap(string $target, string $reason): self
    {
        return new self(MapperCode::InvalidFieldMap, 'Invalid field map for target ' . self::quote($target) . ": {$reason}.");
    }
}

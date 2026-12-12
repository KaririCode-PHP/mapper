<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ValidationException as ValidationBase;

// ── Exception: UnsupportedInputException ─────────────────────────────
// A processor received input of the wrong kind (code 3740).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports input a processor cannot map: MappingProcessor's field maps
 * name fields, so its input must be an array of them, and
 * ObjectMappingProcessor maps the properties of an object. The message
 * names the type received, never the value.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw UnsupportedInputException::notAnArray(get_debug_type($input));
 *
 * References: ADR-004; kariricode/contract Processor.
 *
 * @api
 */
final class UnsupportedInputException extends ValidationBase implements MapperException
{
    public static function notAnArray(string $type): self
    {
        return new self(MapperCode::UnsupportedInput, "MappingProcessor expects an array of fields, {$type} given.");
    }

    public static function notAnObject(string $type): self
    {
        return new self(MapperCode::UnsupportedInput, "ObjectMappingProcessor expects an object, {$type} given.");
    }
}

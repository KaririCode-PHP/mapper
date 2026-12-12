<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ValidationException as ValidationBase;
use Throwable;

// ── Exception: PropertyMismatchException ─────────────────────────────
// A mapped value does not fit its target property (code 3730).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a value the rules left in a type the target property cannot
 * hold, such as the string "30" for an int property without cast_int, or
 * a copy the change applier refused to write: the data breaks the
 * target's types, so corrected data or a rule that converts it succeeds.
 * The message names the property and the value's type, never the value.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw PropertyMismatchException::doesNotFit(property: Customer::class . '::$age', type: 'string');
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class PropertyMismatchException extends ValidationBase implements MapperException
{
    /**
     * @param string $property the property as Class::$name
     */
    public static function doesNotFit(string $property, string $type): self
    {
        return new self(MapperCode::PropertyMismatch, 'The mapped value of ' . self::quote($property) . " does not fit it ({$type} given).");
    }

    public static function rejected(string $class, Throwable $previous): self
    {
        return new self(errorCode: MapperCode::PropertyMismatch, message: 'A copy of ' . self::quote($class) . ' refused the mapped values; the previous exception names the property.', previous: $previous);
    }
}

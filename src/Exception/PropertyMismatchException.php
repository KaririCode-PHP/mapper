<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ErrorCode;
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
    /** The property, as Class::$name, the mapped value does not fit. */
    public private(set) ?string $property = null;

    /** The debug type of the mapped value. */
    public private(set) ?string $givenType = null;

    /** The class whose copy refused the mapped values. */
    public private(set) ?string $class = null;

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-008).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    /**
     * @param string $property the property as Class::$name
     */
    public static function doesNotFit(string $property, string $type): self
    {
        $mismatch = new self(MapperCode::PropertyMismatch, 'The mapped value of ' . self::quote($property) . " does not fit it ({$type} given).");
        $mismatch->property = $property;
        $mismatch->givenType = $type;

        return $mismatch;
    }

    public static function rejected(string $class, Throwable $previous): self
    {
        $rejected = new self(errorCode: MapperCode::PropertyMismatch, message: 'A copy of ' . self::quote($class) . ' refused the mapped values; the previous exception names the property.', previous: $previous);
        $rejected->class = $class;

        return $rejected;
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

// ── Exception: ConfigurationException ────────────────────────────────
// A container binding has the wrong type (code 3720).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a container that resolves one of the provider's services to
 * something that is not an instance of it, such as a PropertyInspector
 * binding that returns an array.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw ConfigurationException::invalidBinding(PropertyInspector::class, 'array');
 *
 * References: ADR-004; ADR-006.
 *
 * @api
 */
final class ConfigurationException extends ConfigurationBase implements MapperException
{
    /** The container entry that resolved to the wrong type. */
    public private(set) string $serviceId = '';

    /** The debug type the container returned for it. */
    public private(set) string $resolvedType = '';

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-008).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function invalidBinding(string $id, string $type): self
    {
        $invalid = new self(MapperCode::InvalidBinding, 'The container resolves ' . self::quote($id) . " to {$type}, which is not an instance of it.");
        $invalid->serviceId = $id;
        $invalid->resolvedType = $type;

        return $invalid;
    }
}

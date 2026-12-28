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
 * ```php
 * use KaririCode\Contract\DI\BindableContainer;
 * use KaririCode\Contract\Inspection\PropertyInspector;
 * use KaririCode\Mapper\Core\AttributeMapper;
 * use KaririCode\Mapper\Exception\ConfigurationException;
 * use KaririCode\Mapper\Provider\MapperServiceProvider;
 *
 * $container = new class implements BindableContainer {
 *     private array $factories = [];
 *
 *     public function get(string $id): mixed
 *     {
 *         return isset($this->factories[$id]) ? $this->factories[$id]() : [];   // wrong on purpose
 *     }
 *
 *     public function has(string $id): bool
 *     {
 *         return true;
 *     }
 *
 *     public function bind(string $abstract, callable|string|null $concrete, bool $singleton = false): void
 *     {
 *         $this->factories[$abstract] = $concrete;
 *     }
 *
 *     public function instance(string $abstract, mixed $value): void {}
 * };
 * new MapperServiceProvider()->register($container);
 *
 * try {
 *     $container->get(AttributeMapper::class);
 * } catch (ConfigurationException $e) {
 *     $service = $e->serviceId;
 * }
 *
 * assert(isset($service));
 * assert($service === PropertyInspector::class);
 * ```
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

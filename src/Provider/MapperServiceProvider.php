<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Provider;

use Closure;
use KaririCode\Contract\DI\BindableContainer;
use KaririCode\Contract\DI\ServiceProvider;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Mapper\Configuration\MapperConfiguration;
use KaririCode\Mapper\Contract\RuleRegistry;
use KaririCode\Mapper\Core\AttributeMapper;
use KaririCode\Mapper\Core\InMemoryRuleRegistry;
use KaririCode\Mapper\Core\MapperEngine;
use KaririCode\Mapper\Exception\ConfigurationException;

// ── Provider: MapperServiceProvider ──────────────────────────────────
// Registers the mapper in a kariricode/contract container.
// ─────────────────────────────────────────────────────────────────────

/**
 * Binds, as singletons, the rule registry with the built-in rules, the
 * engine and the AttributeMapper. The AttributeMapper takes the
 * PropertyInspector and the PropertyChangeApplier the container holds,
 * so bind them (kariricode/property-inspector's implementations) before
 * resolving it.
 *
 * Preconditions: services are resolved after register(); a binding that
 * resolves to the wrong type throws ConfigurationException.
 *
 * Thread-safety: immutable; the container owns the instances.
 *
 * Side effects: register() adds bindings to the container.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\DI\BindableContainer;
 * use KaririCode\Mapper\Core\AttributeMapper;
 * use KaririCode\Mapper\Core\MapperEngine;
 * use KaririCode\Mapper\Provider\MapperServiceProvider;
 *
 * $container = new class implements BindableContainer {
 *     private array $entries = [];
 *
 *     public function get(string $id): mixed
 *     {
 *         $entry = $this->entries[$id];
 *
 *         return $entry instanceof Closure ? $entry() : $entry;
 *     }
 *
 *     public function has(string $id): bool
 *     {
 *         return isset($this->entries[$id]);
 *     }
 *
 *     public function bind(string $abstract, callable|string|null $concrete, bool $singleton = false): void
 *     {
 *         $this->entries[$abstract] = $concrete;   // builds anew each time, unlike a real container
 *     }
 *
 *     public function instance(string $abstract, mixed $value): void
 *     {
 *         $this->entries[$abstract] = $value;
 *     }
 * };
 *
 * new MapperServiceProvider()->register($container);
 *
 * assert($container->has(AttributeMapper::class));
 * assert($container->get(MapperEngine::class)->registry->has('cast_int'));
 * ```
 *
 * References: kariricode/contract DI\ServiceProvider; ADR-006.
 *
 * @api
 */
final readonly class MapperServiceProvider implements ServiceProvider
{
    public function __construct(
        private MapperConfiguration $configuration = new MapperConfiguration(),
        private ?Closure $observer = null,
    ) {}

    #[\Override]
    public function register(BindableContainer $container): void
    {
        $container->bind(abstract: RuleRegistry::class, concrete: static fn(): RuleRegistry => InMemoryRuleRegistry::withDefaults(), singleton: true);
        $container->bind(abstract: MapperEngine::class, concrete: fn(): MapperEngine => new MapperEngine(
            registry: self::service($container, RuleRegistry::class),
            configuration: $this->configuration,
            observer: $this->observer,
        ), singleton: true);
        $container->bind(abstract: AttributeMapper::class, concrete: static fn(): AttributeMapper => new AttributeMapper(
            engine: self::service($container, MapperEngine::class),
            inspector: self::service($container, PropertyInspector::class),
            applier: self::service($container, PropertyChangeApplier::class),
        ), singleton: true);
    }

    #[\Override]
    public function boot(): void {}

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(BindableContainer $container, string $id): object
    {
        /** @var mixed $service Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $service = $container->get($id);

        return $service instanceof $id ? $service : throw ConfigurationException::invalidBinding(id: $id, type: get_debug_type($service));
    }
}

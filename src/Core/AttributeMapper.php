<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Mapper\Attribute\Map;
use KaririCode\Mapper\Exception\PropertyMismatchException;
use KaririCode\Mapper\Core\Result\MappedObject;
use ReflectionProperty;

// ── Core: AttributeMapper ────────────────────────────────────────────
// Maps a source object into a copy of a target by #[Map] and convention.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads the source's #[Map] declarations and their values through a
 * kariricode/contract PropertyInspector, adds the source's public
 * properties, lets MappingPlan decide the field maps from both classes'
 * declarations and same-name convention, maps the fields with the engine
 * and writes the mapped values into a copy of the target through a
 * PropertyChangeApplier, so readonly targets work and the target passed
 * in stays as it was (kariricode/property-inspector 3 implements both
 * ports). Private state is read only where a source declaration opts it
 * in, and written only where a target declaration does.
 *
 * Preconditions: the target is an instance, never a class name: the
 * caller builds it, so its constructor runs and its unmapped properties
 * hold what the caller gave them. The source's declared properties are
 * initialized (the inspector refuses others). Something maps between the
 * two classes, or InvalidAttributeException is thrown. A mapped value
 * must fit its property without coercion (PropertyType), or
 * PropertyMismatchException names the property and the value's type.
 *
 * Thread-safety: immutable; one MapDeclarations per object and call.
 *
 * Side effects: none beyond the inspector's reads, the get hooks of the
 * source's public properties, the applier's copy and the engine's
 * observer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Inspection\PropertyAttributeHandler;
 * use KaririCode\Contract\Inspection\PropertyChangeApplier;
 * use KaririCode\Contract\Inspection\PropertyInspector;
 * use KaririCode\Mapper\Attribute\Map;
 * use KaririCode\Mapper\Core\AttributeMapper;
 * use KaririCode\Mapper\Core\MapperEngine;
 *
 * $inspector = new class implements PropertyInspector {
 *     public function inspect(object $object, string $attributeClass, PropertyAttributeHandler $handler): void
 *     {
 *         foreach (new ReflectionObject($object)->getProperties() as $property) {
 *             foreach ($property->getAttributes($attributeClass) as $attribute) {
 *                 $value = $property->getValue($object);
 *                 $handler->handleAttribute($property->getName(), $attribute->newInstance(), $value);
 *             }
 *         }
 *     }
 * };
 *
 * $applier = new class implements PropertyChangeApplier {
 *     public function applyChanges(object $object, array $changes): object
 *     {
 *         $copy = clone $object;
 *         foreach ($changes as $property => $value) {
 *             $copy->$property = $value;
 *         }
 *
 *         return $copy;
 *     }
 * };
 *
 * $signUp = new class {
 *     #[Map(target: 'fullName')]
 *     public string $name = 'Ana Souza';
 * };
 * $customer = new class {
 *     public string $fullName = '';
 * };
 *
 * $mapper = new AttributeMapper(new MapperEngine(), $inspector, $applier);
 * $mapped = $mapper->map(source: $signUp, target: $customer);
 *
 * assert($mapped->object->fullName === 'Ana Souza' && $customer->fullName === '');
 * ```
 *
 * References: kariricode/property-inspector ADR-006 and ADR-008; ADR-003.
 *
 * @api
 */
final readonly class AttributeMapper
{
    public function __construct(
        private MapperEngine $engine,
        private PropertyInspector $inspector,
        private PropertyChangeApplier $applier,
    ) {}

    public function map(object $source, object $target): MappedObject
    {
        $from = new MapDeclarations($source::class);
        $this->inspector->inspect(object: $source, attributeClass: Map::class, handler: $from);
        [$data, $fieldMaps] = MappingPlan::build(source: $source, from: $from, target: $target, to: MapDeclarations::of($target));
        $result = $this->engine->map($data, $fieldMaps);

        return new MappedObject(object: $this->write(target: $target, mapped: $result->mapped), result: $result);
    }

    /**
     * @param array<string, mixed> $mapped
     */
    private function write(object $target, array $mapped): object
    {
        if ($mapped === []) {
            return $target;
        }

        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($mapped as $property => $value) {
            if (!PropertyType::fits(new ReflectionProperty($target, $property), $value)) {
                throw PropertyMismatchException::doesNotFit(property: $target::class . '::$' . $property, type: get_debug_type($value));
            }
        }

        try {
            return $this->applier->applyChanges($target, $mapped);
        } catch (Runtime $rejected) {
            throw PropertyMismatchException::rejected(class: $target::class, previous: $rejected);
        }
    }
}

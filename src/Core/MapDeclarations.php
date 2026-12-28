<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use KaririCode\Contract\Inspection\PropertyAttributeHandler;
use KaririCode\Mapper\Attribute\Map;
use KaririCode\Mapper\Exception\InvalidAttributeException;
use ReflectionAttribute;
use ReflectionClass;

// ── Core: MapDeclarations ────────────────────────────────────────────
// Collects the #[Map] declarations of one class, side by side.
// ─────────────────────────────────────────────────────────────────────

/**
 * Receives, from a kariricode/contract PropertyInspector, every #[Map]
 * of a source object with the value of its property; of() reads the
 * declarations of a target's class without values, because a target is
 * usually an empty instance whose typed properties are not initialized,
 * which the inspector refuses for annotated properties. It checks each
 * declaration's arguments, naming the property, and answers which
 * declarations apply on one side (outgoing where the class is the
 * source, incoming where it is the target) and which properties a
 * declaration on that side ignores.
 *
 * Preconditions: one instance per mapped object; attributes of other
 * classes are ignored.
 *
 * Thread-safety: mutable while it is filled; not shared.
 *
 * Side effects: handleAttribute() records what it receives and throws
 * InvalidAttributeException for a declaration that sets both source and
 * target, or an empty one of them.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Attribute\Map;
 * use KaririCode\Mapper\Core\MapDeclarations;
 *
 * $signUp = new class {
 *     #[Map(target: 'fullName')]
 *     public string $name;
 * };
 *
 * $declarations = MapDeclarations::of($signUp);
 *
 * assert($declarations->declarations(incoming: false)['name'][0]->target === 'fullName');
 * assert($declarations->declarations(incoming: true) === []);
 * ```
 *
 * References: kariricode/contract ADR-007 (Inspection); ADR-003.
 *
 * @api
 */
final class MapDeclarations implements PropertyAttributeHandler
{
    /** @var array<string, list<Map>> */
    private array $maps = [];

    /** @var array<string, mixed> */
    private array $values = [];

    /**
     * @param class-string $class the class whose properties are declared, for messages
     */
    public function __construct(
        private readonly string $class,
    ) {}

    /**
     * Reads the #[Map] declarations of the object's class by reflection,
     * the properties a PropertyInspector would visit, without values.
     */
    public static function of(object $object): self
    {
        $declarations = new self($object::class);

        foreach ((new ReflectionClass($object))->getProperties() as $property) {
            if ($property->isStatic()) {
                continue;
            }

            foreach ($property->getAttributes(Map::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                $declarations->handleAttribute(propertyName: $property->getName(), attribute: $attribute->newInstance(), value: null);
            }
        }

        return $declarations;
    }

    #[\Override]
    public function handleAttribute(string $propertyName, object $attribute, mixed $value): void
    {
        if (!$attribute instanceof Map) {
            return;
        }

        if ($attribute->source !== null && $attribute->target !== null) {
            throw InvalidAttributeException::mapSetsSourceAndTarget($this->class . '::$' . $propertyName);
        }

        if ($attribute->source === '') {
            throw InvalidAttributeException::mapSourceEmpty($this->class . '::$' . $propertyName);
        }

        if ($attribute->target === '') {
            throw InvalidAttributeException::mapTargetEmpty($this->class . '::$' . $propertyName);
        }

        $this->maps[$propertyName][] = $attribute;
        $this->values += [$propertyName => $value];
    }

    /**
     * @return array<string, non-empty-list<Map>> the declarations that apply on one side, by property, ignored properties left out
     */
    public function declarations(bool $incoming): array
    {
        $declarations = [];

        foreach ($this->maps as $property => $maps) {
            $side = array_values(array_filter($maps, static fn(Map $map): bool => $incoming ? $map->incoming() : $map->outgoing()));

            if ($side !== [] && !array_any($side, static fn(Map $map): bool => $map->ignore)) {
                $declarations[$property] = $side;
            }
        }

        return $declarations;
    }

    /**
     * @return array<string, true> the properties a declaration on that side ignores
     */
    public function ignored(bool $incoming): array
    {
        $ignored = [];

        foreach ($this->maps as $property => $maps) {
            if (array_any($maps, static fn(Map $map): bool => $map->ignore && ($incoming ? $map->incoming() : $map->outgoing()))) {
                $ignored[$property] = true;
            }
        }

        return $ignored;
    }

    /**
     * @return array<string, mixed> the value of each declared property, as the inspector read it
     */
    public function values(): array
    {
        return $this->values;
    }
}

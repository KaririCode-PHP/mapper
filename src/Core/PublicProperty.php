<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use PropertyHookType;
use ReflectionObject;
use ReflectionProperty;

// ── Core: PublicProperty ─────────────────────────────────────────────
// Which properties client code could read or assign, and their values.
// ─────────────────────────────────────────────────────────────────────

/**
 * Answers, for convention mapping and for paths that walk objects, the
 * questions client code answers by trying: can this property be read
 * from outside the class, can it be assigned from outside. A property is
 * readable when it is public, not static, and initialized (or virtual
 * with a get hook); it is settable when its set visibility is public too
 * and it is neither readonly nor a virtual property without a set hook.
 * Values are read the way `$object->name` reads them, so get hooks run.
 * Private and protected state is never touched here: it is reached only
 * through a #[Map] declaration and the Inspection ports.
 *
 * Preconditions: none; dynamic properties (stdClass, decoded JSON) are
 * public and readable.
 *
 * Thread-safety: stateless.
 *
 * Side effects: reading runs the property's get hook, if it has one.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\PublicProperty;
 *
 * $customer = new class {
 *     public string $name = 'Ana';
 *     private string $document = '000';
 * };
 *
 * assert(PublicProperty::values($customer) === ['name' => 'Ana']);
 * assert(PublicProperty::read($customer, 'document') === [false, null]);
 * ```
 *
 * References: PHP RFC "Property hooks"; PHP RFC "Asymmetric Visibility v2"; ADR-003.
 *
 * @api
 */
final class PublicProperty
{
    /**
     * @param array<string, mixed> $except properties not to read, by name
     *
     * @return array<string, mixed> the readable properties of the object, by name
     */
    public static function values(object $object, array $except = []): array
    {
        $values = [];

        foreach ((new ReflectionObject($object))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (!array_key_exists($property->getName(), $except) && self::readable(property: $property, object: $object)) {
                $values += [$property->getName() => $property->getValue($object)];
            }
        }

        return $values;
    }

    /**
     * @return array{bool, mixed} whether the object has a readable property of that name, and its value
     */
    public static function read(object $object, string $name): array
    {
        $reflection = new ReflectionObject($object);

        if (!$reflection->hasProperty($name)) {
            return [false, null];
        }

        $property = $reflection->getProperty($name);

        return self::readable(property: $property, object: $object) ? [true, $property->getValue($object)] : [false, null];
    }

    private static function readable(ReflectionProperty $property, object $object): bool
    {
        if (!$property->isPublic() || $property->isStatic()) {
            return false;
        }

        return $property->isVirtual() ? $property->hasHook(PropertyHookType::Get) : $property->isInitialized($object);
    }

    public static function settable(ReflectionProperty $property): bool
    {
        if (!$property->isPublic() || $property->isStatic() || $property->isReadOnly() || $property->isPrivateSet() || $property->isProtectedSet()) {
            return false;
        }

        return !$property->isVirtual() || $property->hasHook(PropertyHookType::Set);
    }
}

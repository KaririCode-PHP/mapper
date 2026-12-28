<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;

// ── Core: PropertyType ───────────────────────────────────────────────
// Decides whether a mapped value fits a property without coercion.
// ─────────────────────────────────────────────────────────────────────

/**
 * Checks a value against the type a property accepts on assignment (its
 * set hook's parameter, or its declared type) the way strict_types would:
 * an int fits int and float, a string fits string and nothing else, a
 * class type takes its instances. Values are checked, never converted:
 * converting is the rules' job. Reflection writes in coercive mode, so
 * without this check "false" would set a bool property to true and "1e3"
 * an int property to 1000.
 *
 * Preconditions: the property exists and is not static.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\PropertyType;
 *
 * $customer = new class {
 *     public int $age = 0;
 * };
 * $age = new ReflectionProperty($customer, 'age');
 *
 * assert(PropertyType::fits($age, 41));
 * assert(!PropertyType::fits($age, '41'));
 * ```
 *
 * References: PHP RFC "Scalar Type Hints v5" (strict mode); PHP RFC "Property hooks"; ADR-003.
 *
 * @api
 */
final class PropertyType
{
    public static function fits(ReflectionProperty $property, mixed $value): bool
    {
        $type = $property->getSettableType();

        if ($type === null) {
            return true;
        }

        return $value === null ? $type->allowsNull() : self::type(type: $type, value: $value, class: $property->getDeclaringClass()->getName());
    }

    /**
     * @param class-string $class the class that declares the property
     */
    private static function type(ReflectionType $type, mixed $value, string $class): bool
    {
        if ($type instanceof ReflectionNamedType) {
            return self::named(type: $type, value: $value, class: $class);
        }

        $fits = static fn(ReflectionType $member): bool => self::type(type: $member, value: $value, class: $class);

        if ($type instanceof ReflectionIntersectionType) {
            return array_all($type->getTypes(), $fits);
        }

        return $type instanceof ReflectionUnionType && array_any($type->getTypes(), $fits);
    }

    /**
     * @param class-string $class
     */
    private static function named(ReflectionNamedType $type, mixed $value, string $class): bool
    {
        // getSettableType() names a nullable type with its '?' ("?int"), getType() without.
        $name = ltrim($type->getName(), '?');

        if ($type->isBuiltin()) {
            return self::builtin(name: $name, value: $value);
        }

        $name = match ($name) {
            'self' => $class,
            'parent' => (string) get_parent_class($class),
            default => $name,
        };

        return $value instanceof $name;
    }

    private static function builtin(string $name, mixed $value): bool
    {
        return match ($name) {
            'mixed' => true,
            'int' => is_int($value),
            'float' => is_float($value) || is_int($value),
            'string' => is_string($value),
            'bool' => is_bool($value),
            'true' => $value === true,
            'false' => $value === false,
            'array' => is_array($value),
            'iterable' => is_iterable($value),
            'object' => is_object($value),
            default => false,
        };
    }
}

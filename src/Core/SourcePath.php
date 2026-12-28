<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

// ── Core: SourcePath ─────────────────────────────────────────────────
// Finds the value a dotted path names in arrays and public object state.
// ─────────────────────────────────────────────────────────────────────

/**
 * Resolves a source path the way the engine, the context and the rules
 * that walk values (nested_map, map_each) all do: "email" is a key or a
 * property, "address.city" walks into nested arrays and into the public
 * properties of objects. A key that contains dots itself is matched
 * first, so flat form data with dotted names works too. find() tells a
 * missing field from a field set to null; a private or uninitialized
 * property counts as missing.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none beyond the get hooks of the public properties it
 * walks.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\SourcePath;
 *
 * $order = ['customer' => ['address' => ['city' => 'Crato']], 'coupon' => null];
 *
 * assert(SourcePath::find($order, 'customer.address.city') === [true, 'Crato']);
 * assert(SourcePath::find($order, 'coupon') === [true, null]);
 * assert(SourcePath::find($order, 'discount') === [false, null]);
 * ```
 *
 * References: SPEC-001 §4.
 *
 * @api
 */
final class SourcePath
{
    /**
     * @return array{bool, mixed} whether the path exists, and its value
     */
    public static function find(mixed $root, string $path): array
    {
        $whole = self::step(value: $root, key: $path);

        return $whole[0] || !str_contains($path, '.') ? $whole : self::walk(value: $root, segments: explode('.', $path));
    }

    /**
     * @param non-empty-list<string> $segments
     *
     * @return array{bool, mixed}
     */
    private static function walk(mixed $value, array $segments): array
    {
        $found = self::step(value: $value, key: $segments[0]);
        $rest = array_slice($segments, 1);

        return !$found[0] || $rest === [] ? $found : self::walk(value: $found[1], segments: $rest);
    }

    /**
     * @return array{bool, mixed}
     */
    private static function step(mixed $value, string $key): array
    {
        if (is_array($value)) {
            return array_key_exists($key, $value) ? [true, $value[$key]] : [false, null];
        }

        return is_object($value) ? PublicProperty::read(object: $value, name: $key) : [false, null];
    }
}

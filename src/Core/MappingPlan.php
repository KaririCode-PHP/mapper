<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use KaririCode\Mapper\Attribute\Map;
use KaririCode\Mapper\Exception\InvalidAttributeException;
use ReflectionClass;
use ReflectionProperty;

// ── Core: MappingPlan ────────────────────────────────────────────────
// Turns the declarations of two classes into source data and field maps.
// ─────────────────────────────────────────────────────────────────────

/**
 * Decides what AttributeMapper hands the engine. The source data is
 * every readable source property: those an outgoing #[Map] declares,
 * whatever their visibility, and the public ones client code could read.
 * The field maps come, in order of precedence, from the source's
 * declarations (target property: the declaration's target, or the
 * property's own name), the target's incoming declarations (source path:
 * the declaration's source, or the property's own name), and same-name
 * convention between a public source property with no declaration of its
 * own and a publicly settable target property. A target property is
 * written only when it is publicly settable or declares an incoming
 * #[Map]; a property a declaration ignores is never read, on the source
 * side, nor written, on the target side.
 *
 * Preconditions: the declarations were collected from the same source
 * and target objects.
 *
 * Thread-safety: stateless.
 *
 * Side effects: reads the source's public properties, running their get
 * hooks. Throws InvalidAttributeException when a source declaration
 * names a target property that exists but is closed to writes, when two
 * declarations fill one target property, and when nothing maps.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\MapDeclarations;
 * use KaririCode\Mapper\Core\MappingPlan;
 *
 * $signUp = new class {
 *     public string $email = 'ana@example.com';
 * };
 * $customer = new class {
 *     public string $email = '';
 * };
 *
 * [$data, $fieldMaps] = MappingPlan::build(
 *     source: $signUp,
 *     from: MapDeclarations::of($signUp),
 *     target: $customer,
 *     to: MapDeclarations::of($customer),
 * );
 *
 * assert($data === ['email' => 'ana@example.com']);
 * assert($fieldMaps['email']['source'] === 'email');
 * ```
 *
 * References: ADR-003; SPEC-001 §7.
 *
 * @api
 */
final class MappingPlan
{
    /**
     * @return array{array<string, mixed>, array<string, array{source: string, rules: list<mixed>, default: mixed}>}
     */
    public static function build(object $source, MapDeclarations $from, object $target, MapDeclarations $to): array
    {
        $outgoing = $from->declarations(incoming: false);
        $declared = array_intersect_key($from->values(), $outgoing);
        $data = $declared + PublicProperty::values(object: $source, except: [...$declared, ...$from->ignored(incoming: false)]);
        $writable = self::writable(target: $target, to: $to);
        $closed = array_diff_key(self::declaredProperties($target), $to->ignored(incoming: true));

        $fieldMaps = self::fromSource(source: $source::class, target: $target::class, outgoing: $outgoing, targets: $writable + $closed);
        $fieldMaps = self::fromTarget(target: $target::class, incoming: $to->declarations(incoming: true), fieldMaps: $fieldMaps);

        foreach (array_keys($writable) as $property) {
            if (!isset($fieldMaps[$property]) && array_key_exists($property, $data) && !isset($outgoing[$property])) {
                $fieldMaps[$property] = ['source' => $property, 'rules' => [], 'default' => null];
            }
        }

        return $fieldMaps !== [] ? [$data, $fieldMaps] : throw InvalidAttributeException::nothingToMap(source: $source::class, target: $target::class);
    }

    /**
     * A source declaration may name a property the target does not have
     * (one source can feed several targets) or one the target ignores;
     * naming one that exists and is closed to writes is a mistake.
     *
     * @param array<string, non-empty-list<Map>> $outgoing
     * @param array<string, bool>                $targets  true for a writable target property, false for one that exists, is not ignored and cannot be written
     *
     * @return array<string, array{source: string, rules: list<mixed>, default: mixed}>
     */
    private static function fromSource(string $source, string $target, array $outgoing, array $targets): array
    {
        $fieldMaps = [];

        foreach ($outgoing as $property => $maps) {
            foreach ($maps as $map) {
                $name = $map->target ?? $property;

                if (($targets[$name] ?? null) === false) {
                    throw InvalidAttributeException::unwritableTarget(property: $target . '::$' . $name, declaredBy: $source . '::$' . $property);
                }

                if (!isset($targets[$name])) {
                    continue;
                }

                $fieldMaps[$name] = isset($fieldMaps[$name])
                    ? throw InvalidAttributeException::duplicateTarget($target . '::$' . $name)
                    : ['source' => $property, 'rules' => $map->rules, 'default' => $map->default];
            }
        }

        return $fieldMaps;
    }

    /**
     * @param array<string, non-empty-list<Map>>                                        $incoming
     * @param array<string, array{source: string, rules: list<mixed>, default: mixed}> $fieldMaps
     *
     * @return array<string, array{source: string, rules: list<mixed>, default: mixed}>
     */
    private static function fromTarget(string $target, array $incoming, array $fieldMaps): array
    {
        foreach ($incoming as $property => $maps) {
            if (count($maps) > 1) {
                throw InvalidAttributeException::duplicateTarget($target . '::$' . $property);
            }

            if (isset($fieldMaps[$property])) {
                continue;
            }

            $map = $maps[0];
            $fieldMaps[$property] = ['source' => $map->source ?? $property, 'rules' => $map->rules, 'default' => $map->default];
        }

        return $fieldMaps;
    }

    /**
     * The target properties the mapper may write: publicly settable ones
     * and those an incoming #[Map] declares, less the ignored ones.
     *
     * @return array<string, true>
     */
    private static function writable(object $target, MapDeclarations $to): array
    {
        $writable = array_fill_keys(array_keys($to->declarations(incoming: true)), true);

        foreach ((new ReflectionClass($target))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (PublicProperty::settable($property)) {
                $writable[$property->getName()] = true;
            }
        }

        return array_diff_key($writable, $to->ignored(incoming: true));
    }

    /**
     * @return array<string, false> the properties of the object's class, static ones included, as closed to writes
     */
    private static function declaredProperties(object $target): array
    {
        $names = [];

        foreach ((new ReflectionClass($target))->getProperties() as $property) {
            $names[$property->getName()] = false;
        }

        return $names;
    }
}

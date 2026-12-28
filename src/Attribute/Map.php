<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Attribute;

use Attribute;
use KaririCode\Mapper\Contract\MappingRule;

// ── Attribute: Map ───────────────────────────────────────────────────
// Declares how a property maps out of a source or into a target.
// ─────────────────────────────────────────────────────────────────────

/**
 * Opts a property into mapping, on either side. On a source property,
 * target names the target property it fills (its own name by default);
 * on a target property, source names the source path it receives from
 * (its own name by default, dots for nesting). A declaration that sets
 * source applies only where its class is the target, one that sets
 * target only where its class is the source, and one that sets neither
 * on both sides, so one class can be the source of one mapping and the
 * target of another. rules lists the rule definitions the value passes
 * through, in the forms the engine accepts; default stands in for a
 * missing or null source value; ignore keeps the property out of the
 * side the declaration applies to, convention included. Repeatable: a
 * source property may fill several target properties.
 *
 * Preconditions: source and target are not both set and are not empty;
 * AttributeMapper checks this, with the property's name in the message,
 * and the engine checks the rules before reading any value.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Attribute\Map;
 * use KaririCode\Mapper\Core\MapDeclarations;
 *
 * $customer = new class {
 *     #[Map(source: 'address.city', default: 'Crato')]
 *     public string $city;
 * };
 *
 * $declared = MapDeclarations::of($customer)->declarations(incoming: true);
 *
 * assert($declared['city'][0]->source === 'address.city');
 * assert($declared['city'][0]->incoming() && !$declared['city'][0]->outgoing());
 * ```
 *
 * References: ADR-003; SPEC-001 §7.
 *
 * @api
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
final readonly class Map
{
    /**
     * @param list<string|MappingRule|array<array-key, mixed>> $rules
     */
    public function __construct(
        public ?string $source = null,
        public ?string $target = null,
        public bool $ignore = false,
        public mixed $default = null,
        public array $rules = [],
    ) {}

    /**
     * Whether the declaration applies where its class is the source: it
     * sets no source path.
     */
    public function outgoing(): bool
    {
        return $this->source === null;
    }

    /**
     * Whether the declaration applies where its class is the target: it
     * names no target property.
     */
    public function incoming(): bool
    {
        return $this->target === null;
    }
}

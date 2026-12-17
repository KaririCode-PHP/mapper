<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Collection;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\RuleParameters;

// ── Rule: FlattenCollectionRule ──────────────────────────────────────
// Nested arrays to one list of their items, to a given depth.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lifts the items of nested arrays into one list, 'depth' levels deep (an
 * integer of 1 or more, 1 unless set): [[1, 2], [3, [4]]] is [1, 2, 3,
 * [4]] at depth 1. Every item is kept: the result is a list, so two
 * nested arrays with the same keys do not overwrite each other, and the
 * keys themselves are dropped. A value that is not an array is returned
 * unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['phones' => ['source' => 'contacts', 'rules' => [['map_each', ['field' => 'phones']], 'flatten_collection']]]
 *
 * References: ADR-005; SPEC-002 §4.
 *
 * @internal
 */
final readonly class FlattenCollectionRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $depth = RuleParameters::atLeast(context: $context, name: 'depth', default: 1, minimum: 1);

        return is_array($value) ? self::flatten(items: $value, depth: $depth) : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'collection.flatten';
    }

    /**
     * @param array<array-key, mixed> $items
     *
     * @return list<mixed>
     */
    private static function flatten(array $items, int $depth): array
    {
        $flat = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($items as $item) {
            array_push($flat, ...self::lifted(item: $item, depth: $depth));
        }

        return $flat;
    }

    /**
     * @return list<mixed> the items an item contributes: itself, or what it holds
     */
    private static function lifted(mixed $item, int $depth): array
    {
        if (!is_array($item)) {
            return [$item];
        }

        return $depth > 1 ? self::flatten(items: $item, depth: $depth - 1) : array_values($item);
    }
}

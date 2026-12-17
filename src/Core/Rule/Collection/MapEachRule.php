<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Collection;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\SourcePath;

// ── Rule: MapEachRule ────────────────────────────────────────────────
// A list of records to the list of one field of each.
// ─────────────────────────────────────────────────────────────────────

/**
 * Replaces each item of an array that is itself an array or an object
 * with the value at 'field' (required; a dotted path, through array keys
 * and public properties), or null when the item has no such field; other
 * items stay as they are. The keys of the array are kept. A value that
 * is not an array is returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none beyond the get hooks of the public properties the
 * path walks.
 *
 * Example:
 *
 *     ['tagNames' => ['source' => 'tags', 'rules' => [['map_each', ['field' => 'name']]]]]
 *
 * References: ADR-005; SPEC-002 §4.
 *
 * @internal
 */
final readonly class MapEachRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $field = RuleParameters::nonEmpty($context, 'field');

        if (!is_array($value)) {
            return $value;
        }

        return array_map(static fn(mixed $item): mixed => is_array($item) || is_object($item) ? SourcePath::find($item, $field)[1] : $item, $value);
    }

    #[\Override]
    public function name(): string
    {
        return 'collection.map_each';
    }
}

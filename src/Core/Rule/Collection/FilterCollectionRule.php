<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Collection;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;

// ── Rule: FilterCollectionRule ───────────────────────────────────────
// Arrays without their null and, on request, empty-string items.
// ─────────────────────────────────────────────────────────────────────

/**
 * Drops the items of an array that are null ('remove_null', true unless
 * set) and the empty string ('remove_empty', false unless set); false, 0,
 * "0" and empty arrays always stay. A list stays a list; a map keeps the
 * keys of the items it keeps. Nested arrays are not walked. A value that
 * is not an array is returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['phones' => ['rules' => [['filter_collection', ['remove_empty' => true]]]]]
 *
 * References: ADR-005; SPEC-002 §4.
 *
 * @internal
 */
final readonly class FilterCollectionRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $removeNull = $context->boolParameter('remove_null', true);
        $removeEmpty = $context->boolParameter('remove_empty', false);

        if (!is_array($value)) {
            return $value;
        }

        $kept = array_filter($value, static fn(mixed $item): bool => !($removeNull && $item === null) && !($removeEmpty && $item === ''));

        return array_is_list($value) ? array_values($kept) : $kept;
    }

    #[\Override]
    public function name(): string
    {
        return 'collection.filter';
    }
}

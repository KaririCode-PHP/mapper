<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Result;

// ── Result: MappedObject ─────────────────────────────────────────────
// A copy of the target filled from a source object, with its result.
// ─────────────────────────────────────────────────────────────────────

/**
 * Returns what AttributeMapper::map() produced: a copy of the target
 * whose mapped properties hold the values the source gave them (the
 * target itself when nothing was written), and the MappingResult of the
 * fields, with the source's readable values and the record of changes.
 *
 * Preconditions: built by AttributeMapper.
 *
 * Thread-safety: immutable; the object is whatever the change applier
 * returned.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $mapped = $mapper->map(source: $request, target: new Customer());
 *     $customer = $mapped->object;                // a new Customer
 *     $mapped->result->mappedFields();            // ['fullName', 'age']
 *
 * References: ADR-003.
 *
 * @api
 */
final readonly class MappedObject
{
    public function __construct(
        public object $object,
        public MappingResult $result,
    ) {}
}

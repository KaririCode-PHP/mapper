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
 * ```php
 * use KaririCode\Contract\Inspection\PropertyAttributeHandler;
 * use KaririCode\Contract\Inspection\PropertyChangeApplier;
 * use KaririCode\Contract\Inspection\PropertyInspector;
 * use KaririCode\Mapper\Core\AttributeMapper;
 * use KaririCode\Mapper\Core\MapperEngine;
 *
 * $inspector = new class implements PropertyInspector {
 *     // the source below declares no #[Map], so there is nothing to report
 *     public function inspect(object $object, string $attributeClass, PropertyAttributeHandler $handler): void {}
 * };
 *
 * $applier = new class implements PropertyChangeApplier {
 *     public function applyChanges(object $object, array $changes): object
 *     {
 *         $copy = clone $object;
 *         foreach ($changes as $property => $value) {
 *             $copy->$property = $value;
 *         }
 *
 *         return $copy;
 *     }
 * };
 *
 * $request = new class {
 *     public string $email = 'ana@example.com';
 * };
 * $customer = new class {
 *     public string $email = '';
 * };
 *
 * $mapped = new AttributeMapper(new MapperEngine(), $inspector, $applier)->map($request, $customer);
 *
 * assert($mapped->object->email === 'ana@example.com');
 * assert($mapped->result->mappedFields() === ['email']);
 * ```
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

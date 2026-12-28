<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Result;

// ── Result: FieldMapping ─────────────────────────────────────────────
// One change a rule made to a value on its way to a target field.
// ─────────────────────────────────────────────────────────────────────

/**
 * Records that a rule changed the value mapped from a source path to a
 * target field: both fields as the field map names them, the rule's name,
 * and the value before and after. Rules that leave a value as it was
 * record nothing.
 *
 * Preconditions: built by the engine when tracking is on.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; before and after hold source values, so do not log
 * them where the source itself may not go.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\MapperEngine;
 *
 * $result = new MapperEngine()->map(['age' => '30'], ['age' => ['rules' => ['cast_int']]]);
 * $change = $result->mappingsFor('age')[0];
 *
 * assert($change->ruleName === 'type.cast_int');
 * assert($change->before === '30' && $change->after === 30);
 * ```
 *
 * References: ADR-002; SPEC-001 §6.
 *
 * @api
 */
final readonly class FieldMapping
{
    public function __construct(
        public string $sourceField,
        public string $targetField,
        public string $ruleName,
        public mixed $before,
        public mixed $after,
    ) {}
}

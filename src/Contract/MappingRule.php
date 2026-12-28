<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Contract;

// ── Contract: MappingRule ────────────────────────────────────────────
// One step of a field's pipeline between the source value and the target.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts the value on its way from a source field to a target field (a
 * numeric string into an int, a date into text, a list into one of its
 * elements) and names itself for the record of mappings. A rule returns
 * values it does not handle, or cannot convert without loss, unchanged
 * instead of throwing, so rules chain safely; it never fails because of
 * the data. Rules hold no state between calls: whatever varies per use
 * comes in the context's parameters, and other source fields through the
 * context's sourceValue().
 *
 * Preconditions: map() receives any value, including null (the source
 * field may be missing); parameters are checked before the value, so a
 * misconfigured rule throws InvalidRuleException whatever the data.
 *
 * Thread-safety: implementations must be stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Contract\MappingContext;
 * use KaririCode\Mapper\Contract\MappingRule;
 * use KaririCode\Mapper\Core\MapperEngine;
 *
 * $cents = new class implements MappingRule {
 *     public function map(mixed $value, MappingContext $context): mixed
 *     {
 *         return is_int($value) ? sprintf('%d.%02d', intdiv($value, 100), $value % 100) : $value;
 *     }
 *
 *     public function name(): string
 *     {
 *         return 'custom.cents';
 *     }
 * };
 *
 * $result = new MapperEngine()->map(['total' => 1990], ['total' => ['rules' => [$cents]]]);
 *
 * assert($result->get('total') === '19.90');
 * ```
 *
 * References: ADR-001; ADR-002; SPEC-001 §3.
 *
 * @api
 */
interface MappingRule
{
    public function map(mixed $value, MappingContext $context): mixed;

    public function name(): string;
}

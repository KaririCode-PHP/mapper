<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Contract;

// ── Contract: MappingContext ─────────────────────────────────────────
// What a rule reads besides the value: the fields, the source, parameters.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives a rule the source path the value came from, the target field it
 * goes to, every field of the source, and the parameters of this use of
 * the rule, with readers that check a parameter's type. Cross-field rules
 * (concat, coalesce) read other source fields through hasSourceField()
 * and sourceValue(), which follow the engine's paths. A parameter that is
 * missing or of the wrong type is the application's mistake: the typed
 * readers throw InvalidRuleException instead of letting a rule cast it.
 *
 * Preconditions: paths use dots for nesting ("address.city"); a key that
 * contains dots itself is matched first; a path walks arrays and the
 * public properties of objects.
 *
 * Thread-safety: immutable; the with methods return copies.
 *
 * Side effects: none; sourceValue() may run the get hook of a public
 * property it walks.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Contract\MappingContext;
 * use KaririCode\Mapper\Contract\MappingRule;
 * use KaririCode\Mapper\Core\MapperEngine;
 *
 * $currency = new class implements MappingRule {
 *     public function map(mixed $value, MappingContext $context): mixed
 *     {
 *         return $context->sourceValue('order.currency') . ' ' . $value;
 *     }
 *
 *     public function name(): string
 *     {
 *         return 'custom.currency';
 *     }
 * };
 *
 * $result = new MapperEngine()->map(
 *     ['total' => '19.90', 'order' => ['currency' => 'BRL']],
 *     ['total' => ['rules' => [$currency]]],
 * );
 *
 * assert($result->get('total') === 'BRL 19.90');
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @api
 */
interface MappingContext
{
    public string $sourceField { get; }

    public string $targetField { get; }

    /** @var array<array-key, mixed> */
    public array $sourceData { get; }

    /** @var array<string, mixed> */
    public array $parameters { get; }

    public function withSourceField(string $field): static;

    public function withTargetField(string $field): static;

    /**
     * @param array<string, mixed> $parameters
     */
    public function withParameters(array $parameters): static;

    public function hasParameter(string $name): bool;

    public function parameter(string $name, mixed $default = null): mixed;

    public function intParameter(string $name, ?int $default = null): int;

    public function stringParameter(string $name, ?string $default = null): string;

    public function boolParameter(string $name, ?bool $default = null): bool;

    /**
     * @return array<array-key, mixed>
     */
    public function arrayParameter(string $name): array;

    public function hasSourceField(string $path): bool;

    public function sourceValue(string $path): mixed;
}

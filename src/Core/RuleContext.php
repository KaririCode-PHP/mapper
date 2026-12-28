<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Exception\InvalidRuleException;

// ── Core: RuleContext ────────────────────────────────────────────────
// The MappingContext the engine hands to each rule.
// ─────────────────────────────────────────────────────────────────────

/**
 * Carries the source data, the source path and target field of the value
 * being mapped and the parameters of the rule being applied, checks
 * parameter types for the rules, and reads other source fields by path.
 * The engine builds one per field and derives a copy per rule.
 *
 * Preconditions: sourceData is the source as it came, before any rule
 * ran.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; the typed readers throw InvalidRuleException for a
 * parameter that is missing or of the wrong type, naming the target
 * field.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\RuleContext;
 *
 * $context = new RuleContext(
 *     sourceData: ['first' => 'Ana', 'last' => 'Souza'],
 *     sourceField: 'first',
 *     targetField: 'fullName',
 * );
 * $withSeparator = $context->withParameters(['separator' => ', ']);
 *
 * assert($context->sourceValue('last') === 'Souza');
 * assert($withSeparator->stringParameter('separator') === ', ');
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @api
 */
final readonly class RuleContext implements MappingContext
{
    /**
     * @param array<array-key, mixed> $sourceData
     * @param array<string, mixed>    $parameters
     */
    public function __construct(
        public array $sourceData = [],
        public string $sourceField = '',
        public string $targetField = '',
        public array $parameters = [],
    ) {}

    #[\Override]
    public function withSourceField(string $field): static
    {
        return new self(sourceData: $this->sourceData, sourceField: $field, targetField: $this->targetField, parameters: $this->parameters);
    }

    #[\Override]
    public function withTargetField(string $field): static
    {
        return new self(sourceData: $this->sourceData, sourceField: $this->sourceField, targetField: $field, parameters: $this->parameters);
    }

    #[\Override]
    public function withParameters(array $parameters): static
    {
        return new self(sourceData: $this->sourceData, sourceField: $this->sourceField, targetField: $this->targetField, parameters: [...$this->parameters, ...$parameters]);
    }

    #[\Override]
    public function hasParameter(string $name): bool
    {
        return array_key_exists($name, $this->parameters);
    }

    #[\Override]
    public function parameter(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->parameters) ? $this->parameters[$name] : $default;
    }

    #[\Override]
    public function intParameter(string $name, ?int $default = null): int
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_int($value) ? $value : throw InvalidRuleException::parameterNotAnInteger(field: $this->targetField, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function stringParameter(string $name, ?string $default = null): string
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_string($value) ? $value : throw InvalidRuleException::parameterNotAString(field: $this->targetField, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function boolParameter(string $name, ?bool $default = null): bool
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_bool($value) ? $value : throw InvalidRuleException::parameterNotABoolean(field: $this->targetField, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function arrayParameter(string $name): array
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, null);

        return is_array($value) ? $value : throw InvalidRuleException::parameterNotAnArray(field: $this->targetField, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function hasSourceField(string $path): bool
    {
        return SourcePath::find($this->sourceData, $path)[0];
    }

    #[\Override]
    public function sourceValue(string $path): mixed
    {
        return SourcePath::find($this->sourceData, $path)[1];
    }

    private function required(string $name, mixed $default): mixed
    {
        if (array_key_exists($name, $this->parameters)) {
            return $this->parameters[$name];
        }

        return $default ?? throw InvalidRuleException::missingParameter(field: $this->targetField, parameter: $name);
    }
}

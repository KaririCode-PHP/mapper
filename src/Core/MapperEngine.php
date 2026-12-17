<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use Closure;
use KaririCode\Mapper\Configuration\MapperConfiguration;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Contract\RuleRegistry;
use KaririCode\Mapper\Event\MappingCompletedEvent;
use KaririCode\Mapper\Event\MappingStartedEvent;
use KaririCode\Mapper\Exception\InvalidMappingException;
use KaririCode\Mapper\Exception\InvalidRuleException;
use KaririCode\Mapper\Core\Result\FieldMapping;
use KaririCode\Mapper\Core\Result\MappingResult;

// ── Core: MapperEngine ───────────────────────────────────────────────
// Maps source fields to target fields through per-field rule pipelines.
// ─────────────────────────────────────────────────────────────────────

/**
 * Maps an array of source fields against a field map: for each target
 * field, it reads the value at the field's source path (the target's own
 * name unless the map names another; dots walk nested arrays and public
 * object properties), uses the default when the value is missing or
 * null, passes it through the field's rules in order (each rule receives
 * the previous one's output, and a missing value reaches them as null)
 * and writes the result under the target name. A field whose value ends
 * up null is left out, unless the source held it and the configuration
 * allows writing nulls; a missing source never writes one. With tracking
 * on, every change a rule made is recorded. The observer receives a
 * MappingStartedEvent and a MappingCompletedEvent per call.
 *
 * Preconditions: the field map is keyed by target field name; a
 * definition is a source path or an array with any of source, rules and
 * default; a rule definition is an alias, a MappingRule, or a list
 * [alias or rule, parameters]. Anything else is an
 * InvalidMappingException or InvalidRuleException, as is an unknown
 * alias, and every definition is checked before the data is read.
 *
 * Thread-safety: immutable; the registry is read, never written.
 *
 * Side effects: the observer is called twice per call; paths that walk
 * objects run their public get hooks.
 *
 * Example:
 *
 *     $engine = new MapperEngine();
 *     $result = $engine->map(
 *         ['first' => 'Walmir', 'last' => 'Silva', 'age' => '30', 'address' => ['city' => 'Crato']],
 *         [
 *             'fullName' => ['source' => 'first', 'rules' => [['concat', ['fields' => ['last']]]]],
 *             'age' => ['rules' => ['cast_int']],
 *             'city' => 'address.city',
 *         ],
 *     );
 *     $result->mapped; // ['fullName' => 'Walmir Silva', 'age' => 30, 'city' => 'Crato']
 *
 * References: ADR-001; ADR-002; ADR-006; SPEC-001.
 *
 * @api
 */
final readonly class MapperEngine
{
    private const array KEYS = ['source', 'rules', 'default'];

    public RuleRegistry $registry;

    public MapperConfiguration $configuration;

    private ?Closure $observer;

    public function __construct(
        ?RuleRegistry $registry = null,
        ?MapperConfiguration $configuration = null,
        ?Closure $observer = null,
    ) {
        $this->registry = $registry ?? InMemoryRuleRegistry::withDefaults();
        $this->configuration = $configuration ?? new MapperConfiguration();
        $this->observer = $observer;
    }

    /**
     * Maps the source fields to the target fields of the field map.
     *
     * @param array<array-key, mixed> $data      the source fields
     * @param array<array-key, mixed> $fieldMaps target field => source path, or [source?, rules?, default?]
     */
    public function map(array $data, array $fieldMaps): MappingResult
    {
        $plan = [];

        /** @var mixed $definition */
        foreach ($fieldMaps as $target => $definition) {
            $plan[] = $this->field(target: $target, definition: $definition);
        }

        $startedAt = hrtime(true);
        $this->emit(new MappingStartedEvent(fields: array_column($plan, 0), timestamp: microtime(true)));
        $mapped = [];
        $mappings = [];

        foreach ($plan as $field) {
            $outcome = $this->mapField(context: new RuleContext(sourceData: $data, sourceField: $field[1], targetField: $field[0]), rules: $field[2], default: $field[3]);
            array_push($mappings, ...$outcome[2]);

            if ($outcome[1] !== null || ($outcome[0] && $this->configuration->allowNullOverwrite)) {
                $mapped += [$field[0] => $outcome[1]];
            }
        }

        $result = new MappingResult(source: $data, mapped: $mapped, mappings: $mappings);
        $this->emit(new MappingCompletedEvent(result: $result, durationMs: (hrtime(true) - $startedAt) / 1_000_000));

        return $result;
    }

    /**
     * @param list<array{MappingRule, array<string, mixed>}> $rules
     *
     * @return array{bool, mixed, list<FieldMapping>}
     */
    private function mapField(RuleContext $context, array $rules, mixed $default): array
    {
        $source = SourcePath::find($context->sourceData, $context->sourceField);
        /** @var mixed $value */
        $value = $source[1] ?? $default;
        $changes = [];

        foreach ($rules as [$rule, $parameters]) {
            /** @var mixed $before */
            $before = $value;
            /** @var mixed $value */
            $value = $rule->map($value, $context->withParameters($parameters));

            if ($this->configuration->trackMappings && $before !== $value) {
                $changes[] = new FieldMapping(sourceField: $context->sourceField, targetField: $context->targetField, ruleName: $rule->name(), before: $before, after: $value);
            }
        }

        return [$source[0], $value, $changes];
    }

    /**
     * @return array{string, string, list<array{MappingRule, array<string, mixed>}>, mixed}
     */
    private function field(int|string $target, mixed $definition): array
    {
        if (!is_string($target) || $target === '') {
            throw InvalidMappingException::invalidFieldMap(target: (string) $target, reason: 'a field map is keyed by target field name');
        }

        $definition = self::shape(target: $target, definition: $definition);
        /** @var mixed $source */
        $source = $definition['source'] ?? $target;

        if (!is_string($source) || $source === '') {
            throw InvalidMappingException::invalidFieldMap(target: $target, reason: 'the source is a non-empty path');
        }

        return [$target, $source, $this->definitions(field: $target, rules: $definition['rules'] ?? []), $definition['default'] ?? null];
    }

    /**
     * @return array<array-key, mixed> the definition as an array of source, rules and default
     */
    private static function shape(string $target, mixed $definition): array
    {
        if (is_string($definition)) {
            return ['source' => $definition];
        }

        if (!is_array($definition)) {
            throw InvalidMappingException::invalidFieldMap(target: $target, reason: 'a definition is a source path or an array of source, rules and default');
        }

        $unknown = array_diff(array_keys($definition), self::KEYS);

        return $unknown === []
            ? $definition
            : throw InvalidMappingException::invalidFieldMap(target: $target, reason: 'unknown key ' . implode(', ', $unknown) . '; the keys are source, rules and default');
    }

    /**
     * @return list<array{MappingRule, array<string, mixed>}>
     */
    private function definitions(string $field, mixed $rules): array
    {
        if (!is_array($rules) || !array_is_list($rules)) {
            throw InvalidRuleException::invalidDefinition(field: $field, reason: 'the rules of a field are a list');
        }

        return array_map(fn(mixed $definition): array => $this->definition($field, $definition), $rules);
    }

    /**
     * @return array{MappingRule, array<string, mixed>}
     */
    private function definition(string $field, mixed $definition): array
    {
        if ($definition instanceof MappingRule) {
            return [$definition, []];
        }

        if (is_string($definition)) {
            return [$this->registry->resolve($definition), []];
        }

        if (!is_array($definition) || !array_is_list($definition) || count($definition) > 2) {
            throw InvalidRuleException::invalidDefinition(field: $field, reason: 'a rule is an alias, a MappingRule, or [alias or rule, parameters]');
        }

        return [$this->rule($field, $definition[0] ?? null), $this->parameters($field, $definition[1] ?? [])];
    }

    private function rule(string $field, mixed $rule): MappingRule
    {
        if (is_string($rule)) {
            return $this->registry->resolve($rule);
        }

        return $rule instanceof MappingRule ? $rule : throw InvalidRuleException::invalidDefinition(field: $field, reason: 'the first item names the rule, by alias or as a MappingRule');
    }

    /**
     * @return array<string, mixed>
     */
    private function parameters(string $field, mixed $parameters): array
    {
        if (!is_array($parameters) || array_filter(array_keys($parameters), is_int(...)) !== []) {
            throw InvalidRuleException::invalidDefinition(field: $field, reason: 'the parameters of a rule are a map of names to values');
        }

        /** @var array<string, mixed> $parameters */
        return $parameters;
    }

    private function emit(MappingStartedEvent|MappingCompletedEvent $event): void
    {
        if ($this->observer !== null) {
            ($this->observer)($event);
        }
    }
}

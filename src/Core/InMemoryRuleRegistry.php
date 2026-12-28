<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Contract\RuleRegistry;
use KaririCode\Mapper\Exception\InvalidRuleException;
use KaririCode\Mapper\Core\Rule\Collection\FilterCollectionRule;
use KaririCode\Mapper\Core\Rule\Collection\FlattenCollectionRule;
use KaririCode\Mapper\Core\Rule\Collection\MapEachRule;
use KaririCode\Mapper\Core\Rule\Format\CamelToSnakeRule;
use KaririCode\Mapper\Core\Rule\Format\PrefixRule;
use KaririCode\Mapper\Core\Rule\Format\SnakeToCamelRule;
use KaririCode\Mapper\Core\Rule\Object\DateTimeConvertRule;
use KaririCode\Mapper\Core\Rule\Object\EnumConvertRule;
use KaririCode\Mapper\Core\Rule\Object\NestedMapRule;
use KaririCode\Mapper\Core\Rule\Type\CastBoolRule;
use KaririCode\Mapper\Core\Rule\Type\CastFloatRule;
use KaririCode\Mapper\Core\Rule\Type\CastIntRule;
use KaririCode\Mapper\Core\Rule\Type\CastStringRule;
use KaririCode\Mapper\Core\Rule\Value\CoalesceRule;
use KaririCode\Mapper\Core\Rule\Value\ConcatRule;
use KaririCode\Mapper\Core\Rule\Value\DefaultValueRule;
use KaririCode\Mapper\Core\Rule\Value\SplitRule;

// ── Core: InMemoryRuleRegistry ───────────────────────────────────────
// The RuleRegistry the engine uses unless given another.
// ─────────────────────────────────────────────────────────────────────

/**
 * Keeps rules by alias in memory. withDefaults() registers the 17
 * built-in rules; applications add their own under aliases of their
 * choice.
 *
 * Preconditions: an alias is a non-empty string, registered once.
 *
 * Thread-safety: register before sharing; resolution only reads.
 *
 * Side effects: register() adds to the registry.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\InMemoryRuleRegistry;
 * use KaririCode\Mapper\Core\MapperEngine;
 *
 * $registry = InMemoryRuleRegistry::withDefaults();
 * $registry->register('to_int', $registry->resolve('cast_int'));
 *
 * $result = new MapperEngine($registry)->map(['quantity' => '3'], ['quantity' => ['rules' => ['to_int']]]);
 *
 * assert($result->get('quantity') === 3);
 * ```
 *
 * References: ADR-001; SPEC-002.
 *
 * @api
 */
final class InMemoryRuleRegistry implements RuleRegistry
{
    /** @var array<string, MappingRule> */
    private array $rules = [];

    public static function withDefaults(): self
    {
        $registry = new self();

        foreach (self::defaults() as $alias => $rule) {
            $registry->register($alias, $rule);
        }

        return $registry;
    }

    #[\Override]
    public function register(string $alias, MappingRule $rule): void
    {
        if ($alias === '') {
            throw InvalidRuleException::emptyAlias();
        }

        if (isset($this->rules[$alias])) {
            throw InvalidRuleException::duplicateAlias($alias);
        }

        $this->rules[$alias] = $rule;
    }

    #[\Override]
    public function resolve(string $alias): MappingRule
    {
        return $this->rules[$alias] ?? throw InvalidRuleException::unknownAlias($alias);
    }

    #[\Override]
    public function has(string $alias): bool
    {
        return isset($this->rules[$alias]);
    }

    #[\Override]
    public function aliases(): array
    {
        return array_keys($this->rules);
    }

    /**
     * @return array<string, MappingRule>
     */
    private static function defaults(): array
    {
        return [
            'cast_int' => new CastIntRule(),
            'cast_float' => new CastFloatRule(),
            'cast_string' => new CastStringRule(),
            'cast_bool' => new CastBoolRule(),
            'default_value' => new DefaultValueRule(),
            'concat' => new ConcatRule(),
            'split' => new SplitRule(),
            'coalesce' => new CoalesceRule(),
            'datetime_convert' => new DateTimeConvertRule(),
            'enum_convert' => new EnumConvertRule(),
            'nested_map' => new NestedMapRule(),
            'map_each' => new MapEachRule(),
            'flatten_collection' => new FlattenCollectionRule(),
            'filter_collection' => new FilterCollectionRule(),
            'snake_to_camel' => new SnakeToCamelRule(),
            'camel_to_snake' => new CamelToSnakeRule(),
            'prefix' => new PrefixRule(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core;

use KaririCode\Mapper\Core\InMemoryRuleRegistry;
use KaririCode\Mapper\Exception\InvalidRuleException;
use KaririCode\Mapper\Exception\MapperCode;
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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: InMemoryRuleRegistryTest ───────────────────────────────────
// The 17 aliases, application rules and refused aliases.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(InMemoryRuleRegistry::class)]
final class InMemoryRuleRegistryTest extends TestCase
{
    #[Test]
    public function theDefaultsAreTheSeventeenBuiltInRules(): void
    {
        $registry = InMemoryRuleRegistry::withDefaults();
        $expected = [
            'cast_int' => CastIntRule::class,
            'cast_float' => CastFloatRule::class,
            'cast_string' => CastStringRule::class,
            'cast_bool' => CastBoolRule::class,
            'default_value' => DefaultValueRule::class,
            'concat' => ConcatRule::class,
            'split' => SplitRule::class,
            'coalesce' => CoalesceRule::class,
            'datetime_convert' => DateTimeConvertRule::class,
            'enum_convert' => EnumConvertRule::class,
            'nested_map' => NestedMapRule::class,
            'map_each' => MapEachRule::class,
            'flatten_collection' => FlattenCollectionRule::class,
            'filter_collection' => FilterCollectionRule::class,
            'snake_to_camel' => SnakeToCamelRule::class,
            'camel_to_snake' => CamelToSnakeRule::class,
            'prefix' => PrefixRule::class,
        ];

        self::assertSame(array_keys($expected), $registry->aliases());

        foreach ($expected as $alias => $class) {
            self::assertTrue($registry->has($alias));
            self::assertInstanceOf($class, $registry->resolve($alias));
            self::assertSame($registry->resolve($alias), $registry->resolve($alias));
        }
    }

    #[Test]
    public function applicationsRegisterTheirOwnRules(): void
    {
        $registry = new InMemoryRuleRegistry();
        $rule = new CastIntRule();

        self::assertSame([], $registry->aliases());
        self::assertFalse($registry->has('cents'));
        $registry->register('cents', $rule);
        self::assertTrue($registry->has('cents'));
        self::assertSame($rule, $registry->resolve('cents'));
        self::assertSame(['cents'], $registry->aliases());
    }

    #[Test]
    public function anAliasIsTakenOnceAndNeverEmpty(): void
    {
        $registry = InMemoryRuleRegistry::withDefaults();

        foreach ([
            [static fn() => $registry->register('concat', new ConcatRule()), MapperCode::DuplicateRuleAlias, '[MAP_3701] A rule is already registered under the alias "concat".'],
            [static fn() => $registry->register('', new ConcatRule()), MapperCode::InvalidRuleDefinition, '[MAP_3703] A rule alias must not be empty.'],
            [static fn() => $registry->resolve('cents'), MapperCode::UnknownRuleAlias, '[MAP_3702] No rule is registered under the alias "cents".'],
        ] as [$call, $code, $message]) {
            try {
                $call();
                self::fail($message);
            } catch (InvalidRuleException $exception) {
                self::assertSame($code, $exception->errorCode);
                self::assertSame($message, $exception->getMessage());
            }
        }

        self::assertCount(17, $registry->aliases());
    }
}

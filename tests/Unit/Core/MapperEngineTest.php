<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core;

use KaririCode\Mapper\Configuration\MapperConfiguration;
use KaririCode\Mapper\Core\InMemoryRuleRegistry;
use KaririCode\Mapper\Core\MapperEngine;
use KaririCode\Mapper\Core\RuleContext;
use KaririCode\Mapper\Event\MappingCompletedEvent;
use KaririCode\Mapper\Event\MappingStartedEvent;
use KaririCode\Mapper\Exception\InvalidMappingException;
use KaririCode\Mapper\Exception\InvalidRuleException;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Exception\MapperException;
use KaririCode\Mapper\Core\Result\FieldMapping;
use KaririCode\Mapper\Core\Result\MappingResult;
use KaririCode\Mapper\Core\Rule\Type\CastIntRule;
use KaririCode\Mapper\Tests\Support\Address;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: MapperEngineTest ───────────────────────────────────────────
// Field maps, paths, defaults, nulls, the record of changes and events.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(MapperEngine::class)]
#[CoversClass(MappingResult::class)]
#[CoversClass(FieldMapping::class)]
#[CoversClass(MappingStartedEvent::class)]
#[CoversClass(MappingCompletedEvent::class)]
#[CoversClass(MapperConfiguration::class)]
#[CoversClass(RuleContext::class)]
final class MapperEngineTest extends TestCase
{
    #[Test]
    public function rulesAreNamedByAliasByInstanceAndWithParameters(): void
    {
        $result = (new MapperEngine())->map(
            ['first' => 'Walmir', 'last' => 'Silva', 'age' => '30', 'score' => '7.456'],
            [
                'fullName' => ['source' => 'first', 'rules' => [['concat', ['fields' => ['last']]]]],
                'age' => ['rules' => [new CastIntRule()]],
                'years' => ['source' => 'age', 'rules' => ['cast_int']],
                'score' => ['rules' => [[new \KaririCode\Mapper\Core\Rule\Type\CastFloatRule(), ['precision' => 1]]]],
            ],
        );

        self::assertSame(['fullName' => 'Walmir Silva', 'age' => 30, 'years' => 30, 'score' => 7.5], $result->mapped);
    }

    #[Test]
    public function everyParameterOfADefinitionReachesItsRule(): void
    {
        $result = (new MapperEngine())->map(
            ['name' => 'Walmir Silva Lima'],
            ['last' => ['source' => 'name', 'rules' => [['split', ['separator' => ' ', 'index' => 2]]]], 'joined' => ['source' => 'name', 'rules' => [['concat', ['fields' => ['name'], 'separator' => '|']]]]],
        );

        self::assertSame(['last' => 'Lima', 'joined' => 'Walmir Silva Lima|Walmir Silva Lima'], $result->mapped);
    }

    #[Test]
    public function aSourcePathAloneCopiesAField(): void
    {
        $result = (new MapperEngine())->map(['name' => 'Walmir', 'city' => 'Crato'], ['fullName' => 'name', 'city' => [], 'town' => ['source' => null, 'rules' => null]]);

        self::assertSame(['fullName' => 'Walmir', 'city' => 'Crato'], $result->mapped);
    }

    #[Test]
    public function dottedPathsWalkArraysAndPublicPropertiesAndMatchFlatKeysFirst(): void
    {
        $data = ['address' => ['city' => 'Crato', 'geo' => ['lat' => -7.2]], 'billing' => new Address(city: 'Barbalha'), 'contact.email' => 'w@k.org', 'contact' => ['email' => 'nested@k.org']];
        $result = (new MapperEngine())->map($data, [
            'city' => 'address.city',
            'lat' => 'address.geo.lat',
            'billingCity' => 'billing.city',
            'zip' => 'billing.zip',
            'email' => 'contact.email',
            'nowhere' => 'address.city.name',
        ]);

        self::assertSame(['city' => 'Crato', 'lat' => -7.2, 'billingCity' => 'Barbalha', 'email' => 'w@k.org'], $result->mapped);
    }

    #[Test]
    public function targetNamesAreLiteralKeys(): void
    {
        $result = (new MapperEngine())->map(['city' => 'Crato'], ['address.city' => 'city']);

        self::assertSame(['address.city' => 'Crato'], $result->mapped);
        self::assertSame('Crato', $result->get('address.city'));
        self::assertNull($result->get('address'));
    }

    #[Test]
    public function aDefaultStandsInForAMissingOrNullSourceOnly(): void
    {
        $result = (new MapperEngine())->map(
            ['nickname' => null, 'empty' => '', 'zero' => 0],
            [
                'role' => ['default' => 'member'],
                'nickname' => ['default' => 'none'],
                'empty' => ['default' => 'x'],
                'zero' => ['default' => 1],
                'plain' => ['default' => null],
            ],
        );

        self::assertSame(['role' => 'member', 'nickname' => 'none', 'empty' => '', 'zero' => 0], $result->mapped);
    }

    #[Test]
    public function theDefaultIsInPlaceBeforeTheRulesRun(): void
    {
        $result = (new MapperEngine())->map([], ['age' => ['default' => '30', 'rules' => ['cast_int']]]);

        self::assertSame(['age' => 30], $result->mapped);
        self::assertSame('30', $result->mappingsFor('age')[0]->before);
    }

    #[Test]
    public function aMissingSourceReachesTheRulesAsNull(): void
    {
        $result = (new MapperEngine())->map(['email' => 'w@k.org'], ['label' => ['source' => 'nickname', 'rules' => [['coalesce', ['fallback_fields' => ['displayName', 'email']]]]]]);

        self::assertSame(['label' => 'w@k.org'], $result->mapped);
        self::assertNull($result->mappingsFor('label')[0]->before);
    }

    /**
     * @return iterable<string, array{bool, array<string, mixed>}>
     */
    public static function nullPolicies(): iterable
    {
        yield 'nulls are left out by default' => [false, ['kept' => 'x']];
        yield 'a null the source holds is written on request' => [true, ['held' => null, 'emptied' => null, 'kept' => 'x']];
    }

    /**
     * @param array<string, mixed> $expected
     */
    #[Test]
    #[DataProvider('nullPolicies')]
    public function aMissingSourceNeverWritesANull(bool $allowNullOverwrite, array $expected): void
    {
        $engine = new MapperEngine(configuration: new MapperConfiguration(allowNullOverwrite: $allowNullOverwrite));
        $result = $engine->map(
            ['held' => null, 'name' => 'a', 'kept' => 'x'],
            ['held' => [], 'missing' => [], 'emptied' => ['source' => 'name', 'rules' => [['split', ['index' => 3]]]], 'kept' => []],
        );

        self::assertSame($expected, $result->mapped);
        self::assertSame(array_keys($expected), $result->mappedFields());
    }

    #[Test]
    public function aRuleThatResolvesAMissingSourceIsWrittenWhateverThePolicy(): void
    {
        $result = (new MapperEngine())->map([], ['role' => ['rules' => [['default_value', ['default' => 'member']]]]]);

        self::assertSame(['role' => 'member'], $result->mapped);
    }

    #[Test]
    public function everyChangeARuleMakesIsRecordedInOrder(): void
    {
        $result = (new MapperEngine())->map(
            ['age' => ' 30 ', 'name' => 'walmir'],
            ['years' => ['source' => 'age', 'rules' => ['cast_string', 'cast_int', 'cast_int']], 'name' => [], 'label' => ['source' => 'name', 'rules' => [['prefix', ['prefix' => 'kc_']], 'snake_to_camel']]],
        );

        $years = $result->mappingsFor('years');
        self::assertCount(1, $years);
        self::assertSame(['age', 'years', 'type.cast_int', ' 30 ', 30], [$years[0]->sourceField, $years[0]->targetField, $years[0]->ruleName, $years[0]->before, $years[0]->after]);
        self::assertSame([], $result->mappingsFor('name'));
        self::assertSame(['format.prefix', 'format.snake_to_camel'], array_map(static fn(FieldMapping $mapping): string => $mapping->ruleName, $result->mappingsFor('label')));
        self::assertSame('kcWalmir', $result->get('label'));
        self::assertSame(3, $result->transformationCount());
        self::assertSame(['age' => ' 30 ', 'name' => 'walmir'], $result->source);
    }

    #[Test]
    public function trackingOffKeepsTheMappedFieldsWithoutTheRecord(): void
    {
        $engine = new MapperEngine(configuration: new MapperConfiguration(trackMappings: false));
        $result = $engine->map(['age' => '30'], ['age' => ['rules' => ['cast_int']]]);

        self::assertSame(['age' => 30], $result->mapped);
        self::assertSame([], $result->mappings);
        self::assertSame(0, $result->transformationCount());
        self::assertTrue($result->has('age'));
        self::assertFalse($result->has('name'));
    }

    #[Test]
    public function theObserverHearsTheStartAndTheEndOfEachCall(): void
    {
        $events = [];
        $engine = new MapperEngine(observer: static function (object $event) use (&$events): void {
            $events[] = $event;
        });
        $before = microtime(true);
        $result = $engine->map(['age' => '30'], ['years' => ['source' => 'age', 'rules' => ['cast_int']], 'name' => 'fullName']);

        self::assertCount(2, $events);
        [$started, $completed] = $events;
        self::assertInstanceOf(MappingStartedEvent::class, $started);
        self::assertSame(['years', 'name'], $started->fields, 'target fields, never source paths');
        self::assertGreaterThanOrEqual($before, $started->timestamp);
        self::assertLessThanOrEqual(microtime(true), $started->timestamp);
        self::assertInstanceOf(MappingCompletedEvent::class, $completed);
        self::assertSame($result, $completed->result);
        self::assertGreaterThanOrEqual(0.0, $completed->durationMs);
        self::assertLessThan(1000.0, $completed->durationMs);
    }

    #[Test]
    public function theDefaultsAreTheBuiltInRulesAndTracking(): void
    {
        $engine = new MapperEngine();

        self::assertCount(17, $engine->registry->aliases());
        self::assertTrue($engine->configuration->trackMappings);
        self::assertFalse($engine->configuration->allowNullOverwrite);

        $registry = new InMemoryRuleRegistry();
        self::assertSame($registry, (new MapperEngine(registry: $registry))->registry);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, MapperCode, string}>
     */
    public static function malformedFieldMaps(): iterable
    {
        yield 'a list instead of a map' => [[['source' => 'a', 'target' => 'b']], MapperCode::InvalidFieldMap, 'Invalid field map for target "0": a field map is keyed by target field name.'];
        yield 'an empty target' => [['' => 'a'], MapperCode::InvalidFieldMap, 'Invalid field map for target "": a field map is keyed by target field name.'];
        yield 'a definition of another type' => [['a' => 1], MapperCode::InvalidFieldMap, 'Invalid field map for target "a": a definition is a source path or an array of source, rules and default.'];
        yield 'an unknown key' => [['a' => ['source' => 'b', 'target' => 'c', 'cast' => 1]], MapperCode::InvalidFieldMap, 'Invalid field map for target "a": a definition takes only the keys source, rules and default.'];
        yield 'an empty source' => [['a' => ''], MapperCode::InvalidFieldMap, 'Invalid field map for target "a": the source is a non-empty path.'];
        yield 'a source of another type' => [['a' => ['source' => ['b']]], MapperCode::InvalidFieldMap, 'Invalid field map for target "a": the source is a non-empty path.'];
        yield 'rules that are not a list' => [['a' => ['rules' => ['x' => 'cast_int']]], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": the rules of a field are a list.'];
        yield 'rules of another type' => [['a' => ['rules' => 'cast_int']], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": the rules of a field are a list.'];
        yield 'a rule of another type' => [['a' => ['rules' => [1]]], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": a rule is an alias, a MappingRule, or [alias or rule, parameters].'];
        yield 'a definition with three items' => [['a' => ['rules' => [['cast_int', [], []]]]], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": a rule is an alias, a MappingRule, or [alias or rule, parameters].'];
        yield 'a definition keyed by name' => [['a' => ['rules' => [['rule' => 'cast_int']]]], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": a rule is an alias, a MappingRule, or [alias or rule, parameters].'];
        yield 'an empty definition' => [['a' => ['rules' => [[]]]], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": the first item names the rule, by alias or as a MappingRule.'];
        yield 'a first item of another type' => [['a' => ['rules' => [[1, []]]]], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": the first item names the rule, by alias or as a MappingRule.'];
        yield 'parameters by position' => [['a' => ['rules' => [['prefix', ['kc_']]]]], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": the parameters of a rule are a map of names to values.'];
        yield 'parameters of another type' => [['a' => ['rules' => [['prefix', 'kc_']]]], MapperCode::InvalidRuleDefinition, 'Invalid rule definition for field "a": the parameters of a rule are a map of names to values.'];
        yield 'an unknown alias' => [['a' => ['rules' => ['cast_itn']]], MapperCode::UnknownRuleAlias, 'No rule is registered under the alias "cast_itn".'];
        yield 'an unknown alias with parameters' => [['a' => ['rules' => [['prefx', []]]]], MapperCode::UnknownRuleAlias, 'No rule is registered under the alias "prefx".'];
    }

    /**
     * @param array<array-key, mixed> $fieldMaps
     */
    #[Test]
    #[DataProvider('malformedFieldMaps')]
    #[Group('fail-closed')]
    public function everyDefinitionIsCheckedBeforeTheDataIsRead(array $fieldMaps, MapperCode $code, string $message): void
    {
        $events = 0;
        $engine = new MapperEngine(observer: static function () use (&$events): void {
            ++$events;
        });

        try {
            $engine->map(['first' => 'kept'], ['first' => [], ...$fieldMaps]);
            self::fail('The field map was accepted.');
        } catch (MapperException $exception) {
            self::assertTrue($exception instanceof InvalidMappingException || $exception instanceof InvalidRuleException, $exception::class);
            self::assertSame($code, $exception->errorCode);
            self::assertSame('[MAP_' . $code->value . '] ' . $message, $exception->getMessage());
        }

        self::assertSame(0, $events);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aMalformedFieldMapIsRefusedWhateverTheData(): void
    {
        $this->expectException(InvalidRuleException::class);

        (new MapperEngine())->map([], ['absent' => ['rules' => ['unknown']]]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRefusalNeverRepeatsTheValue(): void
    {
        try {
            (new MapperEngine())->map(['password' => 's3cr3t'], ['password' => ['rules' => ['prefix']]]);
            self::fail('The misconfiguration was accepted.');
        } catch (InvalidRuleException $exception) {
            self::assertStringContainsString('password', $exception->getMessage());
            self::assertStringNotContainsString('s3cr3t', $exception->getMessage());
        }
    }
}

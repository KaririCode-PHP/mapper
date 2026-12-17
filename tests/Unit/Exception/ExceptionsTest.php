<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Exception;

use Closure;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Mapper\Exception\ConfigurationException;
use KaririCode\Mapper\Exception\InvalidAttributeException;
use KaririCode\Mapper\Exception\InvalidMappingException;
use KaririCode\Mapper\Exception\InvalidRuleException;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Exception\MapperException;
use KaririCode\Mapper\Exception\PropertyMismatchException;
use KaririCode\Mapper\Exception\UnsupportedInputException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

// ── Unit: ExceptionsTest ─────────────────────────────────────────────
// Every named constructor: its code, its family and its message.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(InvalidRuleException::class)]
#[CoversClass(InvalidMappingException::class)]
#[CoversClass(InvalidAttributeException::class)]
#[CoversClass(PropertyMismatchException::class)]
#[CoversClass(ConfigurationException::class)]
#[CoversClass(UnsupportedInputException::class)]
#[CoversClass(MapperCode::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, MapperCode, class-string, string}>
     */
    public static function exceptions(): iterable
    {
        yield 'duplicate alias' => [static fn(): Throwable => InvalidRuleException::duplicateAlias('concat'), MapperCode::DuplicateRuleAlias, Configuration::class, 'A rule is already registered under the alias "concat".'];
        yield 'unknown alias' => [static fn(): Throwable => InvalidRuleException::unknownAlias("ca\nst"), MapperCode::UnknownRuleAlias, Configuration::class, 'No rule is registered under the alias "ca\\nst".'];
        yield 'invalid definition' => [static fn(): Throwable => InvalidRuleException::invalidDefinition(field: 'a.b', reason: 'the rules of a field are a list'), MapperCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the rules of a field are a list.'];
        yield 'empty alias' => [static fn(): Throwable => InvalidRuleException::emptyAlias(), MapperCode::InvalidRuleDefinition, Configuration::class, 'A rule alias must not be empty.'];
        yield 'missing parameter' => [static fn(): Throwable => InvalidRuleException::missingParameter(field: 'fullName', parameter: 'fields'), MapperCode::MissingRuleParameter, Configuration::class, 'A rule on field "fullName" needs the parameter "fields".'];
        yield 'invalid parameter' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'price', parameter: 'precision', expected: 'an integer of 0 or more', given: '-1'), MapperCode::InvalidRuleParameter, Configuration::class, 'The parameter "precision" of a rule on field "price" must be an integer of 0 or more, -1 given.'];
        yield 'invalid parameter, nothing given' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'status', parameter: 'enum_class', expected: 'the name of an enum'), MapperCode::InvalidRuleParameter, Configuration::class, 'The parameter "enum_class" of a rule on field "status" must be the name of an enum.'];
        yield 'invalid field map' => [static fn(): Throwable => InvalidMappingException::invalidFieldMap(target: 'fullName', reason: 'unknown key target'), MapperCode::InvalidFieldMap, Configuration::class, 'Invalid field map for target "fullName": unknown key target.'];
        yield 'invalid binding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), MapperCode::InvalidBinding, Configuration::class, 'The container resolves "App\\\\Service" to array, which is not an instance of it.'];
        yield 'property mismatch' => [static fn(): Throwable => PropertyMismatchException::doesNotFit(property: 'App\\Dto::$age', type: 'string'), MapperCode::PropertyMismatch, Validation::class, 'The mapped value of "App\\\\Dto::$age" does not fit it (string given).'];
        yield 'invalid arguments' => [static fn(): Throwable => InvalidAttributeException::invalidArguments(property: 'App\\Dto::$name', reason: 'its source path is empty'), MapperCode::InvalidAttribute, Configuration::class, 'The #[Map] of "App\\\\Dto::$name" is invalid: its source path is empty.'];
        yield 'nothing to map' => [static fn(): Throwable => InvalidAttributeException::nothingToMap(source: 'App\\In', target: 'App\\Out'), MapperCode::NothingToMap, Configuration::class, 'Nothing maps from "App\\\\In" to "App\\\\Out": no #[Map] declaration applies and no public property shares a name.'];
        yield 'unwritable target' => [static fn(): Throwable => InvalidAttributeException::unwritableTarget(property: 'App\\Out::$id', declaredBy: 'App\\In::$id'), MapperCode::UnwritableTarget, Configuration::class, '"App\\\\In::$id" maps to "App\\\\Out::$id", which is not publicly settable and declares no #[Map] to receive it.'];
        yield 'duplicate target' => [static fn(): Throwable => InvalidAttributeException::duplicateTarget('App\\Out::$name'), MapperCode::DuplicateTarget, Configuration::class, 'More than one #[Map] declaration fills "App\\\\Out::$name".'];
        yield 'not an array' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), MapperCode::UnsupportedInput, Validation::class, 'MappingProcessor expects an array of fields, string given.'];
        yield 'not an object' => [static fn(): Throwable => UnsupportedInputException::notAnObject('array'), MapperCode::UnsupportedInput, Validation::class, 'ObjectMappingProcessor expects an object, array given.'];
        yield 'a long name is cut' => [static fn(): Throwable => InvalidRuleException::unknownAlias(str_repeat('a', 200)), MapperCode::UnknownRuleAlias, Configuration::class, 'No rule is registered under the alias "' . str_repeat('a', 128) . '…".'];
        yield 'mapSetsSourceAndTarget' => [static fn(): Throwable => InvalidAttributeException::mapSetsSourceAndTarget('App\Dto::$name'), MapperCode::from(3731), Configuration::class, 'The #[Map] of "App\\\\Dto::$name" is invalid: it sets both source and target; set target on a source property, source on a target property.'];
        yield 'mapSourceEmpty' => [static fn(): Throwable => InvalidAttributeException::mapSourceEmpty('App\Dto::$name'), MapperCode::from(3731), Configuration::class, 'The #[Map] of "App\\\\Dto::$name" is invalid: its source path is empty.'];
        yield 'mapTargetEmpty' => [static fn(): Throwable => InvalidAttributeException::mapTargetEmpty('App\Dto::$name'), MapperCode::from(3731), Configuration::class, 'The #[Map] of "App\\\\Dto::$name" is invalid: its target property is empty.'];
        yield 'fieldMapNotKeyedByName' => [static fn(): Throwable => InvalidMappingException::fieldMapNotKeyedByName('0'), MapperCode::from(3706), Configuration::class, 'Invalid field map for target "0": a field map is keyed by target field name.'];
        yield 'sourcePathEmpty' => [static fn(): Throwable => InvalidMappingException::sourcePathEmpty('fullName'), MapperCode::from(3706), Configuration::class, 'Invalid field map for target "fullName": the source is a non-empty path.'];
        yield 'definitionMalformed' => [static fn(): Throwable => InvalidMappingException::definitionMalformed('fullName'), MapperCode::from(3706), Configuration::class, 'Invalid field map for target "fullName": a definition is a source path or an array of source, rules and default.'];
        yield 'definitionKeyUnknown' => [static fn(): Throwable => InvalidMappingException::definitionKeyUnknown('fullName'), MapperCode::from(3706), Configuration::class, 'Invalid field map for target "fullName": a definition takes only the keys source, rules and default.'];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), MapperCode::from(3703), Configuration::class, 'Invalid rule definition for field "a.b": the rules of a field are a list.'];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), MapperCode::from(3703), Configuration::class, 'Invalid rule definition for field "a.b": a rule is an alias, a MappingRule, or [alias or rule, parameters].'];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), MapperCode::from(3703), Configuration::class, 'Invalid rule definition for field "a.b": the first item names the rule, by alias or as a MappingRule.'];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), MapperCode::from(3703), Configuration::class, 'Invalid rule definition for field "a.b": the parameters of a rule are a map of names to values.'];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger('price', 'precision', 'string'), MapperCode::from(3705), Configuration::class, 'The parameter "precision" of a rule on field "price" must be an integer, string given.'];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString('name', 'separator', 'int'), MapperCode::from(3705), Configuration::class, 'The parameter "separator" of a rule on field "name" must be a string, int given.'];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidRuleException::parameterNotABoolean('active', 'strict', 'string'), MapperCode::from(3705), Configuration::class, 'The parameter "strict" of a rule on field "active" must be a boolean, string given.'];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray('fullName', 'fields', 'string'), MapperCode::from(3705), Configuration::class, 'The parameter "fields" of a rule on field "fullName" must be an array, string given.'];
        yield 'parameterListHoldsANonName' => [static fn(): Throwable => InvalidRuleException::parameterListHoldsANonName('fullName', 'fields', 'int'), MapperCode::from(3705), Configuration::class, 'The parameter "fields" of a rule on field "fullName" must be a list of field names, a list holding int given.'];
        yield 'parameterEmpty' => [static fn(): Throwable => InvalidRuleException::parameterEmpty('name', 'prefix'), MapperCode::from(3705), Configuration::class, 'The parameter "prefix" of a rule on field "name" must be a non-empty string, an empty string given.'];
        yield 'parameterNotAList' => [static fn(): Throwable => InvalidRuleException::parameterNotAList('fullName', 'fields'), MapperCode::from(3705), Configuration::class, 'The parameter "fields" of a rule on field "fullName" must be a list of field names, a map given.'];
        yield 'enumClassInvalid' => [static fn(): Throwable => InvalidRuleException::enumClassInvalid('status'), MapperCode::from(3705), Configuration::class, 'The parameter "enum_class" of a rule on field "status" must be the name of an enum.'];
        yield 'dateOutputInvalid' => [static fn(): Throwable => InvalidRuleException::dateOutputInvalid('createdAt'), MapperCode::from(3705), Configuration::class, 'The parameter "output" of a rule on field "createdAt" must be "auto", "string" or "object".'];
        yield 'timezoneInvalid' => [static fn(): Throwable => InvalidRuleException::timezoneInvalid('createdAt'), MapperCode::from(3705), Configuration::class, 'The parameter "timezone" of a rule on field "createdAt" must be a time zone identifier.'];
        yield 'parameterBelowMinimum' => [static fn(): Throwable => InvalidRuleException::parameterBelowMinimum('price', 'precision', 0), MapperCode::from(3705), Configuration::class, 'The parameter "precision" of a rule on field "price" must be an integer of 0 or more.'];
    }

    /**
     * @param Closure(): Throwable $build
     * @param class-string         $family
     */
    #[Test]
    #[DataProvider('exceptions')]
    public function eachExceptionCarriesItsCodeFamilyAndMessage(Closure $build, MapperCode $code, string $family, string $message): void
    {
        $exception = $build();

        self::assertInstanceOf(MapperException::class, $exception);
        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame("[MAP_{$code->value}] {$message}", $exception->getMessage());
        self::assertNull($exception->getPrevious());
    }

    #[Test]
    public function aRefusedCopyKeepsItsCause(): void
    {
        $cause = new LogicException('cause');
        $exception = PropertyMismatchException::rejected(class: 'App\\Dto', previous: $cause);

        self::assertSame($cause, $exception->getPrevious());
        self::assertSame(MapperCode::PropertyMismatch, $exception->errorCode);
        self::assertSame('[MAP_3730] A copy of "App\\\\Dto" refused the mapped values; the previous exception names the property.', $exception->getMessage());
    }

    #[Test]
    public function theCodeTableNamesItsPrefixAndBlock(): void
    {
        self::assertSame('MAP', MapperCode::prefix());
        self::assertSame([3700, 3799], [MapperCode::block()->first, MapperCode::block()->last]);

        foreach (MapperCode::cases() as $code) {
            self::assertTrue(MapperCode::block()->contains($code->value), $code->name);
        }
    }

    /**
     * What a handler reads instead of the message (Specification 4.8.1 §8.4; ADR-008).
     *
     * @return iterable<string, array{Closure(): Throwable, array<string, mixed>}>
     */
    public static function failureData(): iterable
    {
        yield 'mapSetsSourceAndTarget' => [static fn(): Throwable => InvalidAttributeException::mapSetsSourceAndTarget('App\Dto::$name'), ['property' => 'App\\Dto::$name']];
        yield 'mapSourceEmpty' => [static fn(): Throwable => InvalidAttributeException::mapSourceEmpty('App\Dto::$name'), ['property' => 'App\\Dto::$name']];
        yield 'mapTargetEmpty' => [static fn(): Throwable => InvalidAttributeException::mapTargetEmpty('App\Dto::$name'), ['property' => 'App\\Dto::$name']];
        yield 'fieldMapNotKeyedByName' => [static fn(): Throwable => InvalidMappingException::fieldMapNotKeyedByName('0'), ['target' => '0']];
        yield 'sourcePathEmpty' => [static fn(): Throwable => InvalidMappingException::sourcePathEmpty('fullName'), ['target' => 'fullName']];
        yield 'definitionMalformed' => [static fn(): Throwable => InvalidMappingException::definitionMalformed('fullName'), ['target' => 'fullName']];
        yield 'definitionKeyUnknown' => [static fn(): Throwable => InvalidMappingException::definitionKeyUnknown('fullName'), ['target' => 'fullName']];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), ['field' => 'a.b']];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), ['field' => 'a.b']];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), ['field' => 'a.b']];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), ['field' => 'a.b']];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger('price', 'precision', 'string'), ['field' => 'price', 'parameter' => 'precision', 'givenType' => 'string']];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString('name', 'separator', 'int'), ['field' => 'name', 'parameter' => 'separator', 'givenType' => 'int']];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidRuleException::parameterNotABoolean('active', 'strict', 'string'), ['field' => 'active', 'parameter' => 'strict', 'givenType' => 'string']];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray('fullName', 'fields', 'string'), ['field' => 'fullName', 'parameter' => 'fields', 'givenType' => 'string']];
        yield 'parameterListHoldsANonName' => [static fn(): Throwable => InvalidRuleException::parameterListHoldsANonName('fullName', 'fields', 'int'), ['field' => 'fullName', 'parameter' => 'fields', 'givenType' => 'int']];
        yield 'parameterEmpty' => [static fn(): Throwable => InvalidRuleException::parameterEmpty('name', 'prefix'), ['field' => 'name', 'parameter' => 'prefix']];
        yield 'parameterNotAList' => [static fn(): Throwable => InvalidRuleException::parameterNotAList('fullName', 'fields'), ['field' => 'fullName', 'parameter' => 'fields']];
        yield 'enumClassInvalid' => [static fn(): Throwable => InvalidRuleException::enumClassInvalid('status'), ['field' => 'status', 'parameter' => 'enum_class']];
        yield 'dateOutputInvalid' => [static fn(): Throwable => InvalidRuleException::dateOutputInvalid('createdAt'), ['field' => 'createdAt', 'parameter' => 'output']];
        yield 'timezoneInvalid' => [static fn(): Throwable => InvalidRuleException::timezoneInvalid('createdAt'), ['field' => 'createdAt', 'parameter' => 'timezone']];
        yield 'parameterBelowMinimum' => [static fn(): Throwable => InvalidRuleException::parameterBelowMinimum('price', 'precision', 0), ['field' => 'price', 'parameter' => 'precision', 'minimum' => 0]];
        yield 'invalidBinding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), ['serviceId' => 'App\\Service', 'resolvedType' => 'array']];
        yield 'doesNotFit' => [static fn(): Throwable => PropertyMismatchException::doesNotFit(property: 'App\\Dto::$age', type: 'string'), ['property' => 'App\\Dto::$age', 'givenType' => 'string']];
        yield 'notAnArray' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), ['givenType' => 'string']];
        yield 'nothingToMap' => [static fn(): Throwable => InvalidAttributeException::nothingToMap(source: 'App\\In', target: 'App\\Out'), ['source' => 'App\\In', 'target' => 'App\\Out']];
        yield 'unwritableTarget' => [static fn(): Throwable => InvalidAttributeException::unwritableTarget(property: 'App\\Out::$id', declaredBy: 'App\\In::$id'), ['property' => 'App\\Out::$id', 'declaredBy' => 'App\\In::$id']];
        yield 'unknownAlias' => [static fn(): Throwable => InvalidRuleException::unknownAlias('concat'), ['alias' => 'concat']];
        yield 'missingParameter' => [static fn(): Throwable => InvalidRuleException::missingParameter(field: 'fullName', parameter: 'fields'), ['field' => 'fullName', 'parameter' => 'fields']];
    }

    /**
     * @param Closure(): Throwable $build
     * @param array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('failureData')]
    public function eachFailureCarriesItsData(Closure $build, array $data): void
    {
        $failure = $build();
        $carried = [];

        foreach (new \ReflectionObject($failure)->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($failure);

            if ($property->getDeclaringClass()->getName() === $failure::class && null !== $value && '' !== $value && [] !== $value) {
                $carried[$property->getName()] = $value;
            }
        }

        self::assertSame($data, $carried);
    }

    #[Test]
    public function theFactoriesThatTakeATextAreDeprecated(): void
    {
        $replaced = [
            InvalidAttributeException::class => ['invalidArguments'],
            InvalidMappingException::class => ['invalidFieldMap'],
            InvalidRuleException::class => ['invalidDefinition', 'invalidParameter'],
        ];

        foreach ($replaced as $class => $methods) {
            foreach ($methods as $method) {
                self::assertMatchesRegularExpression('/@deprecated 4\.1\.0 Removed in 5\.0\.0/', (string) new \ReflectionMethod($class, $method)->getDocComment(), "{$class}::{$method}");
            }
        }
    }
}

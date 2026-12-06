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
}

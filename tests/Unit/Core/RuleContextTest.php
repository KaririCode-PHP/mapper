<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core;

use Closure;
use DateTimeZone;
use KaririCode\Mapper\Core\DateValue;
use KaririCode\Mapper\Core\NumericValue;
use KaririCode\Mapper\Core\RuleContext;
use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\SourcePath;
use KaririCode\Mapper\Core\Text;
use KaririCode\Mapper\Core\Words;
use KaririCode\Mapper\Exception\InvalidRuleException;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Tests\Support\Address;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: RuleContextTest ────────────────────────────────────────────
// Copies, typed parameters, source reads and the helpers rules share.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(RuleContext::class)]
#[CoversClass(RuleParameters::class)]
#[CoversClass(DateValue::class)]
#[CoversClass(NumericValue::class)]
#[CoversClass(Text::class)]
#[CoversClass(Words::class)]
#[CoversClass(SourcePath::class)]
final class RuleContextTest extends TestCase
{
    #[Test]
    public function copiesKeepWhatTheyDoNotChange(): void
    {
        $context = new RuleContext(sourceData: ['a' => 1], sourceField: 'a', targetField: 'b', parameters: ['min' => 1]);
        $source = $context->withSourceField('c');
        $target = $context->withTargetField('d');
        $parameters = $context->withParameters(['max' => 2, 'min' => 0]);

        self::assertSame([['a' => 1], 'c', 'b', ['min' => 1]], [$source->sourceData, $source->sourceField, $source->targetField, $source->parameters]);
        self::assertSame([['a' => 1], 'a', 'd', ['min' => 1]], [$target->sourceData, $target->sourceField, $target->targetField, $target->parameters]);
        self::assertSame([['a' => 1], 'a', 'b', ['min' => 0, 'max' => 2]], [$parameters->sourceData, $parameters->sourceField, $parameters->targetField, $parameters->parameters]);
        self::assertSame(['min' => 1], $context->parameters);
        $empty = new RuleContext();
        self::assertSame([[], '', '', []], [$empty->sourceData, $empty->sourceField, $empty->targetField, $empty->parameters]);
    }

    #[Test]
    public function parametersAreReadWithTheirTypesChecked(): void
    {
        $context = new RuleContext(targetField: 'f', parameters: ['int' => 3, 'text' => 'x', 'list' => [1], 'null' => null, 'no' => false]);

        self::assertTrue($context->hasParameter('null'));
        self::assertFalse($context->hasParameter('missing'));
        self::assertNull($context->parameter('null', 'default'));
        self::assertSame('default', $context->parameter('missing', 'default'));
        self::assertNull($context->parameter('missing'));
        self::assertSame(3, $context->intParameter('int'));
        self::assertSame(7, $context->intParameter('missing', 7));
        self::assertSame('x', $context->stringParameter('text'));
        self::assertSame('y', $context->stringParameter('missing', 'y'));
        self::assertFalse($context->boolParameter('no', true));
        self::assertTrue($context->boolParameter('missing', true));
        self::assertFalse($context->boolParameter('missing', false));
        self::assertSame([1], $context->arrayParameter('list'));
    }

    /**
     * @return iterable<string, array{Closure(RuleContext): mixed, MapperCode, non-empty-string}>
     */
    public static function refusals(): iterable
    {
        yield 'int missing' => [static fn(RuleContext $c): mixed => $c->intParameter('missing'), MapperCode::MissingRuleParameter, 'needs the parameter "missing".'];
        yield 'int from text' => [static fn(RuleContext $c): mixed => $c->intParameter('text'), MapperCode::InvalidRuleParameter, 'must be an integer, string given.'];
        yield 'int from null' => [static fn(RuleContext $c): mixed => $c->intParameter('null', 1), MapperCode::InvalidRuleParameter, 'must be an integer, null given.'];
        yield 'string from an int' => [static fn(RuleContext $c): mixed => $c->stringParameter('int', 'default'), MapperCode::InvalidRuleParameter, 'must be a string, int given.'];
        yield 'string missing' => [static fn(RuleContext $c): mixed => $c->stringParameter('missing'), MapperCode::MissingRuleParameter, 'needs the parameter "missing".'];
        yield 'bool from an int' => [static fn(RuleContext $c): mixed => $c->boolParameter('int', false), MapperCode::InvalidRuleParameter, 'must be a boolean, int given.'];
        yield 'bool missing' => [static fn(RuleContext $c): mixed => $c->boolParameter('missing'), MapperCode::MissingRuleParameter, 'needs the parameter "missing".'];
        yield 'array from text' => [static fn(RuleContext $c): mixed => $c->arrayParameter('text'), MapperCode::InvalidRuleParameter, 'must be an array, string given.'];
        yield 'array missing' => [static fn(RuleContext $c): mixed => $c->arrayParameter('missing'), MapperCode::MissingRuleParameter, 'needs the parameter "missing".'];
        yield 'below a minimum' => [static fn(RuleContext $c): mixed => RuleParameters::atLeast(context: $c, name: 'int', default: null, minimum: 4), MapperCode::InvalidRuleParameter, 'must be an integer of 4 or more.'];
        yield 'an empty string' => [static fn(RuleContext $c): mixed => RuleParameters::nonEmpty($c, 'empty'), MapperCode::InvalidRuleParameter, 'must be a non-empty string, an empty string given.'];
        yield 'names from a map' => [static fn(RuleContext $c): mixed => RuleParameters::names($c, 'map'), MapperCode::InvalidRuleParameter, 'must be a list of field names, a map given.'];
    }

    /**
     * A parameter that is present is checked even when a default exists:
     * the default covers absence only.
     *
     * @param Closure(RuleContext): mixed $read
     * @param non-empty-string            $ending
     */
    #[Test]
    #[DataProvider('refusals')]
    #[Group('fail-closed')]
    public function wrongParametersAreTheApplicationsMistake(Closure $read, MapperCode $code, string $ending): void
    {
        $context = new RuleContext(sourceField: 'years', targetField: 'age', parameters: ['int' => 3, 'text' => 'x', 'null' => null, 'empty' => '', 'map' => ['a' => 'b']]);

        try {
            $read($context);
            self::fail('The parameter was accepted.');
        } catch (InvalidRuleException $exception) {
            self::assertSame($code, $exception->errorCode);
            self::assertStringContainsString('field "age"', $exception->getMessage());
            self::assertStringEndsWith($ending, $exception->getMessage());
        }
    }

    #[Test]
    public function boundedAndListParametersPassWhenTheyFit(): void
    {
        $context = new RuleContext(parameters: ['depth' => 1, 'prefix' => 'kc', 'fields' => ['a', 'b.c']]);

        self::assertSame(1, RuleParameters::atLeast(context: $context, name: 'depth', default: null, minimum: 1));
        self::assertSame(5, RuleParameters::atLeast(context: $context, name: 'missing', default: 5, minimum: 1));
        self::assertSame('kc', RuleParameters::nonEmpty($context, 'prefix'));
        self::assertSame(',', RuleParameters::nonEmpty($context, 'missing', ','));
        self::assertSame(['a', 'b.c'], RuleParameters::names($context, 'fields'));
        self::assertSame([], RuleParameters::names(new RuleContext(parameters: ['fields' => []]), 'fields'));
    }

    #[Test]
    public function otherSourceFieldsAreReadByPath(): void
    {
        $context = new RuleContext(sourceData: ['user' => ['name' => 'Ana', 'nick' => null], 'address' => new Address(city: 'Crato'), 'items' => ['x', 'y']]);

        self::assertSame('Ana', $context->sourceValue('user.name'));
        self::assertSame('Crato', $context->sourceValue('address.city'));
        self::assertSame('y', $context->sourceValue('items.1'));
        self::assertTrue($context->hasSourceField('user.nick'));
        self::assertNull($context->sourceValue('user.nick'));
        self::assertFalse($context->hasSourceField('user.age'));
        self::assertNull($context->sourceValue('user.age'));
        self::assertFalse($context->hasSourceField('address.zip'));
    }

    #[Test]
    public function datesAreReadStrictlyInTheirZone(): void
    {
        $utc = new DateTimeZone('UTC');
        $fortaleza = new DateTimeZone('America/Fortaleza');

        self::assertSame('2026-11-28 00:00:00 +00:00', DateValue::parse(value: '28/11/2026', format: 'd/m/Y', zone: $utc)?->format('Y-m-d H:i:s P'));
        self::assertSame('2026-11-28 00:00:00 -03:00', DateValue::parse(value: '28/11/2026', format: 'd/m/Y', zone: $fortaleza)?->format('Y-m-d H:i:s P'));
        self::assertSame('+02:00', DateValue::parse(value: '2026-11-28T10:00:00+02:00', format: 'Y-m-d\TH:i:sP', zone: $fortaleza)?->format('P'));
        self::assertNull(DateValue::parse(value: '31/02/2026', format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: '28/11/2026 10:00', format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: '2026-11-28', format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: '28/11/2026 25:00', format: 'd/m/Y H:i', zone: $utc));
        self::assertSame('UTC', DateValue::zone(new RuleContext())->getName());
        self::assertSame('America/Fortaleza', DateValue::zone(new RuleContext(parameters: ['timezone' => 'America/Fortaleza']))->getName());
    }

    /**
     * @return iterable<string, array{mixed, int|float|null, int|null}>
     */
    public static function numbers(): iterable
    {
        yield 'an int' => [7, 7, 7];
        yield 'a float' => [1.5, 1.5, null];
        yield 'a whole float' => [3.0, 3.0, 3];
        yield 'a numeric string' => ['12', 12, 12];
        yield 'a decimal string' => ['1.25', 1.25, null];
        yield 'an exponent string' => ['1e3', 1000.0, 1000];
        yield 'a negative zero' => [-0.0, -0.0, 0];
        yield 'a string past int' => ['9223372036854775808', 9.2233720368547758E18, null];
        yield 'a padded exponent string' => [" 1.50E3\n", 1500.0, 1500];
        yield 'a signed whole string' => ['-040.0', -40.0, -40];
        yield 'a signed zero string' => ['-0.0', -0.0, 0];
        yield 'an exact string past 2^53' => ['9007199254740992.0', 9007199254740992.0, 9_007_199_254_740_992];
        yield 'a round string past 2^53' => ['1e17', 1.0E17, 100_000_000_000_000_000];
        yield 'a digit a float cannot hold' => ['9007199254740993.0', 9007199254740992.0, 9_007_199_254_740_993];
        yield 'a fraction a float cannot hold' => ['9007199254740991.4', 9007199254740991.0, null];
        yield 'a fraction too small for a float' => ['1e-400', 0.0, null];
        yield 'infinity' => [INF, null, null];
        yield 'a word' => ['x', null, null];
        yield 'a boolean' => [true, null, null];
    }

    #[Test]
    #[DataProvider('numbers')]
    public function numbersAreReadWithoutLosingADigit(mixed $value, int|float|null $number, ?int $integer): void
    {
        self::assertSame($number, NumericValue::of($value));
        self::assertSame($integer, NumericValue::integer($value));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function phrases(): iterable
    {
        yield 'camelCase' => ['userName', ['user', 'Name']];
        yield 'PascalCase' => ['UserName', ['User', 'Name']];
        yield 'an acronym before a word' => ['HTTPServer', ['HTTP', 'Server']];
        yield 'an acronym at the end' => ['parseHTML', ['parse', 'HTML']];
        yield 'digits before a capital' => ['address2Line', ['address2', 'Line']];
        yield 'snake_case' => ['user_name', ['user', 'name']];
        yield 'kebab-case and spaces' => ['user-name  id', ['user', 'name', 'id']];
        yield 'accented letters' => ['éCafé', ['é', 'Café']];
        yield 'a combining mark' => ["cafe\u{0301}Bar", ["cafe\u{0301}", 'Bar']];
        yield 'nothing but separators' => ['__--', []];
        yield 'invalid UTF-8' => ["a\xFFb", ['a', 'b']];
    }

    /**
     * @param list<string> $words
     */
    #[Test]
    #[DataProvider('phrases')]
    public function wordsBreakAtCaseChangesAndSeparators(string $phrase, array $words): void
    {
        self::assertSame($words, Words::of($phrase));
    }

    #[Test]
    public function wordsAreCapitalizedOneLetterUp(): void
    {
        self::assertSame('Name', Words::capitalize('nAME'));
        self::assertSame('Ábaco', Words::capitalize('áBACO'));
        self::assertSame('Ação', Words::capitalize('aÇÃO'));
        self::assertSame('', Words::capitalize(''));
    }

    #[Test]
    public function textHasTheDigitsOfANumber(): void
    {
        self::assertSame(['x', '7', '0.1', '-0.0', '1.0E+25'], [Text::of('x'), Text::of(7), Text::of(0.1), Text::of(-0.0), Text::of(1e25)]);
        self::assertNull(Text::of(NAN));
        self::assertNull(Text::of(true));
        self::assertNull(Text::of(null));
    }

    #[Test]
    #[Group('fail-closed')]
    public function textWithANulByteIsNotADate(): void
    {
        $utc = new DateTimeZone('UTC');

        self::assertNull(DateValue::parse(value: "\0", format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: "28/11/2026\0", format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: "28/11/2026\0", format: 'd/m/Y+', zone: $utc));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aTimeZoneWithANulByteIsRefused(): void
    {
        $this->expectExceptionObject(InvalidRuleException::timezoneInvalid('d'));

        DateValue::zone(new RuleContext(targetField: 'd', parameters: ['timezone' => "UTC\0"]));
    }
}

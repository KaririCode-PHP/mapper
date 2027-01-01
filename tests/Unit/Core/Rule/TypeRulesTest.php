<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core\Rule;

use KaririCode\Mapper\Core\NumericValue;
use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\Text;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Core\Rule\Type\CastBoolRule;
use KaririCode\Mapper\Core\Rule\Type\CastFloatRule;
use KaririCode\Mapper\Core\Rule\Type\CastIntRule;
use KaririCode\Mapper\Core\Rule\Type\CastStringRule;
use KaririCode\Mapper\Tests\Support\Label;
use KaririCode\Mapper\Tests\Support\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use stdClass;

// ── Unit: TypeRulesTest ──────────────────────────────────────────────
// cast_int, cast_float, cast_string and cast_bool, without lossy casts.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(CastIntRule::class)]
#[CoversClass(CastFloatRule::class)]
#[CoversClass(CastStringRule::class)]
#[CoversClass(CastBoolRule::class)]
#[CoversClass(NumericValue::class)]
#[CoversClass(Text::class)]
#[CoversClass(RuleParameters::class)]
final class TypeRulesTest extends RuleTestCase
{
    /**
     * @return iterable<string, array{mixed, mixed}>
     */
    public static function integers(): iterable
    {
        yield 'an int stays' => [41, 41];
        yield 'a numeric string' => ['30', 30];
        yield 'a negative numeric string' => ['-7', -7];
        yield 'surrounding whitespace' => [' 30 ', 30];
        yield 'an exponent with a whole value' => ['3e1', 30];
        yield 'a whole float' => [2.0, 2];
        yield 'a whole numeric string with a point' => ['2.0', 2];
        yield 'the largest int' => [(string) PHP_INT_MAX, PHP_INT_MAX];
        yield 'the smallest int' => [(string) PHP_INT_MIN, PHP_INT_MIN];
        yield 'a float just inside the range' => [-9.2233720368547758E18, PHP_INT_MIN];
        yield 'a fraction is not cut' => [1.9, 1.9];
        yield 'a fractional string is not cut' => ['1.9', '1.9'];
        yield 'a float past the range' => [9.2233720368547758E18, 9.2233720368547758E18];
        yield 'a string past the range' => ['9223372036854775808', '9223372036854775808'];
        yield 'every digit past 2^53, with a point' => ['9007199254740993.0', 9007199254740993];
        yield 'every digit past 2^53, with leading zeros' => [' -009007199254740993', -9007199254740993];
        yield 'every digit past 2^53, with an exponent' => ['9.007199254740993E+15', 9007199254740993];
        yield 'the largest int with a point' => ['9223372036854775807.0', PHP_INT_MAX];
        yield 'the smallest int with a point' => ['-9223372036854775808.0', PHP_INT_MIN];
        yield 'zero with a point and an exponent' => ['-0.0e5', 0];
        yield 'zeros that no int has room for' => ['1e19', '1e19'];
        yield 'not a number' => ['thirty', 'thirty'];
        yield 'a boolean' => [true, true];
        yield 'null' => [null, null];
        yield 'infinity' => [INF, INF];
        yield 'an array' => [[1], [1]];
    }

    #[Test]
    #[DataProvider('integers')]
    public function castIntConvertsWholeNumbersOnly(mixed $value, mixed $expected): void
    {
        self::assertMaps($expected, new CastIntRule(), $value);
    }

    #[Test]
    #[Group('fail-closed')]
    public function textThatOnlyAFloatReadsAsWholeIsLeftAsItIs(): void
    {
        foreach (['-9007199254740991.4', '9007199254740993.5', '1e-400', '9223372036854775808.0', '-9223372036854775809.0'] as $text) {
            self::assertMaps($text, new CastIntRule(), $text);
        }
    }

    /**
     * @return iterable<string, array{mixed, mixed, array<string, mixed>}>
     */
    public static function floats(): iterable
    {
        yield 'a float stays' => [1.5, 1.5, []];
        yield 'an int' => [2, 2.0, []];
        yield 'a numeric string' => ['19.90', 19.9, []];
        yield 'an exponent' => ['1e3', 1000.0, []];
        yield 'surrounding whitespace' => [' 2.5 ', 2.5, []];
        yield 'the largest exact int' => [9_007_199_254_740_992, 9007199254740992.0, []];
        yield 'the smallest exact int' => [-9_007_199_254_740_992, -9007199254740992.0, []];
        yield 'an int past 2^53 stays' => [9_007_199_254_740_993, 9_007_199_254_740_993, []];
        yield 'a negative int past 2^53 stays' => [-9_007_199_254_740_993, -9_007_199_254_740_993, []];
        yield 'a string past the float range stays' => ['1e999', '1e999', []];
        yield 'rounded half away from zero' => ['7.456', 7.46, ['precision' => 2]];
        yield 'rounded to a whole number' => [2.5, 3.0, ['precision' => 0]];
        yield 'an int with a precision' => [3, 3.0, ['precision' => 1]];
        yield 'not a number' => ['abc', 'abc', ['precision' => 2]];
        yield 'a boolean' => [false, false, []];
        yield 'null' => [null, null, []];
        yield 'not a number at all' => [NAN, NAN, []];
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[Test]
    #[DataProvider('floats')]
    public function castFloatConvertsWhatAFloatHoldsExactly(mixed $value, mixed $expected, array $parameters): void
    {
        if (is_float($expected) && is_nan($expected)) {
            $result = (new CastFloatRule())->map($value, self::context($parameters));
            self::assertIsFloat($result);
            self::assertNan($result);

            return;
        }

        self::assertMaps($expected, new CastFloatRule(), $value, $parameters);
    }

    #[Test]
    #[Group('fail-closed')]
    public function castFloatRefusesANegativeOrMistypedPrecision(): void
    {
        self::assertRefused(new CastFloatRule(), ['precision' => -1], MapperCode::InvalidRuleParameter, 'must be an integer of 0 or more.', value: 1.5);
        self::assertRefused(new CastFloatRule(), ['precision' => '2'], MapperCode::InvalidRuleParameter, 'must be an integer, string given.', value: 1.5);
    }

    /**
     * @return iterable<string, array{mixed, mixed}>
     */
    public static function strings(): iterable
    {
        yield 'a string stays' => ['x', 'x'];
        yield 'an int' => [41, '41'];
        yield 'a float digit for digit' => [0.1 + 0.2, '0.30000000000000004'];
        yield 'a whole float keeps its point' => [1.0, '1.0'];
        yield 'a negative float' => [-2.5, '-2.5'];
        yield 'true' => [true, '1'];
        yield 'false' => [false, ''];
        yield 'null' => [null, ''];
        yield 'a Stringable' => [new Label('KC-1'), 'KC-1'];
        yield 'infinity stays' => [INF, INF];
        yield 'an array stays' => [['a'], ['a']];
    }

    #[Test]
    #[DataProvider('strings')]
    public function castStringWritesTheTextOfAValue(mixed $value, mixed $expected): void
    {
        self::assertMaps($expected, new CastStringRule(), $value);
    }

    #[Test]
    public function castStringLeavesOtherObjectsAsTheyAre(): void
    {
        $object = new stdClass();

        self::assertSame($object, (new CastStringRule())->map($object, self::context()));
    }

    /**
     * @return iterable<string, array{mixed, mixed}>
     */
    public static function booleans(): iterable
    {
        yield 'true stays' => [true, true];
        yield 'false stays' => [false, false];
        yield '1' => [1, true];
        yield '0' => [0, false];
        yield '"true"' => ['true', true];
        yield '"YES" with spaces' => [' YES ', true];
        yield '"1"' => ['1', true];
        yield '"on"' => ['On', true];
        yield '"false"' => ['FALSE', false];
        yield '"no"' => ['no', false];
        yield '"0"' => ['0', false];
        yield '"off"' => ['off', false];
        yield 'the empty string' => ['', false];
        yield 'blank' => ['  ', false];
        yield '2 is not guessed' => [2, 2];
        yield '-1 is not guessed' => [-1, -1];
        yield 'a float' => [1.0, 1.0];
        yield 'another word' => ['maybe', 'maybe'];
        yield 'null' => [null, null];
    }

    #[Test]
    #[DataProvider('booleans')]
    public function castBoolReadsTheWordsForYesAndNo(mixed $value, mixed $expected): void
    {
        self::assertMaps($expected, new CastBoolRule(), $value);
    }

    #[Test]
    public function theRulesNameThemselves(): void
    {
        self::assertSame(
            ['type.cast_int', 'type.cast_float', 'type.cast_string', 'type.cast_bool'],
            [(new CastIntRule())->name(), (new CastFloatRule())->name(), (new CastStringRule())->name(), (new CastBoolRule())->name()],
        );
    }

    #[Test]
    #[Group('fail-closed')]
    public function valuesThatWouldLoseMeaningAreLeftAsTheyAre(): void
    {
        foreach ([
            [new CastIntRule(), '4.5'],
            [new CastIntRule(), '12abc'],
            [new CastIntRule(), '9223372036854775808'],
            [new CastFloatRule(), '1e999'],
            [new CastFloatRule(), 9_007_199_254_740_993],
            [new CastBoolRule(), 'maybe'],
        ] as [$rule, $value]) {
            self::assertMaps($value, $rule, $value);
        }
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core\Rule;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use KaririCode\Mapper\Core\DateValue;
use KaririCode\Mapper\Core\PublicProperty;
use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\SourcePath;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Core\Rule\Object\DateTimeConvertRule;
use KaririCode\Mapper\Core\Rule\Object\EnumConvertRule;
use KaririCode\Mapper\Core\Rule\Object\NestedMapRule;
use KaririCode\Mapper\Tests\Support\Address;
use KaririCode\Mapper\Tests\Support\Level;
use KaririCode\Mapper\Tests\Support\RuleTestCase;
use KaririCode\Mapper\Tests\Support\Status;
use KaririCode\Mapper\Tests\Support\Suit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use stdClass;

// ── Unit: ObjectRulesTest ────────────────────────────────────────────
// datetime_convert, enum_convert and nested_map.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(DateTimeConvertRule::class)]
#[CoversClass(EnumConvertRule::class)]
#[CoversClass(NestedMapRule::class)]
#[CoversClass(DateValue::class)]
#[CoversClass(RuleParameters::class)]
#[CoversClass(SourcePath::class)]
#[CoversClass(PublicProperty::class)]
final class ObjectRulesTest extends RuleTestCase
{
    #[Test]
    public function aDateIsWrittenAsTextInTheFormat(): void
    {
        $rule = new DateTimeConvertRule();
        $date = new DateTimeImmutable('2026-12-06T09:30:00-03:00');

        self::assertMaps('2026-12-06T09:30:00-03:00', $rule, $date);
        self::assertMaps('06/12/2026', $rule, $date, ['format' => 'd/m/Y']);
        self::assertMaps('2026-12-06T09:30:00-03:00', $rule, new DateTime('2026-12-06T09:30:00-03:00'), ['output' => 'string']);
        self::assertMaps('2026-12-06T12:30:00+00:00', $rule, $date, ['timezone' => 'UTC']);
        self::assertSame('object.datetime_convert', $rule->name());
    }

    #[Test]
    public function textIsReadStrictlyInTheFormat(): void
    {
        $rule = new DateTimeConvertRule();
        $read = $rule->map('2026-12-06T09:30:00-03:00', self::context());
        $day = $rule->map('06/12/2026', self::context(['format' => 'd/m/Y', 'timezone' => 'America/Fortaleza']));

        self::assertInstanceOf(DateTimeImmutable::class, $read);
        self::assertSame('2026-12-06T09:30:00-03:00', $read->format(DateTimeInterface::ATOM));
        self::assertInstanceOf(DateTimeImmutable::class, $day);
        self::assertSame('2026-12-06T00:00:00-03:00', $day->format(DateTimeInterface::ATOM), 'unnamed fields are zero, in the time zone');
        self::assertMaps('2026-02-30T10:00:00+00:00', $rule, '2026-02-30T10:00:00+00:00');
        self::assertMaps('tomorrow', $rule, 'tomorrow');
        self::assertMaps('06/12/2026 extra', $rule, '06/12/2026 extra', ['format' => 'd/m/Y']);
        self::assertMaps('', $rule, '');
        self::assertMaps('2026-12-06T09:30:00-03:00', $rule, '2026-12-06T09:30:00-03:00', ['output' => 'string']);
    }

    #[Test]
    public function aTimestampIsAnInstantInTheTimeZone(): void
    {
        $rule = new DateTimeConvertRule();
        $date = $rule->map(1_765_000_000, self::context());
        $local = $rule->map(0, self::context(['output' => 'object', 'timezone' => 'America/Fortaleza']));

        self::assertInstanceOf(DateTimeImmutable::class, $date);
        self::assertSame('2025-12-06T05:46:40+00:00', $date->format(DateTimeInterface::ATOM));
        self::assertInstanceOf(DateTimeImmutable::class, $local);
        self::assertSame('1969-12-31T21:00:00-03:00', $local->format(DateTimeInterface::ATOM));
        self::assertMaps('06/12/2025', $rule, 1_765_000_000, ['format' => 'd/m/Y', 'output' => 'string']);
    }

    #[Test]
    public function objectOutputKeepsADateAsAnImmutableDate(): void
    {
        $rule = new DateTimeConvertRule();
        $mutable = new DateTime('2026-12-06T09:30:00-03:00');
        $immutable = $rule->map($mutable, self::context(['output' => 'object']));
        $moved = $rule->map($mutable, self::context(['output' => 'object', 'timezone' => 'UTC']));

        self::assertInstanceOf(DateTimeImmutable::class, $immutable);
        self::assertSame('2026-12-06T09:30:00-03:00', $immutable->format(DateTimeInterface::ATOM));
        self::assertInstanceOf(DateTimeImmutable::class, $moved);
        self::assertSame('2026-12-06T12:30:00+00:00', $moved->format(DateTimeInterface::ATOM));
    }

    #[Test]
    public function otherValuesAreNotDates(): void
    {
        $rule = new DateTimeConvertRule();

        self::assertMaps(null, $rule, null);
        self::assertMaps(1.5, $rule, 1.5);
        self::assertMaps(['2026-12-06'], $rule, ['2026-12-06']);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aWrongFormatOutputOrTimeZoneIsRefused(): void
    {
        $rule = new DateTimeConvertRule();

        self::assertRefused($rule, ['format' => ''], MapperCode::InvalidRuleParameter, 'must be a non-empty string, an empty string given.');
        // The rejected value stays out of the message (E-047; ADR-008).
        self::assertRefused($rule, ['output' => 'array'], MapperCode::InvalidRuleParameter, 'must be "auto", "string" or "object".');
        self::assertRefused($rule, ['timezone' => 'Mars/Olympus'], MapperCode::InvalidRuleParameter, 'must be a time zone identifier.');
        self::assertRefused($rule, ['timezone' => ''], MapperCode::InvalidRuleParameter, 'must be a non-empty string, an empty string given.');
    }

    /**
     * @return iterable<string, array{mixed, mixed, array<string, mixed>}>
     */
    public static function enums(): iterable
    {
        yield 'a backed case to its value' => [Status::Blocked, 'blocked', []];
        yield 'an int-backed case to its value' => [Level::High, 2, []];
        yield 'a pure case to its name' => [Suit::Spades, 'Spades', []];
        yield 'a case of another enum still writes' => [Level::Low, 1, ['enum_class' => Status::class]];
        yield 'a value to its case' => ['active', Status::Active, ['enum_class' => Status::class]];
        yield 'an int to its case' => [2, Level::High, ['enum_class' => Level::class]];
        yield 'a name to a pure case' => ['Hearts', Suit::Hearts, ['enum_class' => Suit::class]];
        yield 'a numeric string does not match an int case' => ['2', '2', ['enum_class' => Level::class]];
        yield 'an unknown value' => ['deleted', 'deleted', ['enum_class' => Status::class]];
        yield 'a value without an enum class' => ['active', 'active', []];
        yield 'an array' => [['active'], ['active'], ['enum_class' => Status::class]];
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[Test]
    #[DataProvider('enums')]
    public function enumConvertWritesCasesAndReadsThemExactly(mixed $value, mixed $expected, array $parameters): void
    {
        self::assertMaps($expected, new EnumConvertRule(), $value, $parameters);
    }

    #[Test]
    #[Group('fail-closed')]
    public function enumConvertRefusesAClassThatIsNotAnEnum(): void
    {
        self::assertRefused(new EnumConvertRule(), ['enum_class' => stdClass::class], MapperCode::InvalidRuleParameter, 'must be the name of an enum.', value: Status::Active);
        self::assertRefused(new EnumConvertRule(), ['enum_class' => 1], MapperCode::InvalidRuleParameter, 'must be a string, int given.', value: 'active');
        self::assertSame('object.enum_convert', (new EnumConvertRule())->name());
    }

    #[Test]
    public function nestedMapWalksArraysAndPublicProperties(): void
    {
        $rule = new NestedMapRule();
        $customer = new stdClass();
        $customer->address = new Address(city: 'Crato');
        $customer->tags = ['first' => ['name' => 'vip']];

        self::assertMaps('Crato', $rule, ['address' => ['city' => 'Crato']], ['path' => 'address.city']);
        self::assertMaps('Crato', $rule, $customer, ['path' => 'address.city']);
        self::assertMaps('vip', $rule, $customer, ['path' => 'tags.first.name']);
        self::assertMaps(null, $rule, $customer, ['path' => 'address.zip']);
        self::assertMaps(null, $rule, ['a' => 1], ['path' => 'b']);
        self::assertMaps('kept', $rule, 'kept', ['path' => 'a']);
        self::assertMaps(null, $rule, null, ['path' => 'a']);
        self::assertSame('object.nested_map', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function nestedMapNeedsAPath(): void
    {
        self::assertRefused(new NestedMapRule(), [], MapperCode::MissingRuleParameter, 'needs the parameter "path".');
        self::assertRefused(new NestedMapRule(), ['path' => ''], MapperCode::InvalidRuleParameter, 'must be a non-empty string, an empty string given.');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aDateWithANulByteIsLeftAsItIs(): void
    {
        foreach (["\0", "28/11/2026\0", "\x0028/11/2026"] as $hostile) {
            self::assertMaps($hostile, new DateTimeConvertRule(), $hostile, ['format' => 'd/m/Y']);
        }
    }
}

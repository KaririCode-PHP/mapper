<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core;

use ArrayObject;
use KaririCode\Mapper\Core\PropertyType;
use KaririCode\Mapper\Tests\Support\Address;
use KaririCode\Mapper\Tests\Support\Level;
use KaririCode\Mapper\Tests\Support\Status;
use KaririCode\Mapper\Tests\Support\Typed;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use stdClass;

// ── Unit: PropertyTypeTest ───────────────────────────────────────────
// Values checked against property types as strict_types would.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(PropertyType::class)]
final class PropertyTypeTest extends TestCase
{
    /**
     * @return iterable<string, array{string, mixed, bool}>
     */
    public static function values(): iterable
    {
        yield 'int takes an int' => ['int', 41, true];
        yield 'int refuses a numeric string' => ['int', '41', false];
        yield 'int refuses a float' => ['int', 41.0, false];
        yield 'int refuses null' => ['int', null, false];
        yield 'float takes a float' => ['float', 1.5, true];
        yield 'float takes an int' => ['float', 2, true];
        yield 'float refuses a numeric string' => ['float', '1.5', false];
        yield 'string takes a string' => ['string', 'x', true];
        yield 'string refuses an int' => ['string', 1, false];
        yield 'bool takes a bool' => ['bool', false, true];
        yield 'bool refuses "false"' => ['bool', 'false', false];
        yield 'bool refuses 0' => ['bool', 0, false];
        yield 'true takes true' => ['true', true, true];
        yield 'true refuses false' => ['true', false, false];
        yield 'false takes false' => ['false', false, true];
        yield 'false refuses true' => ['false', true, false];
        yield 'array takes an array' => ['array', [1], true];
        yield 'array refuses a string' => ['array', 'x', false];
        yield 'iterable takes an array' => ['iterable', [], true];
        yield 'iterable takes a traversable' => ['iterable', new ArrayObject(), true];
        yield 'iterable refuses a string' => ['iterable', 'x', false];
        yield 'object takes an object' => ['object', new stdClass(), true];
        yield 'object takes null when nullable' => ['object', null, true];
        yield 'object refuses an array' => ['object', [], false];
        yield 'mixed takes anything' => ['mixed', ['x'], true];
        yield 'mixed takes null' => ['mixed', null, true];
        yield 'nullable int takes null' => ['nullable', null, true];
        yield 'nullable int takes an int' => ['nullable', 3, true];
        yield 'nullable int refuses a string' => ['nullable', '3', false];
        yield 'null takes null' => ['null', null, true];
        yield 'null refuses a value' => ['null', 0, false];
        yield 'a union takes a member' => ['union', 'x', true];
        yield 'a union takes its other member' => ['union', 5, true];
        yield 'a union refuses the rest' => ['union', 1.5, false];
        yield 'a class takes an instance' => ['address', new Address('Rua A'), true];
        yield 'a class refuses an array' => ['address', ['city' => 'x'], false];
        yield 'self takes an instance' => ['self', new Typed(), true];
        yield 'self refuses another class' => ['self', new stdClass(), false];
        yield 'parent takes an instance' => ['parent', new Typed(), true];
        yield 'parent refuses another class' => ['parent', new stdClass(), false];
        yield 'an intersection takes an object of both' => ['dnf', new ArrayObject(), true];
        yield 'an intersection refuses an object of one' => ['dnf', new class implements \Countable {
            public function count(): int
            {
                return 0;
            }
        }, false];
        yield 'an intersection refuses a scalar' => ['dnf', 'x', false];
        yield 'an untyped property takes anything' => ['untyped', [1, 'x'], true];
        yield 'a set hook\'s type decides' => ['hooked', '7', true];
        yield 'a set hook\'s type still refuses' => ['hooked', 1.5, false];
        yield 'an enum takes its case' => ['status', Status::Blocked, true];
        yield 'an enum refuses the value of a case' => ['status', 'blocked', false];
        yield 'an enum refuses another enum\'s case' => ['status', Level::High, false];
        yield 'an int-backed enum refuses the value of a case' => ['level', 2, false];
        yield 'an enum refuses an array' => ['status', ['blocked'], false];
    }

    #[Test]
    #[DataProvider('values')]
    public function valuesFitOnlyWhereStrictTypesWouldAccept(string $property, mixed $value, bool $fits): void
    {
        self::assertSame($fits, PropertyType::fits(new ReflectionProperty(Typed::class, $property), $value));
    }
}

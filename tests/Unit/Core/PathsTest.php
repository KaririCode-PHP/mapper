<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core;

use KaririCode\Mapper\Core\PublicProperty;
use KaririCode\Mapper\Core\SourcePath;
use KaririCode\Mapper\Tests\Support\Address;
use KaririCode\Mapper\Tests\Support\CustomerView;
use KaririCode\Mapper\Tests\Support\Profile;
use KaririCode\Mapper\Tests\Support\Visibility;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use stdClass;

// ── Unit: PathsTest ──────────────────────────────────────────────────
// Source paths through arrays and public state, and what is public.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(SourcePath::class)]
#[CoversClass(PublicProperty::class)]
final class PathsTest extends TestCase
{
    #[Test]
    public function pathsWalkArraysAndPublicPropertiesAndTellMissingFromNull(): void
    {
        $profile = new Profile();
        $profile->address = new Address(city: 'Crato');
        $decoded = new stdClass();
        $decoded->{'a.b'} = 'dotted property';
        $decoded->list = [10, 20];
        $data = ['profile' => $profile, 'decoded' => $decoded, 'a.b' => 'literal', 'a' => ['b' => 'nested'], 'nick' => null, 7 => 'seven'];

        self::assertSame([true, 'Crato'], SourcePath::find($data, 'profile.address.city'));
        self::assertSame([true, 'WALMIR'], SourcePath::find($data, 'profile.display'));
        self::assertSame([true, 'literal'], SourcePath::find($data, 'a.b'));
        self::assertSame([true, null], SourcePath::find(['a.b' => null, 'a' => ['b' => 'nested']], 'a.b'), 'a flat key holding null still wins');
        self::assertSame([true, 0], SourcePath::find(['a.b' => 0, 'a' => ['b' => 'nested']], 'a.b'));
        self::assertSame([true, 'dotted property'], SourcePath::find($decoded, 'a.b'), 'a whole path is matched first, on an object too');
        self::assertSame([false, null], SourcePath::find($data, 'decoded.a.b'), 'below the root, dots separate segments');
        self::assertSame([true, 20], SourcePath::find($data, 'decoded.list.1'));
        self::assertSame([true, null], SourcePath::find($data, 'nick'));
        self::assertSame([true, 'seven'], SourcePath::find($data, '7'));
        self::assertSame([false, null], SourcePath::find($data, 'missing'));
        self::assertSame([false, null], SourcePath::find($data, 'nick.inner'));
        self::assertSame([false, null], SourcePath::find($data, 'profile.token'), 'private');
        self::assertSame([false, null], SourcePath::find($data, 'profile.note'), 'protected');
        self::assertSame([false, null], SourcePath::find($data, 'profile.pending'), 'uninitialized');
        self::assertSame([false, null], SourcePath::find($data, 'profile.alias'), 'write-only');
        self::assertSame([false, null], SourcePath::find($data, 'profile.kind'), 'static');
        self::assertSame([false, null], SourcePath::find($data, 'profile.address.zip'));
        self::assertSame([false, null], SourcePath::find('text', 'a'));
        self::assertSame([true, 'Crato'], SourcePath::find($profile->address, 'city'));
    }

    #[Test]
    public function publicValuesAreReadAsClientCodeWouldReadThem(): void
    {
        $decoded = new stdClass();
        $decoded->name = 'Ana';

        self::assertSame(['first' => 'Walmir', 'display' => 'WALMIR', 'address' => null], PublicProperty::values(new Profile()));
        self::assertSame(['display' => 'WALMIR'], PublicProperty::values(object: new Profile(), except: ['first' => true, 'address' => 1]));
        self::assertSame(['name' => 'Ana'], PublicProperty::values($decoded));
        self::assertSame([true, 'Ana'], PublicProperty::read($decoded, 'name'));
        self::assertSame([false, null], PublicProperty::read($decoded, 'other'));
    }

    /**
     * @return iterable<string, array{class-string, string, bool}>
     */
    public static function settable(): iterable
    {
        yield 'a public property' => [Profile::class, 'first', true];
        yield 'a property with a set hook' => [Profile::class, 'alias', true];
        yield 'a virtual property without a set hook' => [Profile::class, 'display', false];
        yield 'an uninitialized public property' => [Profile::class, 'pending', true];
        yield 'a static property' => [Profile::class, 'kind', false];
        yield 'a protected property' => [Profile::class, 'note', false];
        yield 'a private property' => [Profile::class, 'token', false];
        yield 'a public readonly property' => [CustomerView::class, 'role', false];
        yield 'a public private(set) property' => [Visibility::class, 'privateSet', false];
        yield 'a public protected(set) property' => [Visibility::class, 'protectedSet', false];
    }

    /**
     * @param class-string $class
     */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('settable')]
    public function onlyPropertiesClientCodeCouldAssignAreSettable(string $class, string $property, bool $settable): void
    {
        self::assertSame($settable, PublicProperty::settable(new ReflectionProperty($class, $property)));
    }

    #[Test]
    #[Group('fail-closed')]
    public function pathsNeverReachWhatClientCodeCannotRead(): void
    {
        foreach (['token', 'note', 'pending', 'alias', 'kind'] as $closed) {
            self::assertSame([false, null], SourcePath::find(new Profile(), $closed), $closed);
            self::assertSame([false, null], PublicProperty::read(new Profile(), $closed), $closed);
        }
    }
}

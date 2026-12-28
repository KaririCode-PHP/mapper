<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core\Rule;

use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\SourcePath;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Core\Rule\Collection\FilterCollectionRule;
use KaririCode\Mapper\Core\Rule\Collection\FlattenCollectionRule;
use KaririCode\Mapper\Core\Rule\Collection\MapEachRule;
use KaririCode\Mapper\Tests\Support\Address;
use KaririCode\Mapper\Tests\Support\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

// ── Unit: CollectionRulesTest ────────────────────────────────────────
// map_each, flatten_collection and filter_collection, without lost items.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(MapEachRule::class)]
#[CoversClass(FlattenCollectionRule::class)]
#[CoversClass(FilterCollectionRule::class)]
#[CoversClass(RuleParameters::class)]
#[CoversClass(SourcePath::class)]
final class CollectionRulesTest extends RuleTestCase
{
    #[Test]
    public function mapEachTakesOneFieldOfEachRecord(): void
    {
        $rule = new MapEachRule();
        $tags = ['a' => ['name' => 'vip'], 'b' => ['label' => 'x'], 'c' => new Address(city: 'Crato'), 'd' => 'plain', 'e' => ['meta' => ['name' => 'deep']]];

        self::assertMaps(['a' => 'vip', 'b' => null, 'c' => null, 'd' => 'plain', 'e' => null], $rule, $tags, ['field' => 'name']);
        self::assertMaps(['a' => null, 'b' => null, 'c' => 'Crato', 'd' => 'plain', 'e' => null], $rule, $tags, ['field' => 'city']);
        self::assertMaps(['a' => null, 'b' => null, 'c' => null, 'd' => 'plain', 'e' => 'deep'], $rule, $tags, ['field' => 'meta.name']);
        self::assertMaps([], $rule, [], ['field' => 'name']);
        self::assertMaps('kept', $rule, 'kept', ['field' => 'name']);
        self::assertSame('collection.map_each', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function mapEachNeedsAField(): void
    {
        self::assertRefused(new MapEachRule(), [], MapperCode::MissingRuleParameter, 'needs the parameter "field".', value: []);
        self::assertRefused(new MapEachRule(), ['field' => ''], MapperCode::InvalidRuleParameter, 'must be a non-empty string, an empty string given.', value: []);
    }

    #[Test]
    public function flattenLiftsNestedItemsWithoutLosingAny(): void
    {
        $rule = new FlattenCollectionRule();
        $nested = [[1, 2], 'x' => [3, [4, [5]]], 6];

        self::assertMaps([1, 2, 3, [4, [5]], 6], $rule, $nested);
        self::assertMaps([1, 2, 3, 4, [5], 6], $rule, $nested, ['depth' => 2]);
        self::assertMaps([1, 2, 3, 4, 5, 6], $rule, $nested, ['depth' => 3]);
        self::assertMaps([1, 2], $rule, [['a' => 1], ['a' => 2]], ['depth' => 1]);
        self::assertMaps([], $rule, [[], []]);
        self::assertMaps(['a', 'b'], $rule, ['k' => 'a', 'l' => 'b']);
        self::assertMaps('kept', $rule, 'kept');
        self::assertSame('collection.flatten', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function flattenRefusesADepthBelowOne(): void
    {
        self::assertRefused(new FlattenCollectionRule(), ['depth' => 0], MapperCode::InvalidRuleParameter, 'must be an integer of 1 or more.', value: []);
        self::assertRefused(new FlattenCollectionRule(), ['depth' => '2'], MapperCode::InvalidRuleParameter, 'must be an integer, string given.', value: []);
    }

    #[Test]
    public function filterDropsNullAndOnRequestEmptyItems(): void
    {
        $rule = new FilterCollectionRule();

        self::assertMaps(['a', '', false, 0, '0', []], $rule, ['a', null, '', false, 0, '0', [], null]);
        self::assertMaps(['a', false, 0, '0', []], $rule, ['a', null, '', false, 0, '0', []], ['remove_empty' => true]);
        self::assertMaps(['a', null, false], $rule, ['a', null, '', false], ['remove_null' => false, 'remove_empty' => true]);
        self::assertMaps(['a', null, ''], $rule, ['a', null, ''], ['remove_null' => false]);
        self::assertMaps(['x' => 'a', 'z' => 'c'], $rule, ['x' => 'a', 'y' => null, 'z' => 'c']);
        self::assertMaps([2 => 'c'], $rule, [1 => null, 2 => 'c']);
        self::assertMaps('kept', $rule, 'kept');
        self::assertSame('collection.filter', $rule->name());
    }

    #[Test]
    public function filterTakesBooleanSwitches(): void
    {
        self::assertRefused(new FilterCollectionRule(), ['remove_null' => 1], MapperCode::InvalidRuleParameter, 'must be a boolean, int given.', value: []);
        self::assertRefused(new FilterCollectionRule(), ['remove_empty' => 'yes'], MapperCode::InvalidRuleParameter, 'must be a boolean, string given.', value: []);
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core\Rule;

use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\SourcePath;
use KaririCode\Mapper\Core\Text;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Core\Rule\Value\CoalesceRule;
use KaririCode\Mapper\Core\Rule\Value\ConcatRule;
use KaririCode\Mapper\Core\Rule\Value\DefaultValueRule;
use KaririCode\Mapper\Core\Rule\Value\SplitRule;
use KaririCode\Mapper\Tests\Support\Address;
use KaririCode\Mapper\Tests\Support\Label;
use KaririCode\Mapper\Tests\Support\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

// ── Unit: ValueRulesTest ─────────────────────────────────────────────
// default_value, concat, split and coalesce, with other source fields.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(DefaultValueRule::class)]
#[CoversClass(ConcatRule::class)]
#[CoversClass(SplitRule::class)]
#[CoversClass(CoalesceRule::class)]
#[CoversClass(RuleParameters::class)]
#[CoversClass(SourcePath::class)]
#[CoversClass(Text::class)]
final class ValueRulesTest extends RuleTestCase
{
    #[Test]
    public function defaultValueReplacesNullAndOnRequestTheEmptyString(): void
    {
        $rule = new DefaultValueRule();

        self::assertMaps('member', $rule, null, ['default' => 'member']);
        self::assertMaps('', $rule, '', ['default' => 'member']);
        self::assertMaps('member', $rule, '', ['default' => 'member', 'treat_empty' => true]);
        self::assertMaps(0, $rule, 0, ['default' => 'member', 'treat_empty' => true]);
        self::assertMaps([], $rule, [], ['default' => 'member', 'treat_empty' => true]);
        self::assertMaps(['x'], $rule, null, ['default' => ['x']]);
        self::assertMaps(null, $rule, null, ['default' => null]);
        self::assertSame('value.default', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function defaultValueNeedsADefault(): void
    {
        self::assertRefused(new DefaultValueRule(), [], MapperCode::MissingRuleParameter, 'needs the parameter "default".');
        self::assertRefused(new DefaultValueRule(), ['default' => 1, 'treat_empty' => 'yes'], MapperCode::InvalidRuleParameter, 'must be a boolean, string given.');
    }

    #[Test]
    public function concatJoinsTheValueWithOtherSourceFields(): void
    {
        $rule = new ConcatRule();
        $source = ['last' => 'Silva', 'middle' => null, 'empty' => '', 'age' => 41, 'score' => 9.5, 'label' => new Label('KC'), 'address' => new Address(city: 'Crato')];

        self::assertMaps('Walmir Silva', $rule, 'Walmir', ['fields' => ['last']], $source);
        self::assertMaps('Walmir Silva', $rule, 'Walmir', ['fields' => ['middle', 'missing', 'empty', 'last']], $source);
        self::assertMaps('Walmir, 41, 9.5, KC, Crato', $rule, 'Walmir', ['fields' => ['age', 'score', 'label', 'address.city'], 'separator' => ', '], $source);
        self::assertMaps('Silva', $rule, null, ['fields' => ['last']], $source);
        self::assertMaps('', $rule, '', ['fields' => ['missing']], $source);
        self::assertMaps('WalmirSilva', $rule, 'Walmir', ['fields' => ['last'], 'separator' => ''], $source);
        self::assertSame('value.concat', $rule->name());
    }

    #[Test]
    public function concatLeavesTheValueWhenAPartHasNoText(): void
    {
        $rule = new ConcatRule();
        $source = ['tags' => ['a'], 'paid' => true, 'last' => 'Silva'];

        self::assertMaps('Walmir', $rule, 'Walmir', ['fields' => ['last', 'tags']], $source);
        self::assertMaps('Walmir', $rule, 'Walmir', ['fields' => ['paid']], $source);
        self::assertMaps(['a'], $rule, ['a'], ['fields' => ['last']], $source);
    }

    #[Test]
    #[Group('fail-closed')]
    public function concatNeedsAListOfFieldNames(): void
    {
        self::assertRefused(new ConcatRule(), [], MapperCode::MissingRuleParameter, 'needs the parameter "fields".');
        self::assertRefused(new ConcatRule(), ['fields' => 'last'], MapperCode::InvalidRuleParameter, 'must be an array, string given.');
        self::assertRefused(new ConcatRule(), ['fields' => ['a' => 'last']], MapperCode::InvalidRuleParameter, 'must be a list of field names, a map given.');
        self::assertRefused(new ConcatRule(), ['fields' => ['last', 1]], MapperCode::InvalidRuleParameter, 'must be a list of field names, a list holding int given.');
        self::assertRefused(new ConcatRule(), ['fields' => ['']], MapperCode::InvalidRuleParameter, 'must be a list of field names, a list holding string given.');
        self::assertRefused(new ConcatRule(), ['fields' => ['last'], 'separator' => 1], MapperCode::InvalidRuleParameter, 'must be a string, int given.');
    }

    #[Test]
    public function splitGivesThePartsOrOnePart(): void
    {
        $rule = new SplitRule();

        self::assertMaps(['a', 'b', 'c'], $rule, 'a, b ,c');
        self::assertMaps(['Walmir', 'Silva'], $rule, 'Walmir Silva', ['separator' => ' ']);
        self::assertMaps('Walmir', $rule, 'Walmir Silva', ['separator' => ' ', 'index' => 0]);
        self::assertMaps('Silva', $rule, 'Walmir Silva', ['separator' => ' ', 'index' => 1]);
        self::assertMaps(null, $rule, 'Walmir Silva', ['separator' => ' ', 'index' => 2]);
        self::assertMaps([''], $rule, '');
        self::assertMaps(42, $rule, 42);
        self::assertMaps(null, $rule, null, ['index' => 0]);
        self::assertSame('value.split', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function splitRefusesAnEmptySeparatorOrANegativeIndex(): void
    {
        self::assertRefused(new SplitRule(), ['separator' => ''], MapperCode::InvalidRuleParameter, 'must be a non-empty string, an empty string given.');
        self::assertRefused(new SplitRule(), ['index' => -1], MapperCode::InvalidRuleParameter, 'must be an integer of 0 or more.');
        self::assertRefused(new SplitRule(), ['index' => '0'], MapperCode::InvalidRuleParameter, 'must be an integer, string given.');
    }

    #[Test]
    public function coalesceFallsBackToTheFirstSourceFieldThatIsNotNull(): void
    {
        $rule = new CoalesceRule();
        $source = ['nickname' => null, 'display' => null, 'email' => 'w@k.org', 'zero' => 0, 'address' => new Address(city: 'Crato')];

        self::assertMaps('w@k.org', $rule, null, ['fallback_fields' => ['display', 'missing', 'email']], $source);
        self::assertMaps('own', $rule, 'own', ['fallback_fields' => ['email']], $source);
        self::assertMaps(false, $rule, false, ['fallback_fields' => ['email']], $source);
        self::assertMaps(0, $rule, null, ['fallback_fields' => ['zero', 'email']], $source);
        self::assertMaps('Crato', $rule, null, ['fallback_fields' => ['address.city']], $source);
        self::assertMaps(null, $rule, null, ['fallback_fields' => ['display', 'missing']], $source);
        self::assertMaps(null, $rule, null, ['fallback_fields' => []], $source);
        self::assertSame('value.coalesce', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function coalesceNeedsAListOfFieldNames(): void
    {
        self::assertRefused(new CoalesceRule(), [], MapperCode::MissingRuleParameter, 'needs the parameter "fallback_fields".', value: 'set');
        self::assertRefused(new CoalesceRule(), ['fallback_fields' => [null]], MapperCode::InvalidRuleParameter, 'a list holding null given.', value: 'set');
    }
}

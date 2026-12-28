<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core\Rule;

use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\Words;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Core\Rule\Format\CamelToSnakeRule;
use KaririCode\Mapper\Core\Rule\Format\PrefixRule;
use KaririCode\Mapper\Core\Rule\Format\SnakeToCamelRule;
use KaririCode\Mapper\Tests\Support\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

// ── Unit: FormatRulesTest ────────────────────────────────────────────
// snake_to_camel, camel_to_snake and prefix.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(SnakeToCamelRule::class)]
#[CoversClass(CamelToSnakeRule::class)]
#[CoversClass(PrefixRule::class)]
#[CoversClass(Words::class)]
#[CoversClass(RuleParameters::class)]
final class FormatRulesTest extends RuleTestCase
{
    /**
     * @return iterable<string, array{mixed, mixed, mixed}>
     */
    public static function cases(): iterable
    {
        yield 'snake case' => ['user_name', 'userName', 'user_name'];
        yield 'camel case' => ['userName', 'userName', 'user_name'];
        yield 'pascal case' => ['UserName', 'userName', 'user_name'];
        yield 'an acronym' => ['HTTPServer', 'httpServer', 'http_server'];
        yield 'words' => ['User Name', 'userName', 'user_name'];
        yield 'kebab case' => ['user-name', 'userName', 'user_name'];
        yield 'digits stay with their word' => ['address_line2', 'addressLine2', 'address_line2'];
        yield 'accents' => ['São_paulo', 'sãoPaulo', 'são_paulo'];
        yield 'capitals' => ['USER_ID', 'userId', 'user_id'];
        yield 'accented capitals' => ['ÁREA_ÚTIL', 'áreaÚtil', 'área_útil'];
        yield 'one word' => ['name', 'name', 'name'];
        yield 'no words' => ['__', '__', '__'];
        yield 'the empty string' => ['', '', ''];
        yield 'not a string' => [42, 42, 42];
    }

    #[Test]
    #[DataProvider('cases')]
    public function caseRulesRewriteTheWordsOfAString(mixed $value, mixed $camel, mixed $snake): void
    {
        self::assertMaps($camel, new SnakeToCamelRule(), $value);
        self::assertMaps($snake, new CamelToSnakeRule(), $value);
    }

    #[Test]
    public function prefixAddsOrStripsAPrefix(): void
    {
        $rule = new PrefixRule();

        self::assertMaps('KC-42', $rule, '42', ['prefix' => 'KC-']);
        self::assertMaps('KC-KC-42', $rule, 'KC-42', ['prefix' => 'KC-']);
        self::assertMaps('42', $rule, 'KC-42', ['prefix' => 'KC-', 'strip' => true]);
        self::assertMaps('', $rule, 'KC-', ['prefix' => 'KC-', 'strip' => true]);
        self::assertMaps('AB-42', $rule, 'AB-42', ['prefix' => 'KC-', 'strip' => true]);
        self::assertMaps('xKC-', $rule, 'xKC-', ['prefix' => 'KC-', 'strip' => true]);
        self::assertMaps(42, $rule, 42, ['prefix' => 'KC-']);
        self::assertSame(['format.snake_to_camel', 'format.camel_to_snake', 'format.prefix'], [(new SnakeToCamelRule())->name(), (new CamelToSnakeRule())->name(), $rule->name()]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function prefixNeedsANonEmptyPrefix(): void
    {
        self::assertRefused(new PrefixRule(), [], MapperCode::MissingRuleParameter, 'needs the parameter "prefix".');
        self::assertRefused(new PrefixRule(), ['prefix' => ''], MapperCode::InvalidRuleParameter, 'must be a non-empty string, an empty string given.');
        self::assertRefused(new PrefixRule(), ['prefix' => 'KC-', 'strip' => 1], MapperCode::InvalidRuleParameter, 'must be a boolean, int given.');
    }
}

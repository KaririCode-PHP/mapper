<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\RuleContext;
use KaririCode\Mapper\Exception\InvalidRuleException;
use KaririCode\Mapper\Exception\MapperCode;
use PHPUnit\Framework\TestCase;

// ── Support: RuleTestCase ────────────────────────────────────────────
// Runs a rule in a context of one field over a small source.
// ─────────────────────────────────────────────────────────────────────

abstract class RuleTestCase extends TestCase
{
    /**
     * @param array<string, mixed>    $parameters
     * @param array<array-key, mixed> $source
     */
    protected static function context(array $parameters = [], array $source = []): RuleContext
    {
        return new RuleContext(sourceData: $source, sourceField: 'from', targetField: 'field', parameters: $parameters);
    }

    /**
     * @param array<string, mixed>    $parameters
     * @param array<array-key, mixed> $source
     */
    protected static function assertMaps(mixed $expected, MappingRule $rule, mixed $value, array $parameters = [], array $source = []): void
    {
        self::assertSame($expected, $rule->map($value, self::context($parameters, $source)), 'map ' . get_debug_type($value));
    }

    /**
     * @param array<string, mixed> $parameters
     * @param non-empty-string     $ending     the end of the message
     */
    protected static function assertRefused(MappingRule $rule, array $parameters, MapperCode $code, string $ending, mixed $value = 'value'): void
    {
        try {
            $rule->map($value, self::context($parameters));
        } catch (InvalidRuleException $exception) {
            self::assertSame($code, $exception->errorCode);
            self::assertStringContainsString('field "field"', $exception->getMessage());
            self::assertStringEndsWith($ending, $exception->getMessage());

            return;
        }

        self::fail('The rule accepted a misconfiguration.');
    }
}

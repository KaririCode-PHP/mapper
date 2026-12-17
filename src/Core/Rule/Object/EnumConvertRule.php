<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Object;

use BackedEnum;
use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Exception\InvalidRuleException;
use UnitEnum;

// ── Rule: EnumConvertRule ────────────────────────────────────────────
// Enum cases to their values, and values to the cases of an enum.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes an enum case as its value (a backed enum) or its name (a pure
 * enum), whatever the parameters. With 'enum_class' (the name of an
 * enum), a value is read back as the case whose value or name equals it
 * exactly: "1" does not match the case 1 of an int-backed enum, so a
 * cast_int first reads form input. A value no case matches, and any
 * other value, is returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['status' => ['rules' => [['enum_convert', ['enum_class' => Status::class]]]]]
 *
 * References: ADR-005; SPEC-002 §3.
 *
 * @internal
 */
final readonly class EnumConvertRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $enum = $context->hasParameter('enum_class') ? self::enum($context) : null;

        if ($value instanceof UnitEnum) {
            return $value instanceof BackedEnum ? $value->value : $value->name;
        }

        foreach ($enum === null ? [] : $enum::cases() as $case) {
            if (($case instanceof BackedEnum ? $case->value : $case->name) === $value) {
                return $case;
            }
        }

        return $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'object.enum_convert';
    }

    /**
     * @return class-string<UnitEnum>
     */
    private static function enum(MappingContext $context): string
    {
        $class = $context->stringParameter('enum_class');

        return is_a(object_or_class: $class, class: UnitEnum::class, allow_string: true)
            ? $class
            : throw InvalidRuleException::invalidParameter(field: $context->targetField, parameter: 'enum_class', expected: 'the name of an enum');
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Object;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\DateValue;
use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Exception\InvalidRuleException;

// ── Rule: DateTimeConvertRule ────────────────────────────────────────
// Dates to text and text or timestamps to dates, in one format.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts between dates and their text in 'format' (a DateTime format,
 * DATE_ATOM unless set). 'output' picks the direction: "auto" (the
 * default) writes a date as text and reads text and Unix timestamps as a
 * DateTimeImmutable; "string" writes dates and timestamps as text and
 * leaves strings alone; "object" reads text and timestamps and turns a
 * DateTime into a DateTimeImmutable. Text is read strictly in the format
 * (no relative words such as "tomorrow", no 31 February, nothing after
 * the date); text that does not match is returned unchanged. A date
 * without an offset of its own, and a timestamp, are placed in
 * 'timezone' (UTC unless set); a date that has one keeps it, unless
 * 'timezone' is set, which converts it. Other values are returned
 * unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['birthDate' => ['rules' => [['datetime_convert', ['format' => 'd/m/Y', 'output' => 'object']]]]]
 *
 * References: PHP manual, DateTimeImmutable::createFromFormat(); ADR-005; SPEC-002 §3.
 *
 * @internal
 */
final readonly class DateTimeConvertRule implements MappingRule
{
    private const array OUTPUTS = ['auto', 'string', 'object'];

    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $format = RuleParameters::nonEmpty(context: $context, name: 'format', default: DateTimeInterface::ATOM);
        $output = self::output($context);
        $zone = DateValue::zone($context);

        return match (true) {
            $value instanceof DateTimeInterface => self::fromDate(date: self::placed(date: DateTimeImmutable::createFromInterface($value), zone: $zone, context: $context), format: $format, output: $output),
            is_string($value) && $output !== 'string' => DateValue::parse(value: $value, format: $format, zone: $zone) ?? $value,
            is_int($value) => self::fromDate(date: (new DateTimeImmutable('@' . $value))->setTimezone($zone), format: $format, output: $output === 'auto' ? 'object' : $output),
            default => $value,
        };
    }

    #[\Override]
    public function name(): string
    {
        return 'object.datetime_convert';
    }

    private static function output(MappingContext $context): string
    {
        $output = $context->stringParameter('output', 'auto');

        return in_array(needle: $output, haystack: self::OUTPUTS, strict: true)
            ? $output
            : throw InvalidRuleException::invalidParameter(field: $context->targetField, parameter: 'output', expected: '"auto", "string" or "object"', given: var_export($output, true));
    }

    private static function placed(DateTimeImmutable $date, DateTimeZone $zone, MappingContext $context): DateTimeImmutable
    {
        return $context->hasParameter('timezone') ? $date->setTimezone($zone) : $date;
    }

    private static function fromDate(DateTimeImmutable $date, string $format, string $output): DateTimeImmutable|string
    {
        return $output === 'object' ? $date : $date->format($format);
    }
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Exception\InvalidRuleException;

// ── Core: DateValue ──────────────────────────────────────────────────
// Parses dates strictly, and reads the time zone of a rule.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads a date written in a DateTime format, strictly: fields the format
 * does not name are zero instead of the current time, a date PHP would
 * otherwise move (31/02, hour 25) or one followed by other characters
 * is not a date, and the date is read in the given time zone unless it
 * names its own. It also reads the 'timezone' parameter (UTC unless set)
 * as a DateTimeZone.
 *
 * Preconditions: the format uses DateTimeImmutable::createFromFormat()
 * letters.
 *
 * Thread-safety: stateless; parse() reads the last parse errors right
 * after its own call.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     DateValue::parse(value: '31/02/2026', format: 'd/m/Y', zone: new DateTimeZone('UTC')); // null
 *
 * References: PHP manual, DateTimeImmutable::createFromFormat(); ADR-005; SPEC-002 §3.
 *
 * @api
 */
final class DateValue
{
    public static function parse(string $value, string $format, DateTimeZone $zone): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat(format: '!' . $format, datetime: $value, timezone: $zone);

        return $date !== false && DateTimeImmutable::getLastErrors() === false ? $date : null;
    }

    public static function zone(MappingContext $context): DateTimeZone
    {
        $timezone = RuleParameters::nonEmpty(context: $context, name: 'timezone', default: 'UTC');

        try {
            return new DateTimeZone($timezone);
        } catch (Exception) {
            throw InvalidRuleException::invalidParameter(field: $context->targetField, parameter: 'timezone', expected: 'a time zone identifier', given: var_export($timezone, true));
        }
    }
}

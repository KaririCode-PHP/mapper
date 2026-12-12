<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidAttributeException ─────────────────────────────
// #[Map] declarations that cannot be mapped as written (codes 3731–3734).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a mistake in the #[Map] declarations of two classes: arguments
 * that contradict each other, a pair of classes with nothing to map, a
 * source declaration that names a target property the target does not
 * open to writes, two declarations for one target property. Each message
 * names the classes and properties involved, never a value.
 *
 * Preconditions: built only through the named constructors; properties
 * are written as Class::$name.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw InvalidAttributeException::nothingToMap(source: SignUp::class, target: Customer::class);
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class InvalidAttributeException extends ConfigurationBase implements MapperException
{
    public static function invalidArguments(string $property, string $reason): self
    {
        return new self(MapperCode::InvalidAttribute, 'The #[Map] of ' . self::quote($property) . " is invalid: {$reason}.");
    }

    public static function nothingToMap(string $source, string $target): self
    {
        return new self(MapperCode::NothingToMap, 'Nothing maps from ' . self::quote($source) . ' to ' . self::quote($target) . ': no #[Map] declaration applies and no public property shares a name.');
    }

    public static function unwritableTarget(string $property, string $declaredBy): self
    {
        return new self(MapperCode::UnwritableTarget, self::quote($declaredBy) . ' maps to ' . self::quote($property) . ', which is not publicly settable and declares no #[Map] to receive it.');
    }

    public static function duplicateTarget(string $property): self
    {
        return new self(MapperCode::DuplicateTarget, 'More than one #[Map] declaration fills ' . self::quote($property) . '.');
    }
}

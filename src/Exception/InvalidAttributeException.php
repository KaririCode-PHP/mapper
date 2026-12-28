<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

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
 * ```php
 * use KaririCode\Mapper\Attribute\Map;
 * use KaririCode\Mapper\Core\MapDeclarations;
 * use KaririCode\Mapper\Exception\InvalidAttributeException;
 * use KaririCode\Mapper\Exception\MapperCode;
 *
 * $broken = new class {
 *     #[Map(source: 'name', target: 'fullName')]
 *     public string $name;
 * };
 *
 * try {
 *     MapDeclarations::of($broken);
 * } catch (InvalidAttributeException $e) {
 *     $refused = $e->errorCode;
 * }
 *
 * assert(isset($refused));
 * assert($refused === MapperCode::InvalidAttribute);
 * ```
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class InvalidAttributeException extends ConfigurationBase implements MapperException
{
    /** The property, as Class::$name, whose declaration is wrong or that cannot be filled. */
    public private(set) ?string $property = null;

    /** The source class of a mapping with nothing to map. */
    public private(set) ?string $source = null;

    /** The target class of a mapping with nothing to map. */
    public private(set) ?string $target = null;

    /** The property, as Class::$name, that declares a map to an unwritable target. */
    public private(set) ?string $declaredBy = null;

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-008).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function mapSetsSourceAndTarget(string $property): self
    {
        $invalid = new self(MapperCode::InvalidAttribute, 'The #[Map] of ' . self::quote($property) . ' is invalid: it sets both source and target; set target on a source property, source on a target property.');
        $invalid->property = $property;

        return $invalid;
    }

    public static function mapSourceEmpty(string $property): self
    {
        $invalid = new self(MapperCode::InvalidAttribute, 'The #[Map] of ' . self::quote($property) . ' is invalid: its source path is empty.');
        $invalid->property = $property;

        return $invalid;
    }

    public static function mapTargetEmpty(string $property): self
    {
        $invalid = new self(MapperCode::InvalidAttribute, 'The #[Map] of ' . self::quote($property) . ' is invalid: its target property is empty.');
        $invalid->property = $property;

        return $invalid;
    }

    public static function nothingToMap(string $source, string $target): self
    {
        $nothing = new self(MapperCode::NothingToMap, 'Nothing maps from ' . self::quote($source) . ' to ' . self::quote($target) . ': no #[Map] declaration applies and no public property shares a name.');
        $nothing->source = $source;
        $nothing->target = $target;

        return $nothing;
    }

    public static function unwritableTarget(string $property, string $declaredBy): self
    {
        $unwritable = new self(MapperCode::UnwritableTarget, self::quote($declaredBy) . ' maps to ' . self::quote($property) . ', which is not publicly settable and declares no #[Map] to receive it.');
        $unwritable->property = $property;
        $unwritable->declaredBy = $declaredBy;

        return $unwritable;
    }

    public static function duplicateTarget(string $property): self
    {
        $duplicate = new self(MapperCode::DuplicateTarget, 'More than one #[Map] declaration fills ' . self::quote($property) . '.');
        $duplicate->property = $property;

        return $duplicate;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use mapSetsSourceAndTarget(), mapSourceEmpty() or mapTargetEmpty() (Specification 4.8.1 §8.4; ADR-008).
     */
    public static function invalidArguments(string $property, string $reason): self
    {
        $invalid = new self(MapperCode::InvalidAttribute, 'The #[Map] of ' . self::quote($property) . " is invalid: {$reason}.");
        $invalid->property = $property;

        return $invalid;
    }
}

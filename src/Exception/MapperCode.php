<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

// ── Exception: MapperCode ────────────────────────────────────────────
// Every code this package throws, inside block MAP 3700–3799.
// ─────────────────────────────────────────────────────────────────────

/**
 * Names each failure the package can throw, inside the block
 * kariricode/exception's CODE-BLOCKS.md records for kariricode/mapper:
 * 3700–3719 rule definitions, field maps and the registry, 3720–3729
 * container bindings, 3730–3739 properties and #[Map] declarations,
 * 3740–3749 the integrations.
 *
 * ARFA 1.3 E-003: backed because getCode() reads the integer through
 * kariricode/exception's ErrorCode; the package declares no other enum.
 *
 * Preconditions: none; the cases are constants.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Exception\MapperCode;
 *
 * $code = MapperCode::UnknownRuleAlias;
 *
 * assert($code->value === 3702);
 * assert(MapperCode::prefix() === 'MAP');
 * ```
 *
 * References: ADR-004; kariricode/exception CODE-BLOCKS.md.
 *
 * @api
 */
enum MapperCode: int implements ErrorCode
{
    case DuplicateRuleAlias = 3701;
    case UnknownRuleAlias = 3702;
    case InvalidRuleDefinition = 3703;
    case MissingRuleParameter = 3704;
    case InvalidRuleParameter = 3705;
    case InvalidFieldMap = 3706;
    case InvalidBinding = 3720;
    case PropertyMismatch = 3730;
    case InvalidAttribute = 3731;
    case NothingToMap = 3732;
    case UnwritableTarget = 3733;
    case DuplicateTarget = 3734;
    case UnsupportedInput = 3740;

    #[\Override]
    public static function prefix(): string
    {
        return 'MAP';
    }

    #[\Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(3700, 3799);
    }
}

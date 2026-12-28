<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: MapperException ───────────────────────────────────────
// Marks every exception kariricode/mapper throws.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lets a caller catch whatever this package throws with one type, while
 * each concrete exception also belongs to one kariricode/contract family
 * (Configuration or Validation) through its kariricode/exception base.
 *
 * Preconditions: none.
 *
 * Thread-safety: implementations are exceptions, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\MapperEngine;
 * use KaririCode\Mapper\Exception\MapperCode;
 * use KaririCode\Mapper\Exception\MapperException;
 *
 * try {
 *     new MapperEngine()->map([], ['total' => ['rules' => ['unknown']]]);
 * } catch (MapperException $e) {
 *     $code = $e->errorCode;   // one catch covers every exception of the package
 * }
 *
 * assert(isset($code));
 * assert($code === MapperCode::UnknownRuleAlias);
 * ```
 *
 * References: ADR-004.
 *
 * @api
 */
interface MapperException extends Throwable
{
    public ErrorCode $errorCode { get; }
}

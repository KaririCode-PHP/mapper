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
 *     try {
 *         $mapper->map($request, new Customer());
 *     } catch (MapperException $e) {
 *         $code = $e->errorCode; // a MapperCode case
 *     }
 *
 * References: ADR-004.
 *
 * @api
 */
interface MapperException extends Throwable
{
    public ErrorCode $errorCode { get; }
}

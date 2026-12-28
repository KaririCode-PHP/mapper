<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Event;

use KaririCode\Mapper\Core\Result\MappingResult;

// ── Event: MappingCompletedEvent ─────────────────────────────────────
// Reports a finished mapping and how long it took.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives the observer the result of a mapping and its duration in
 * milliseconds, measured with the monotonic clock. The result holds the
 * source data and the mapped values: log field names and counts, not the
 * result itself, where the source may not go.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\MapperEngine;
 * use KaririCode\Mapper\Event\MappingCompletedEvent;
 *
 * $fields = 0;
 * $engine = new MapperEngine(observer: static function (object $event) use (&$fields): void {
 *     if ($event instanceof MappingCompletedEvent) {
 *         $fields = count($event->result->mapped);   // count, do not log the values
 *     }
 * });
 *
 * $engine->map(['sku' => 'A-1', 'quantity' => 2], ['sku' => 'sku', 'quantity' => 'quantity']);
 *
 * assert($fields === 2);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class MappingCompletedEvent
{
    public function __construct(
        public MappingResult $result,
        public float $durationMs,
    ) {}
}

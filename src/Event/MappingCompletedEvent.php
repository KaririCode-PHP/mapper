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
 *     $observer = static function (object $event) use ($metrics): void {
 *         if ($event instanceof MappingCompletedEvent) {
 *             $metrics->observe('mapping_ms', $event->durationMs);
 *         }
 *     };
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

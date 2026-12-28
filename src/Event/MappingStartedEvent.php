<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Event;

// ── Event: MappingStartedEvent ───────────────────────────────────────
// Announces a mapping before its first rule runs.
// ─────────────────────────────────────────────────────────────────────

/**
 * Tells the observer which target fields are about to be mapped, and
 * when (Unix time in seconds, with microseconds). It carries field names
 * only, never values. The engine sends it after the field maps passed
 * their checks, so a malformed map sends no event.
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
 * use KaririCode\Mapper\Event\MappingStartedEvent;
 *
 * $announced = [];
 * $engine = new MapperEngine(observer: static function (object $event) use (&$announced): void {
 *     if ($event instanceof MappingStartedEvent) {
 *         $announced = $event->fields;
 *     }
 * });
 *
 * $engine->map(['email' => 'ana@example.com'], ['contact' => 'email']);
 *
 * assert($announced === ['contact']);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class MappingStartedEvent
{
    /**
     * @param list<string> $fields the target fields of the field map, in order
     */
    public function __construct(
        public array $fields,
        public float $timestamp,
    ) {}
}

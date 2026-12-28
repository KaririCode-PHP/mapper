<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Configuration;

// ── Configuration: MapperConfiguration ───────────────────────────────
// What the engine records and whether a null may reach the target.
// ─────────────────────────────────────────────────────────────────────

/**
 * Sets whether a mapping keeps a record of its changes, and whether a null
 * of the source may replace a value the target has.
 * trackMappings turns the record of mappings on (the default) or off;
 * without it the result still holds the source and the mapped fields,
 * only the list of FieldMapping entries stays empty, which saves memory
 * on large inputs. allowNullOverwrite lets a null the source holds (or a
 * rule returns for a present field) reach the target; by default such a
 * field is left out, so the target keeps the value it had. A source
 * field that is missing never writes a null.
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
 * use KaririCode\Mapper\Configuration\MapperConfiguration;
 * use KaririCode\Mapper\Core\MapperEngine;
 *
 * $engine = new MapperEngine(configuration: new MapperConfiguration(allowNullOverwrite: true));
 *
 * $result = $engine->map(['coupon' => null], ['coupon' => 'coupon']);
 *
 * assert($result->mapped === ['coupon' => null]);   // by default the field is left out
 * ```
 *
 * References: ADR-002; SPEC-001 §8.
 *
 * @api
 */
final readonly class MapperConfiguration
{
    public function __construct(
        public bool $trackMappings = true,
        public bool $allowNullOverwrite = false,
    ) {}
}

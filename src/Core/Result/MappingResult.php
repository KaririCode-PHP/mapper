<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Result;

// ── Result: MappingResult ────────────────────────────────────────────
// The source, the fields mapped from it and the changes rules made.
// ─────────────────────────────────────────────────────────────────────

/**
 * Holds the source data as it came, the mapped fields keyed by target
 * name (written as the field map names them: a dotted target is one key),
 * and the changes the rules made, in order. mappedFields() and get()
 * read the mapped data itself; mappingsFor() and transformationCount()
 * read the record of changes, which is empty when tracking is off. A
 * target field the source could not fill is absent, not null, unless the
 * source held a null and the configuration allows writing it.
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
 *
 * $result = new MapperEngine()->map(
 *     ['age' => '30'],
 *     ['age' => ['rules' => ['cast_int']], 'city' => 'address.city'],
 * );
 *
 * assert($result->get('age') === 30);
 * assert(!$result->has('city'));   // the source could not fill it
 * assert($result->transformationCount() === 1);
 * ```
 *
 * References: ADR-002; SPEC-001 §6.
 *
 * @api
 */
final readonly class MappingResult
{
    /**
     * @param array<array-key, mixed>  $source
     * @param array<string, mixed>     $mapped
     * @param list<FieldMapping>       $mappings
     */
    public function __construct(
        public array $source,
        public array $mapped,
        public array $mappings = [],
    ) {}

    public function get(string $field): mixed
    {
        return $this->mapped[$field] ?? null;
    }

    public function has(string $field): bool
    {
        return array_key_exists($field, $this->mapped);
    }

    /**
     * @return list<string> the target fields written, in field map order
     */
    public function mappedFields(): array
    {
        return array_keys($this->mapped);
    }

    /**
     * @return list<FieldMapping>
     */
    public function mappingsFor(string $targetField): array
    {
        return array_values(array_filter($this->mappings, static fn(FieldMapping $mapping): bool => $mapping->targetField === $targetField));
    }

    public function transformationCount(): int
    {
        return count($this->mappings);
    }
}

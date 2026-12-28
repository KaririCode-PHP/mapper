<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Integration;

use KaririCode\Contract\Processor\Processor;
use KaririCode\Mapper\Core\MapperEngine;
use KaririCode\Mapper\Exception\UnsupportedInputException;

// ── Integration: MappingProcessor ────────────────────────────────────
// An array mapping step for kariricode/processor-pipeline and other contract consumers.
// ─────────────────────────────────────────────────────────────────────

/**
 * Maps an array of fields against a fixed field map behind the
 * kariricode/contract Processor port and returns the mapped fields: the
 * step that reshapes a decoded payload into the fields the next step
 * expects (renamed, cast, joined, defaulted).
 *
 * Preconditions: the input is an array of fields; anything else throws
 * UnsupportedInputException.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none beyond the engine's observer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\MapperEngine;
 * use KaririCode\Mapper\Integration\MappingProcessor;
 *
 * $step = new MappingProcessor(new MapperEngine(), [
 *     'customerId' => 'customer.id',
 *     'quantity' => ['rules' => ['cast_int']],
 * ]);
 *
 * $fields = $step->process(['customer' => ['id' => 7], 'quantity' => '2']);
 *
 * assert($fields === ['customerId' => 7, 'quantity' => 2]);
 * ```
 *
 * References: kariricode/contract Processor; ADR-006.
 *
 * @api
 */
final readonly class MappingProcessor implements Processor
{
    /**
     * @param array<array-key, mixed> $fieldMaps target field => source path, or [source?, rules?, default?]
     */
    public function __construct(
        private MapperEngine $engine,
        private array $fieldMaps,
    ) {}

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function process(mixed $input): array
    {
        if (!is_array($input)) {
            throw UnsupportedInputException::notAnArray(get_debug_type($input));
        }

        return $this->engine->map($input, $this->fieldMaps)->mapped;
    }
}

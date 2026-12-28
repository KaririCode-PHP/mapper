<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Exception;

use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException as ValidationBase;

// ── Exception: UnsupportedInputException ─────────────────────────────
// A processor received input of the wrong kind (code 3740).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports input a processor cannot map: MappingProcessor's field maps
 * name fields, so its input must be an array of them, and
 * ObjectMappingProcessor maps the properties of an object. The message
 * names the type received, never the value.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Mapper\Core\MapperEngine;
 * use KaririCode\Mapper\Exception\UnsupportedInputException;
 * use KaririCode\Mapper\Integration\MappingProcessor;
 *
 * $step = new MappingProcessor(new MapperEngine(), ['age' => ['rules' => ['cast_int']]]);
 *
 * try {
 *     $step->process('{"age": "30"}');   // decode it in an earlier step
 * } catch (UnsupportedInputException $e) {
 *     $type = $e->givenType;
 * }
 *
 * assert(isset($type));
 * assert($type === 'string');
 * ```
 *
 * References: ADR-004; kariricode/contract Processor.
 *
 * @api
 */
final class UnsupportedInputException extends ValidationBase implements MapperException
{
    /** The debug type of the input the processor cannot map. */
    public private(set) string $givenType = '';

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-008).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function notAnArray(string $type): self
    {
        $unsupported = new self(MapperCode::UnsupportedInput, "MappingProcessor expects an array of fields, {$type} given.");
        $unsupported->givenType = $type;

        return $unsupported;
    }

    public static function notAnObject(string $type): self
    {
        $unsupported = new self(MapperCode::UnsupportedInput, "ObjectMappingProcessor expects an object, {$type} given.");
        $unsupported->givenType = $type;

        return $unsupported;
    }
}

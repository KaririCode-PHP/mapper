<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Integration;

use KaririCode\Contract\Processor\Processor;
use KaririCode\Mapper\Core\AttributeMapper;
use KaririCode\Mapper\Exception\UnsupportedInputException;

// ── Integration: ObjectMappingProcessor ──────────────────────────────
// An object mapping step: a source object to a filled copy of a target.
// ─────────────────────────────────────────────────────────────────────

/**
 * Maps the object it receives into a copy of a fixed target behind the
 * kariricode/contract Processor port and returns the copy: the step
 * after validation, where a request DTO becomes an entity or a command.
 * The target is a prototype; each input gets its own copy and the
 * prototype never changes, so one processor serves every request.
 *
 * Preconditions: the input is an object; anything else throws
 * UnsupportedInputException.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none beyond AttributeMapper's.
 *
 * Example:
 *
 *     new Pipeline([new ValidationProcessor($validator), new ObjectMappingProcessor($mapper, new CreateCustomer())]);
 *
 * References: kariricode/contract Processor; ADR-003; ADR-006.
 *
 * @api
 */
final readonly class ObjectMappingProcessor implements Processor
{
    public function __construct(
        private AttributeMapper $mapper,
        private object $target,
    ) {}

    #[\Override]
    public function process(mixed $input): object
    {
        if (!is_object($input)) {
            throw UnsupportedInputException::notAnObject(get_debug_type($input));
        }

        return $this->mapper->map(source: $input, target: $this->target)->object;
    }
}

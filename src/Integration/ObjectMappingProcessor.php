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
 * ```php
 * use KaririCode\Contract\Inspection\PropertyAttributeHandler;
 * use KaririCode\Contract\Inspection\PropertyChangeApplier;
 * use KaririCode\Contract\Inspection\PropertyInspector;
 * use KaririCode\Mapper\Core\AttributeMapper;
 * use KaririCode\Mapper\Core\MapperEngine;
 * use KaririCode\Mapper\Integration\ObjectMappingProcessor;
 *
 * $inspector = new class implements PropertyInspector {
 *     // the source below declares no #[Map], so there is nothing to report
 *     public function inspect(object $object, string $attributeClass, PropertyAttributeHandler $handler): void {}
 * };
 *
 * $applier = new class implements PropertyChangeApplier {
 *     public function applyChanges(object $object, array $changes): object
 *     {
 *         $copy = clone $object;
 *         foreach ($changes as $property => $value) {
 *             $copy->$property = $value;
 *         }
 *
 *         return $copy;
 *     }
 * };
 *
 * $command = new class {
 *     public string $email = '';
 * };
 * $request = new class {
 *     public string $email = 'ana@example.com';
 * };
 *
 * $mapper = new AttributeMapper(new MapperEngine(), $inspector, $applier);
 * $filled = new ObjectMappingProcessor($mapper, $command)->process($request);
 *
 * assert($filled->email === 'ana@example.com' && $command->email === '');
 * ```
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

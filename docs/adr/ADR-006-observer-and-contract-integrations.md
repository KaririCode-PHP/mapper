# ADR-006: The Observer, the Contract Processor and ServiceProvider

## Status

Accepted — V3.1.0

## Date

2026-12-06

## Context

The 3.1 design's ADR-004 introduced the ARFA P5 observer: a closure that
receives a started and a completed event. Its `AttributeMapper` sent its
own pair around the engine's, so one object mapping sent four events,
and the engine's pair named the classes `"array"`. `ProcessorBridge`
returned `['data', 'mappings']` without implementing the contract
`Processor`; `MapperServiceProvider` built services through `create*()`
methods instead of registering them in a container.

### Prior Art

- kariricode/normalizer, kariricode/transformer and kariricode/serializer
  ADR-006: an optional observer closure, processors behind the contract
  `Processor`, a contract `ServiceProvider`.
- PSR-14: a dispatcher plugs in as `$dispatcher->dispatch(...)`.

## Decision

- `MapperEngine` takes an optional `?Closure $observer` and calls it
  twice per call: `MappingStartedEvent` (target fields, timestamp) after
  the field maps pass their checks, and `MappingCompletedEvent` (result,
  duration measured with `hrtime()`). Only the engine sends events, so
  an object mapping sends one pair. Observer exceptions propagate.
- `MappingProcessor` maps arrays with a fixed field map and
  `ObjectMappingProcessor` maps objects into copies of a fixed
  prototype, both behind the contract `Processor`; input of the wrong
  kind throws `UnsupportedInputException`.
- `MapperServiceProvider` implements the contract `ServiceProvider` and
  binds the registry, the engine and the `AttributeMapper` as
  singletons; a binding of the wrong type throws
  `ConfigurationException`.

## Consequences

### Positive

- Metrics and tracing plug in without a dependency; the events carry
  names and counts that can be logged.
- The mapper fits kariricode/processor-pipeline and any container of the
  contract.

### Negative

- The completed event holds the result, values included: listeners must
  not log it whole.

## Alternatives Considered

- **A PSR-14 dependency:** couples the package to one interface for an
  optional feature.
- **Events from `AttributeMapper` as well:** duplicates the engine's;
  the classes involved are known to the caller.

## References

- ARFA 1.3 P5; PSR-14.
- KaririCode Specification V4.3.3 §31.
- SPEC-001 §9, §10.

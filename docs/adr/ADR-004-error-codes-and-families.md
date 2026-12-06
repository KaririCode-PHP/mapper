# ADR-004: Error Codes MAP 3700–3799 on the Exception Families

## Status

Accepted — V3.1.0

## Date

2026-12-06

## Context

The 3.1 design threw two uncoded exceptions on SPL bases
(`InvalidRuleException` on `\InvalidArgumentException`,
`MappingException` on `\RuntimeException`), one of them never thrown,
plus PHP's own `TypeError`, `ValueError` and warnings from the rules.
Spec V4.3.3 §8.4 identifies a failure by its kariricode/contract family
and a numeric code that points to one component.

### Prior Art

- kariricode/exception 2.0 and its CODE-BLOCKS.md registry: one block of
  codes per component, a prefix, the family bases.
- kariricode/normalizer ADR-004: NRM 3600–3699, the block before this
  one.

## Decision

- The package claims MAP 3700–3799, the lowest free block of 100 after
  NRM (registry rule 3): 3700–3719 rule definitions, field maps and the
  registry, 3720–3729 container bindings, 3730–3739 properties and
  `#[Map]` declarations, 3740–3749 the integrations.
- `MapperCode` is the code table (backed, because `getCode()` reads the
  integer: ARFA 1.3 E-003). Every exception implements the marker
  `MapperException` and extends a kariricode/exception base:
  `InvalidRuleException`, `InvalidMappingException`,
  `InvalidAttributeException` and `ConfigurationException`
  (Configuration), `PropertyMismatchException` and
  `UnsupportedInputException` (Validation).
- Exceptions are built only through named constructors; messages start
  with `[MAP_<code>]`, quote identifiers through kariricode/exception and
  never contain values.

## Consequences

### Positive

- A failure is one family and one code, so the edge can map
  Configuration to a 500 and Validation to a 422.
- Misconfiguration (rules, field maps, declarations, bindings) is told
  apart from data that breaks a target's types.

### Negative

- The installed kariricode/exception 2.0.2 does not list the block yet;
  the conformance suite checks that it is free until a release does.

## Alternatives Considered

- **SPL exceptions:** no family, no code; the 3.1 design's state.
- **One exception per code:** more classes without more information
  than the code carries.

## References

- KaririCode Specification V4.3.3 §8.
- kariricode/exception CODE-BLOCKS.md; ADR-002 of that package.

# ADR-002: One Pipeline per Field: Missing, Null and Defaults

## Status

Accepted — V3.1.0

## Date

2026-12-06

## Context

In the 3.1 design a missing source field and a field holding null were
the same thing: both took the default, both reached the rules as null,
and with `allowNullOverwrite` both wrote a null. Mapping a target from a
source class that simply lacks a field would then null out the target's
property, and a non-nullable property would fail. The record of mappings
listed a field only when a rule changed it or when it had no rules, so a
field whose rules changed nothing was missing from `mappedFields()`.

### Prior Art

- The 3.1 design's ADR-002: rules run as a pipeline during mapping;
  null-handling rules (`coalesce`, `default_value`) must see a null
  before the field is dropped.
- kariricode/normalizer ADR-002: a value a rule cannot convert is
  returned unchanged; the record lists only changes.

## Decision

- For each target field the engine finds the value at the source path
  and records whether the path exists. The field map's `default`
  replaces a missing or null value before the rules run; a null default
  is no default.
- The rules run in order, each on the previous one's output, missing
  values included (as null), so `coalesce` and `default_value` can fill
  them.
- A field whose value ends up null is left out of the result, so a
  target keeps the value it had. With `allowNullOverwrite` a null is
  written when the source path exists (the source held null, or a rule
  returned null for a present value); a missing source never writes a
  null.
- `MappingResult::$mapped` holds the written fields, keyed by target, in
  field map order; `mappedFields()` reads it. With `trackMappings` (the
  default) every change a rule makes is a `FieldMapping` with both
  fields, the rule's name and the values before and after; rules that
  change nothing record nothing.

## Consequences

### Positive

- One source class can feed targets with fields it lacks without
  nulling them out.
- The result says exactly which fields were written, tracking or not.

### Negative

- Telling "missing" from "null" takes `hasSourceField()` inside a rule;
  the value alone does not say.

## Alternatives Considered

- **Skip rules for missing fields (as kariricode/normalizer does):**
  `coalesce` could then not fill a missing nickname from the e-mail,
  the main reason the rule exists.
- **Write nulls by default:** a sparse source would erase target values.

## References

- KaririCode Specification V4.3.3 §19.
- SPEC-001 §2, §6, §8.

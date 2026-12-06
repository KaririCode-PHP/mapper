# ADR-001: Rules behind a Registry, Field Maps Checked before the Data

## Status

Accepted — V3.1.0

## Date

2026-12-06

## Context

The 3.1 design (the component tarball of February 2026, revised in
September 2026) took a list of `['source', 'target', 'rules', 'default']`
shapes and resolved each rule when its field was reached; a missing key
in a shape was a PHP warning, a typo in an alias surfaced only when the
data reached that field, and rules cast their parameters where they used
them (`(int) $context->getParameter('depth', 1)`), so `'depth' => 'two'`
silently became 0. The design's ADR-002 (rule pipeline during mapping)
and ADR-003 (cross-field access) are kept in substance: rules run inside
the mapping, and they can read other source fields.

### Prior Art

- kariricode/validator, kariricode/sanitizer, kariricode/transformer and
  kariricode/normalizer ADR-001: rules behind a registry, definitions
  checked before the data, parameters read through typed readers.
- AutoMapper (.NET) and Symfony ObjectMapper: mapping configuration is
  validated before or at the first use, not per value.

## Decision

- Rules implement `MappingRule` (`map()`, `name()`) and are registered
  under aliases in a `RuleRegistry`; `InMemoryRuleRegistry::withDefaults()`
  registers the 17 built-in rules under the 3.1 aliases. An alias is
  registered once and is never empty.
- `MapperEngine::map(array $data, array $fieldMaps)` takes a field map
  keyed by target field. A definition is a source path, or an array of
  `source` (the target's own name by default), `rules` and `default`,
  each optional; anything else throws `InvalidMappingException` naming
  the target.
- A rule definition is an alias, a `MappingRule`, or
  `[alias or rule, parameters]` with parameters keyed by name. The engine
  resolves every field map and every rule before the started event and
  before it reads the data; a malformed definition or an unknown alias
  throws `InvalidRuleException` naming the field.
- Rules read their parameters through the context's typed readers
  (`intParameter()`, `stringParameter()`, `boolParameter()`,
  `arrayParameter()`) and `RuleParameters` (bounds, non-empty strings,
  lists of field names), before they look at the value, so a mistake
  surfaces whatever the data. Cross-field rules read other source fields
  through `hasSourceField()` and `sourceValue()`, by path.
- Rules hold no state: one instance serves every field and request.

## Consequences

### Positive

- A wrong field map fails on the first call, in tests, not on the first
  request that carries the field.
- Parameters mean what they say: `'strip' => 'yes'` is an error, not
  true.
- A target appears once in a field map, so two fields cannot fill it.

### Negative

- Field maps written for the 3.1 design (lists of shapes) must be
  rewritten as maps keyed by target.
- Numeric target names cannot be keys (PHP turns `'0'` into `0`); target
  fields are names.

## Alternatives Considered

- **Keep the list of shapes:** allows two shapes for one target, the
  later silently winning, and needs a target key in every entry.
- **A `FieldMap` value object:** typed, but a second way to write the
  same thing; arrays are what configuration files and attributes give.
- **Untyped parameters with defaults:** the behaviour of the 3.1 design;
  mistakes pass silently.

## References

- KaririCode Specification V4.3.3 §5, §19, §30.
- SPEC-001 §2–§5.

# KaririCode\Mapper — Documentation

## Architecture

```text
array of fields + field map ────────────► MapperEngine::map(data, fieldMaps)
                                             │  every target, definition and alias checked first (InvalidMappingException, InvalidRuleException)
source object + target instance             │  MappingStartedEvent ─► observer
   ─► AttributeMapper::map(source, target)   │  per target: SourcePath (arrays, public properties), default, rules in order,
      PropertyInspector ─► MapDeclarations   │     RuleContext (source, target, source data, parameters)
      reflection on the target's class       │  MappingResult (source, mapped, FieldMapping per change)
      MappingPlan: declarations, convention ─┘  MappingCompletedEvent ─► observer
   PropertyType (no coercion) ─► PropertyChangeApplier ─► a copy ─► MappedObject (the copy, the result)

rules: Type (cast_int, cast_float, cast_string, cast_bool), Value (default_value, concat, split, coalesce),
       Object (datetime_convert, enum_convert, nested_map), Collection (map_each, flatten_collection, filter_collection),
       Format (snake_to_camel, camel_to_snake, prefix)
kariricode/processor-pipeline ─► MappingProcessor, ObjectMappingProcessor (contract Processor)
kariricode/contract container ─► MapperServiceProvider: registry, engine, AttributeMapper
```

## Index

| Document | Subject |
|---|---|
| [ADR-001](adr/ADR-001-rules-registry-and-checked-field-maps.md) | Rules behind a registry; targets, definitions and aliases checked before the data, parameter values when the rule runs |
| [ADR-002](adr/ADR-002-one-pipeline-per-field.md) | One pipeline per field: missing, null and defaults; the record of mappings |
| [ADR-003](adr/ADR-003-map-declarations-through-the-inspection-ports.md) | `#[Map]` on either side, convention for public properties, type-checked copies |
| [ADR-004](adr/ADR-004-error-codes-and-families.md) | Error codes MAP 3700–3799 on the exception families |
| [ADR-005](adr/ADR-005-conversions-without-loss.md) | Casts, dates, enums and collections without loss |
| [ADR-006](adr/ADR-006-observer-and-contract-integrations.md) | The observer, the contract Processor and ServiceProvider |
| [ADR-007](adr/ADR-007-toolchain-through-kcode.md) | Quality gates through KaririCode Devkit 1.3.1 |
| [ADR-008](adr/ADR-008-specification-4.8.1-failures-and-a-map-lane.md) | Specification 4.8.1: one rule per named constructor, typed failure data, a map lane |
| [SPEC-001](spec/SPEC-001-mapping-engine.md) | The engine: field maps, rules, context, registry, results, objects, events, integrations |
| [SPEC-002](spec/SPEC-002-rule-reference.md) | The 17 rules |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Gate results of 4.3.0 against Specification 4.11.0 |
| [QD-V480-COMPLIANCE](quality/QD-V480-COMPLIANCE.md) | Measured gate results of 4.2.0 against Specification 4.8.1 |
| [QD-V460-COMPLIANCE](quality/QD-V460-COMPLIANCE.md) | Measured gate results of 4.0.0 against Specification 4.6 |
| [QD-V433-COMPLIANCE](quality/QD-V433-COMPLIANCE.md) | Quality record against Spec V4.3.3 |

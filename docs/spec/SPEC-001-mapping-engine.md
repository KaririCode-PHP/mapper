# SPEC-001: KaririCode\Mapper 3.1 — The Engine

- **Version:** 3.1.0
- **Standards:** KaririCode Specification V4.3.3; ARFA 1.3 level 1 (Structural); OWASP ASVS 5.0 level 2
- **Error code block:** MAP 3700–3799 (ADR-004)

## 1. Purpose

Map the fields of an array to target fields with a field map, each value
passing through a pipeline of rules; map one object into a copy of
another through `#[Map]` declarations and same-name convention. A value
a rule cannot convert is returned unchanged; setup mistakes are refused
on the first call. The rules are specified in SPEC-002.

## 2. Architecture

```
src/
├── Attribute/      Map
├── Configuration/  MapperConfiguration
├── Contract/       MappingRule, MappingContext, RuleRegistry
├── Core/           MapperEngine, RuleContext, InMemoryRuleRegistry, SourcePath, PublicProperty;
│                   AttributeMapper, MapDeclarations, MappingPlan, PropertyType;
│                   RuleParameters, NumericValue, Text, DateValue, Words (used by the rules)
├── Event/          MappingStartedEvent, MappingCompletedEvent
├── Exception/      MapperCode, the marker MapperException and six final exceptions
├── Integration/    MappingProcessor, ObjectMappingProcessor (contract Processor)
├── Provider/       MapperServiceProvider (kariricode/contract ServiceProvider)
├── Result/         MappingResult, FieldMapping, MappedObject
└── Rule/           Type/, Value/, Object/, Collection/, Format/ — the 17 rules
```

```
map(data, fieldMaps)
  ├── plan: per target, the definition read and every rule resolved     (InvalidMappingException, InvalidRuleException)
  ├── MappingStartedEvent(target fields) ─► observer
  ├── per target of the plan:
  │     [found, value] = SourcePath::find(data, source)
  │     value = value ?? default
  │     per rule, in order: value = rule.map(value, RuleContext(data, source, target, parameters))
  │                         a change recorded as FieldMapping when tracking is on
  │     written when value !== null, or when found and allowNullOverwrite
  ├── MappingResult(source: data, mapped, mappings)
  └── MappingCompletedEvent(result, duration) ─► observer
```

## 3. Field Maps and Rule Definitions

A field map is an array keyed by target field name (a non-empty string;
an integer key throws `InvalidMappingException` 3706). Each definition
is:

| Form | Meaning |
|---|---|
| a non-empty string | the source path; no rules, no default |
| an array | any of `source` (non-empty string; the target's name when absent or null), `rules` (a list; empty when absent or null), `default` (any value; null is no default); any other key throws 3706 |

A rule definition is one of:

| Form | Example |
|---|---|
| an alias | `'cast_int'` |
| a `MappingRule` | `new CentsRule()` |
| `[alias or rule]` or `[alias or rule, parameters]` | `['concat', ['fields' => ['last']]]` |

The parameters are an array keyed by name; an integer key throws
`InvalidRuleException` 3703, as do rules that are not a list, a rule of
another form and a first item that is neither an alias nor a rule; an
unknown alias throws 3702. Every definition is checked before the
started event and before any value is read.

`MappingRule::map(mixed $value, MappingContext $context): mixed` returns
the converted value, or the value unchanged when it cannot convert it
without loss; `name()` names the rule in the record. Rules keep no state
between calls.

## 4. The Context and Paths

`RuleContext` implements `MappingContext`:

| Member | Meaning |
|---|---|
| `$sourceField`, `$targetField` | the source path and the target of the field being mapped |
| `$sourceData` | the data given to `map()`, unchanged |
| `$parameters` | the parameters of the rule being applied |
| `withSourceField()`, `withTargetField()`, `withParameters()` | copies; `withParameters()` merges |
| `hasParameter()`, `parameter()` | presence (a null value counts) and the raw value |
| `intParameter()`, `stringParameter()`, `boolParameter()`, `arrayParameter()` | typed readers: missing without default 3704, wrong type 3705 (`given` names the type); the default covers absence only |
| `hasSourceField()`, `sourceValue()` | another source field by path |

A path is matched whole first (a key, or a property, that contains dots);
otherwise its dot-separated segments are walked: an array by key, an
object by its public, non-static, initialized property (or a virtual one
with a get hook), read as client code would. Anything else ends the
walk: the path is missing, which differs from a field holding null.

## 5. The Registry

`RuleRegistry` maps aliases to rules: `register()` (an empty alias 3703,
a taken one 3701), `resolve()` (unknown 3702), `has()`, `aliases()` (in
registration order). `InMemoryRuleRegistry::withDefaults()` registers
the 17 rules of SPEC-002; register custom rules before sharing the
engine.

## 6. Results

`MappingResult` holds `source` (the data given), `mapped` (the written
fields, keyed by target, in field map order) and `mappings` (a list of
`FieldMapping`: `sourceField`, `targetField`, `ruleName`, `before`,
`after`, one per rule that changed a value, in order; empty when
tracking is off). `get(field)` returns a mapped value or null, `has()`
tells a written field, `mappedFields()` lists the written targets,
`mappingsFor(target)` filters the record and `transformationCount()`
counts it.

## 7. Objects

`AttributeMapper::map(object $source, object $target): MappedObject`.

**Declarations.** `#[Map]` takes `source`, `target`, `ignore`, `default`
and `rules`. A declaration applies where its class is the source when it
sets no `source`, where its class is the target when it sets no
`target`; setting both, or an empty `source` or `target`, throws
`InvalidAttributeException` 3731. On a side, a property is ignored when
any declaration that applies there sets `ignore`.

**Reading.** The source's declarations and values come through the
`PropertyInspector` (an annotated property must be initialized). The
data handed to the engine is the value of every property with an
outgoing, non-ignored declaration, then every public readable property
not already read and not ignored (`PublicProperty::values()`).

**Writing.** The target's declarations are read by reflection on its
class. Writable target properties are the publicly settable ones
(public, not static, not readonly, no `private(set)` or `protected(set)`,
not a virtual property without a set hook) and those with an incoming
declaration, less the ignored ones.

**Field maps**, in order of precedence:

1. Each outgoing declaration of a source property P fills target
   `target ?? P` with source P, its rules and default: skipped when the
   target lacks the property or ignores it; 3733 when the property
   exists and is not writable; 3734 when another source declaration
   already fills it.
2. Each incoming declaration of a target property T fills T from
   `source ?? T`, unless step 1 filled it; more than one incoming
   declaration on T throws 3734.
3. Each writable target property not yet filled takes the source
   property of the same name, when that property was read and has no
   outgoing declaration.

An empty plan throws 3732. The engine maps the data with the plan; each
mapped value must fit its property (`PropertyType::fits()`, strict_types
semantics, no conversion) or `PropertyMismatchException` 3730 names the
property and the value's type. The values are written in one
`applyChanges()` call to a copy; a contract `Runtime` from the applier
becomes 3730 with it as the previous exception, and an exception a set
hook throws propagates. With nothing mapped, the target itself is
returned. `MappedObject` holds `object` and `result`.

## 8. Configuration

`MapperConfiguration(trackMappings: true, allowNullOverwrite: false)`:
`trackMappings` records `FieldMapping`s; `allowNullOverwrite` writes a
null value whose source path exists. A missing source never writes a
null.

## 9. Events

`MappingStartedEvent(fields, timestamp)` carries the target fields of
the field map and the Unix time with microseconds;
`MappingCompletedEvent(result, durationMs)` the result and the duration
in milliseconds from `hrtime()`. Both go to the engine's optional
observer, once per `map()`; `AttributeMapper` sends none of its own.
Observer exceptions propagate.

## 10. Integrations

`MappingProcessor(engine, fieldMaps)::process(array)` returns
`map(...)->mapped`; `ObjectMappingProcessor(mapper, target)::process(object)`
returns `map(source: $input, target: $target)->object`; other input
throws `UnsupportedInputException` 3740. `MapperServiceProvider`
(configuration, observer) binds `RuleRegistry`, `MapperEngine` and
`AttributeMapper` as singletons, the last from the container's
`PropertyInspector` and `PropertyChangeApplier`; a binding of the wrong
type throws `ConfigurationException` 3720.

## 11. Errors

| Code | Exception | Family | Cause |
|---|---|---|---|
| 3701 | InvalidRuleException | Configuration | alias registered twice |
| 3702 | InvalidRuleException | Configuration | unknown alias |
| 3703 | InvalidRuleException | Configuration | malformed rule definition; empty alias |
| 3704 | InvalidRuleException | Configuration | missing parameter |
| 3705 | InvalidRuleException | Configuration | parameter of the wrong type or value |
| 3706 | InvalidMappingException | Configuration | field map not keyed by target; malformed definition |
| 3720 | ConfigurationException | Configuration | container binding of the wrong type |
| 3730 | PropertyMismatchException | Validation | mapped value does not fit its property; copy refused |
| 3731 | InvalidAttributeException | Configuration | `#[Map]` with both sides or an empty name |
| 3732 | InvalidAttributeException | Configuration | nothing maps between two classes |
| 3733 | InvalidAttributeException | Configuration | source declaration names a closed target property |
| 3734 | InvalidAttributeException | Configuration | two declarations fill one target property |
| 3740 | UnsupportedInputException | Validation | processor input of the wrong kind |

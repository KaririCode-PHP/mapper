# ADR-003: `#[Map]` on Either Side, through the Inspection Ports

## Status

Accepted — V3.1.0

## Date

2026-12-06

## Context

The 3.1 design's ADR-001 (dual annotation strategy) let a source
property name its target (`#[Map(target: …)]`), a target property name
its source (`#[Map(source: …)]`), and same-name properties map by
convention. Its `AttributeMapper` read every property of the source by
reflection, private ones included, and copied any of them to a target
property of the same name, ignored ones too; it built the target without
its constructor (`map($source, Target::class)`) or wrote into the target
passed in (`mapTo()`), through `ReflectionProperty::setValue()`, which
writes private and readonly properties and coerces (`"false"` becomes
true in a bool property, 1.5 becomes 1 in an int one). Declarations that
contradicted each other, or named a private target property, passed
silently.

### Prior Art

- kariricode/contract 2.12: `PropertyInspector`,
  `PropertyAttributeHandler` and `PropertyChangeApplier`, implemented by
  kariricode/property-inspector 3 (its ADR-006 and ADR-008: changes are
  applied to a copy).
- kariricode/normalizer and kariricode/serializer ADR-003: opt-in
  attributes through the same ports, values into type-checked copies.
- Symfony ObjectMapper (7.3): `#[Map]` on the source or the target,
  public properties by default.

## Decision

- `#[Map(source?, target?, ignore?, default?, rules?)]` keeps the dual
  strategy with explicit sides: a declaration that sets `target` applies
  where its class is the source (outgoing), one that sets `source` where
  it is the target (incoming), one that sets neither on both sides.
  Setting both, or an empty name, throws `InvalidAttributeException`
  naming the property. `ignore` keeps the property out of the side the
  declaration applies to, convention included.
- Reading: the source's declarations and their values come through a
  `PropertyInspector`; the readable source data is the properties an
  outgoing declaration opts in, whatever their visibility, plus the
  public, initialized properties client code could read (get hooks run).
- The target's declarations are read by reflection on its class,
  without values: the inspector hands values and refuses an annotated
  property that is not initialized, and a target is usually an empty
  instance whose typed properties are not.
- Writing: a target property is written when it is publicly settable
  (public, not static, not readonly, no `private(set)` or
  `protected(set)`, not a virtual property without a set hook) or
  declares an incoming `#[Map]`.
- Field maps come, in order of precedence, from the source's
  declarations, the target's incoming declarations, and convention
  between a public source property without a declaration of its own and
  a publicly settable target property of the same name. A source
  declaration naming a target property that exists and is closed throws;
  one naming a property the target does not have, or ignores, is
  skipped, so one source can feed several targets. Two declarations for
  one target property, and two classes with nothing to map, throw.
- The target is an instance the caller builds. The mapped values are
  checked with `PropertyType` (as strict_types would; nothing converted)
  and written in one call to a `PropertyChangeApplier`, into a copy;
  `map()` returns a `MappedObject` with the copy, or the target itself
  when nothing was written.

## Consequences

### Positive

- Data reaches only properties a class opened (public settable ones, or
  declared ones), and never changes a property's type through coercion.
- Private state leaves a source only where it says so.
- Readonly targets work; the prototype passed in never changes, so one
  prototype serves every request.

### Negative

- Applications need an implementation of the ports
  (kariricode/property-inspector 3 or their own) to map objects.
- Readonly targets declare each property they receive.
- A typo in a source declaration's target name is skipped, not refused,
  because a source may feed targets that lack the property.

## Alternatives Considered

- **Write through reflection directly:** coercive, and it writes
  properties nobody opened.
- **Instantiate the target from its class:** without the constructor,
  typed properties stay uninitialized and invariants are skipped; with
  it, the mapper would have to guess constructor arguments.
- **Read the target's declarations through the inspector:** it requires
  initialized annotated properties, which empty targets do not have.

## References

- KaririCode Specification V4.3.3 §30, §31.
- OWASP ASVS 5.0 V15.3.1, V15.3.3.
- SPEC-001 §7.

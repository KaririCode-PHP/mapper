# Security Policy — kariricode/mapper

Part of the KaririCode Framework. Security baseline: OWASP ASVS 5.0, target
level 2 (`extra.kariricode.asvs` in `composer.json`), KaririCode
Specification V4.11.0 §20–§24 and §32.

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Reporting a vulnerability

E-mail [security@kariricode.org](mailto:security@kariricode.org) with a description, the affected
version and a minimal reproduction. Do not open a public issue for
vulnerabilities.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Supported Versions

| Version | Status |
|---|---|
| 4.x | Supported |
| < 4.0 | Not supported |
| The unpublished 3.1 design (component tarball) | Not supported; object mapping read private properties of the source, wrote private and readonly properties of the target through coercive reflection, and copied ignored properties by convention (see CHANGELOG, Fixed) |

## Threat Model

The package moves values between layers: request DTOs into entities and
commands, entities into responses, decoded payloads into the fields the
next step expects. The field maps, the rule parameters, the `#[Map]`
declarations, the classes named by `enum_class` and the source and
target classes are trusted; the data is not — every key and value of a
payload, and every value a request DTO holds, comes from whoever sent
it. The threats are data that reaches properties nobody meant to open,
private state copied where it should not go, values silently turned into
something else, conversions that run away on hostile shapes, and
messages or results that leak data into logs.

```
client ─► payload ─► deserializer ─► array ─► MappingProcessor (field map, rules) ─► validate ─► fields
request DTO ─► AttributeMapper::map(source, target) ─► #[Map] + convention ─► PropertyType ─► copy of the target
entity ─► AttributeMapper::map(entity, view) ─► copy of a readonly view ─► serializer ─► client
```

| Threat | Control in this package | Residual risk | ASVS 5.0 |
|---|---|---|---|
| Mass assignment | A target property is written only when it is publicly settable (public, not readonly, no `private(set)` or `protected(set)`) or declares an incoming `#[Map]`; a source declaration naming a closed property throws; an ignored property is never written; values must fit their property's type without coercion (reflection would turn `"false"` into true) | A publicly settable property is settable by mapping, as by any client code: keep invariants in set hooks or constructors, and validate the copy | V15.3.3 |
| Private state exposed | The source's private and protected properties are read only when an outgoing `#[Map]` declares them; convention and source paths (`a.b.c`, `nested_map`, `map_each`) read public, initialized properties only, as client code would; an ignored property is never read | Public properties and get hooks are read: keep secrets out of them, or ignore them with `#[Map(ignore: true)]` | V15.3.1 |
| Values changed in conversion | A value a rule cannot convert is returned unchanged, never cast or cut: `cast_int` keeps fractions, `cast_bool` guesses nothing, floats keep every digit as text, dates are read strictly in their format and zone, enum values match cases exactly, collections keep every item | Unchanged values reach the target as they came and fail its type check, or the next stage: validate after mapping | V15.3.5 |
| Objects built from untrusted data | Nothing is instantiated from data: targets are instances the application builds, `enum_convert` only returns cases of the `enum_class` the application names, `datetime_convert` only builds `DateTimeImmutable`; nothing calls `unserialize()` | — | V1.5.2 |
| Runaway conversions | Paths walk only the segments they name; `flatten_collection` stops at its depth; patterns are anchored and linear (no nested quantifiers); no recursion follows object graphs | Arrays given to collection rules are processed whole: bound the size of inputs | V1.3.12 |
| Values leaking through logs | Exception messages name fields, aliases, parameters, classes, properties and types, never values, quoted through kariricode/exception (control characters neutralized, long names cut); `MappingStartedEvent` carries target field names only | `MappingResult`, `FieldMapping` and `MappingCompletedEvent` hold values by design: log names and counts | V16.2.5 |
| Shared state between requests | The engine, rules, contexts, results and events are immutable; targets are filled into copies, so a prototype serves every request; no static state | A registry is mutable until shared: register at boot | V15.4 |

## ASVS 5.0

Level 2 is the target. The controls above map to these tests:

| Control | Test |
|---|---|
| Settable or declared target properties only, typed, into copies | `AttributeMapperTest` (`sourceDeclarationsAndConventionFillACopyOfTheTarget`, `aReadonlyTargetOpensItsDeclaredPropertiesOnly`, `aSourceDeclarationNamingAClosedPropertyIsRefused`, `readonlyAndStaticPropertiesAreClosedToSourceDeclarations`, `aValueThatDoesNotFitIsRefusedBeforeAnyCopy`), `PropertyTypeTest`, `PathsTest` (`onlyPropertiesClientCodeCouldAssignAreSettable`) |
| Private state read only where declared | `AttributeMapperTest` (`publicStateIsReadThroughItsHooksAndNothingElseIsRead`, `anIgnoreAppliesOnTheSideItsDeclarationNames`, `privateAndIgnoredPropertiesAreNeverReadNorWritten`), `PathsTest`, `ObjectRulesTest` (`nestedMapWalksArraysAndPublicProperties`) |
| Unchanged when not convertible | `TypeRulesTest`, `ValueRulesTest`, `ObjectRulesTest`, `CollectionRulesTest` |
| Messages without values | `ExceptionsTest` |
| No static state | the conformance rule on static properties and variables |
| No secrets committed | `kcode secret:scan` and its self-test |

The tests that inject a fault or hostile input and expect a refusal form the
group `fail-closed`: run them with `kcode test --group=fail-closed`.

## Supply Chain

- Runtime dependencies are `kariricode/contract` and
  `kariricode/exception`, plus the mbstring extension;
  `kariricode/property-inspector` is suggested. No network, file or
  process access.
- `composer.lock` is committed, resolved from Packagist with a clean
  Composer home, with no path repository.
- `composer security` validates the manifest and the lock, audits the
  runtime lock and the toolchain lock (`.kcode/composer.lock`) for
  advisories, scans the tree for secrets (`kcode secret:scan`) and runs the
  fail-closed tests.
- `composer sbom` writes a CycloneDX 1.5 document (`kcode sbom`); CI
  keeps it as a build artifact.
- The toolchain is pinned in `devkit.php`; CI installs the
  `kcode` release named in `.github/workflows/ci.yml` with
  a verified SHA-256, pins every action by its full commit SHA and runs
  the dependency review on pull requests.
- Release tags are created by the maintainer (Spec V4.11.0 §32).

## Hardening checklist for applications

- Deserialize, sanitize and validate the request, map it, then validate
  the copy if the target has invariants its constructor would check.
- Declare on a target only the properties a source may set; prefer
  readonly targets with explicit declarations for commands and views.
- Ignore secrets on sources (`#[Map(ignore: true)]`) or keep them
  private.
- Name in `enum_class` only enums your application chose.
- Register custom rules at boot, then share the engine.
- Keep results and the completed event out of logs, or redact them.
- Treat `InvalidRuleException`, `InvalidMappingException`,
  `InvalidAttributeException` and `ConfigurationException` as bugs in
  the setup, and `PropertyMismatchException` and
  `UnsupportedInputException` as data that breaks a rule.

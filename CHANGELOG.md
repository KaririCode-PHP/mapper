# Changelog

All notable changes to `kariricode/mapper` are documented here. The
format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Fixed

- `cast_int` and `NumericValue::integer()` read a whole number in text by its digits,
  so `'9007199254740993.0'` and `'09007199254740993'` become the int they
  name. Before, such text was no integer past 2^53.

### Security

- The test that only properties client code could assign are settable, evidence for
  the control against mass assignment, now runs in `composer security`.

### Documentation

- SPEC-001 calls ARFA level 1 by its name in the standard, Core.

## [4.3.0] - 2026-12-28

### Security

- `datetime_convert` leaves text with a NUL byte (`\u0000` in JSON) unchanged. PHP's
  `ValueError` used to reach the caller and end the request.
- A NUL byte in a `timezone` parameter throws `InvalidRuleException` (MAP_3705), as any
  other unknown time zone does.

### Fixed

- `cast_int` leaves text unchanged when a float would drop some of its digits, such as
  "9007199254740993.0", which used to become 9007199254740992. Plain integers were right.

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
- The tests that check a refusal form the group `fail-closed`, which
  `composer security` now runs.
- The development tools measure cognitive complexity with DevKit's own rule, in place of
  an abandoned extension. Applications are not affected.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- The README now opens with what the library is for, its use cases and its
  feature families (Specification 4.11.0 §17.2, E-101). *Limits* also covers
  nested objects, lists of records, unconverted values in arrays and misspelled
  parameter names.

## [4.2.1] - 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [4.2.0] - 2026-12-18

### Added

- `MapperServiceProvider` is declared under `extra.kariricode.providers` of composer.json,
  so kariricode/framework 6.1 boots it when the package is installed
  (framework ADR-021); an application that builds it with its own
  configuration passes that instance, which takes the place of the
  declared class.

## [4.1.0] - 2026-12-17

Conformance with KaririCode Specification 4.8.1 (ADR-008). Nothing a 4.0
caller uses is removed; codes stay, and no message repeats a rejected value.

### Added

- One named constructor per rule (§8.4, E-073):
  `InvalidMappingException::fieldMapNotKeyedByName()`, `sourcePathEmpty()`,
  `definitionMalformed()` and `definitionKeyUnknown()`;
  `InvalidAttributeException::mapSetsSourceAndTarget()`,
  `mapSourceEmpty()` and `mapTargetEmpty()`;
  `InvalidRuleException::rulesNotAList()`, `ruleMalformed()`,
  `ruleNameMissing()`, `ruleParametersNotAMap()`,
  `parameterNotAnInteger()`, `parameterNotAString()`,
  `parameterNotABoolean()`, `parameterNotAnArray()`, `parameterEmpty()`,
  `parameterNotAList()`, `parameterListHoldsANonName()`,
  `parameterBelowMinimum()`, `enumClassInvalid()`, `dateOutputInvalid()`
  and `timezoneInvalid()`.
- Typed failure data, `public private(set)`, on every exception:
  `$field`, `$parameter`, `$minimum`, `$givenType`, `$alias`, `$target`,
  `$property`, `$source`, `$declaredBy`, `$serviceId`, `$resolvedType`,
  `$class`.
- Instruction lane `mapper-map`, with OPcache and with JIT, its baseline in
  `tools/quality/devkit-instructions.json` and `composer perf-cachegrind`
  (§13.4); 4.1.0 counts 0.01% (OPcache) and 0.10% (JIT) fewer instructions
  than 4.0.0.
- `ExceptionShapeTest` in the conformance suite; the exception test checks
  each rule's code, message and data.

### Changed

- Every call site throws the named constructor of its rule;
  `RuleContext::invalid()`, which built the exception its callers threw,
  goes, so each exception reports the line that found the fault (E-074).
- A rule's message no longer repeats the rejected precision, output or time
  zone, and a definition's no longer lists its unknown keys (E-047).
  Messages are not part of the compatibility promise (§32.3).
- Fifteen inline `@var` tags name the analyser limitation beside them; one
  that changed nothing goes (E-077).
- The PER-CS rule set takes its canonical name, `@PER-CS3x0`; a test drops
  its `test` prefix (§19.8).
- CI runs KaririCode Devkit 1.9.0 from its release PHAR, checked by
  SHA-256; `composer.json` declares Specification 4.8.1.

### Deprecated

- `InvalidMappingException::invalidFieldMap()`,
  `InvalidAttributeException::invalidArguments()`, and
  `InvalidRuleException::invalidDefinition()` and `invalidParameter()`,
  which take a text: use the named constructor of the rule. All go in
  5.0.0.
- The public constructors of `ConfigurationException`,
  `InvalidAttributeException`, `InvalidMappingException`,
  `InvalidRuleException`, `PropertyMismatchException` and
  `UnsupportedInputException`, inherited from their `kariricode/exception`
  base: each class now declares it with `@deprecated 4.1.0 Private in
  5.0.0`.

## [4.0.0] - 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 3.x | 4.0 |
  |---|---|
  | `KaririCode\Mapper\Result\` | `KaririCode\Mapper\Core\Result\` |
  | `KaririCode\Mapper\Rule\` | `KaririCode\Mapper\Core\Rule\` |

- The tests mirror the new folders.
- The lock moves to kariricode/contract 2.16.0 and kariricode/exception
  2.1.10.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [3.1.1] - 2026-12-16

Declares KaririCode Specification 4.6.0. Nothing in the public API is
added, removed or renamed.

### Changed

- `composer.json` declares KaririCode Specification 4.6.0
  (`extra.kariricode.spec`), and `docs/quality/QD-V460-COMPLIANCE.md`
  records the gates it asks for.
- Every public type carries one tier of Specification §32.3 (`@api` or
  `@internal`); the README gains the Compatibility and Limits sections.
- The PHP examples of the README run in CI (`kcode docs:examples:run`).
- CI runs KaririCode Devkit 1.8.0 with the Specification 4.6 gates
  (`spec:check`, `perf:audit`), installs kcode with a verified checksum
  and pins every action by commit SHA.
- The README follows the KaririCode layout, with one license line.

## [3.1.0] - 2026-12-06

The first tagged release. It keeps the 3.x numbering of the February
2026 design (revised in September 2026), whose engine specification,
rule reference and decisions were written as 3.1.0; nothing was tagged
or published on Packagist before and the repository had no commits, so
the only earlier code is that design's component tarball. The 17 rules
keep their aliases and names; the engine, the object mapping, the errors
and every rule's behaviour were rebuilt. The notes below compare with
the tarball, for anyone who used it.

### Spec V4.3.3 conformance (2026-12-06)

**Breaking** (against the unpublished 3.1 design)

- Requires `kariricode/contract` ^2.12 and `kariricode/exception`
  ^2.0.3, and the mbstring extension; `kariricode/property-inspector`
  ^3.0 is suggested for object mapping, reached through the
  kariricode/contract Inspection ports (ADR-003).
- `MapperEngine::map(array $data, array $fieldMaps)` takes a field map
  keyed by target field (a source path, or `source`, `rules` and
  `default`, each optional) instead of a list of
  `['source', 'target', 'rules', 'default']` shapes, and returns a
  `MappingResult` (`source`, `mapped`, `mappings`) instead of
  `['data' => …, 'mappings' => …]`; all its constructor arguments are
  optional (ADR-001, ADR-002).
- `AttributeMapper::map(object $source, object $target)` maps into a
  copy of a target instance and returns a `MappedObject` (`object`,
  `result`); `map($source, Target::class)`, which built the target
  without its constructor, and `mapTo()`, which wrote into the target
  passed in, are gone. Its constructor takes the engine, a
  `PropertyInspector` and a `PropertyChangeApplier` (ADR-003).
- `MappingRule` is `map()` and `name()`; `getName()` is gone.
  `MappingContext` has `$sourceField`, `$targetField`, `$sourceData` and
  `$parameters`, typed parameter readers that refuse a parameter of the
  wrong type, and `hasSourceField()`/`sourceValue()` by path;
  `getParameter()`, `$targetType`, `$sourceObject`, `withTargetType()`
  and `withSourceObject()` are gone, and `MappingContextImpl` is
  `Core\RuleContext` (ADR-001).
- `MapperConfiguration::$ignoreUnmapped` is removed: nothing read it.
- `MappingStartedEvent` carries the target fields and a timestamp,
  `MappingCompletedEvent` the result and the duration; only the engine
  sends them, once per call (ADR-006).
- `ProcessorBridge` became `MappingProcessor`, and
  `ObjectMappingProcessor` was added (contract `Processor`);
  `MapperServiceProvider` registers the services in a kariricode/contract
  container instead of building them with `create*()` methods (ADR-006).
- `MappingException` and the SPL bases are gone: six coded exceptions on
  the kariricode/exception families implement the marker
  `MapperException` (ADR-004).
- Rules check their parameters: `default_value`, `concat`, `coalesce`,
  `nested_map`, `map_each` and `prefix` need theirs, and a parameter of
  the wrong type or value throws `InvalidRuleException` instead of being
  cast.

**Fixed**

- Object mapping read every property of the source by reflection,
  private ones included, and copied any of them to a target property of
  the same name; it now reads public properties and those a declaration
  opts in, and never an ignored one (an ignored property was still
  copied by convention) (ADR-003).
- Object mapping wrote any target property, private and readonly ones
  included, through reflection, which coerces (`"false"` became true in
  a bool property, 1.5 became 1 in an int one); it now writes publicly
  settable properties and declared ones, each value checked against its
  type, into a copy (ADR-003).
- `map($source, Target::class)` left the target's typed properties
  without defaults uninitialized and skipped its constructor; the
  target is now an instance the caller builds.
- A source declaration naming a private target property, two
  declarations for one target property and a pair of classes with
  nothing in common passed silently; they now throw
  `InvalidAttributeException`.
- `cast_int` cut fractions (1.9 became 1) and saturated large numbers
  at PHP_INT_MAX; `cast_bool` turned every non-zero int into true;
  `cast_string` lost digits (0.1 + 0.2 became `"0.3"`) and `cast_float`
  rounded ints past 2^53; each now converts only what it can without
  loss (ADR-005).
- `datetime_convert` read relative words (`"tomorrow"`), moved
  impossible dates (30 February to 2 March), took the current time for
  fields the format lacks, and ignored `output: "string"` for text; text
  is now read strictly in the format, in a known time zone (ADR-005).
- `enum_convert` threw a `TypeError` for a value of the wrong type and
  left pure enum cases as they were; it now writes pure cases by name,
  matches cases exactly and returns anything else unchanged.
- `concat` wrote arrays as `"Array"` (with a warning) and booleans as
  `"1"`; `flatten_collection` overwrote items with equal keys;
  `filter_collection` dropped the keys of maps; `camel_to_snake` split
  acronyms letter by letter (`HTTPServer` became `h_t_t_p_server`);
  `split` threw `ValueError` on an empty separator.
- `nested_map` read private properties of nested objects by reflection
  and, for an object value, looked into the whole source instead; it
  now walks the value through public properties only.
- Fields with rules that changed nothing were missing from
  `mappedFields()`; the list now comes from the mapped data.

**Added**

- Error codes MAP 3700–3799 (`MapperCode`) on the kariricode/exception
  families (ADR-004).
- Directional `#[Map]` declarations (outgoing, incoming, both), source
  paths through public object properties, the `timezone` parameter of
  `datetime_convert`, and `allowNullOverwrite` that never writes a
  missing source.
- The quality gates of Spec V4.3.3 §29.1 through KaririCode Devkit
  1.3.1, a committed `composer.lock`, CI with pinned actions, the
  conformance suite, this changelog, SECURITY.md and CONTRIBUTING.md
  (ADR-007).

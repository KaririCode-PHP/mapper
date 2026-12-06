# QD-V433-COMPLIANCE: kariricode/mapper 3.1.0

- **Status: PASS** (automated gates)
- **Date:** 2026-12-06
- **Component:** kariricode/mapper 3.1.0; kariricode/contract ^2.12 (2.12.1 locked), kariricode/exception ^2.0.3 (2.0.3 locked); ext-mbstring; kariricode/property-inspector ^3.0 suggested
- **Standards:** KaririCode Spec V4.3.3 §29 (gates) and §32 (supply chain); ARFA 1.3 level 1 (Structural); OWASP ASVS 5.0 level 2
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

Every automated gate of §29.1 passes, locally (§1) and in CI: run
[47657469991](https://github.com/KaririCode-PHP/mapper/actions/runs/47657469991)
passed the gates on PHP 8.4.28 and the suites on PHP 8.5.13 with the
lowest dependencies (kariricode/contract 2.12.0, kariricode/exception
2.0.2), at `8cc2c8c`. The status turns FAIL if a gate fails. PASS covers
the automated gates (G1, G4, G5, G6); G3 needs a second reviewer (§8).
No score is assigned (E-006). This is the first quality record of the
package: the 3.1 design it comes from (a component tarball, never
published) had no lock, no Psalm, mutation, complexity or security gate,
and no CI.

## 1. Gates (Spec V4.3.3 §29.1)

Measured locally on 2026-12-06 (§2). CI reported the same tests (348,
4,136 assertions) and the same mutants (843: 838 killed, the same 5
escaped).

| Gate | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Tests | `composer test` | all pass, no warning, notice, deprecation or risky test | 348 tests: unit 317, integration 1 (a JSON payload through `MappingProcessor`, an entity through `ObjectMappingProcessor` and a readonly view, with the provider and the observer), conformance 30 | pass |
| Conformance | `composer test-conformance` | all pass | 30 tests: `ArfaConformanceTest` 27 (25 rules and 2 documentation checks, §3), `CodeBlockRegistryTest` 3 | pass |
| PHPStan | `composer phpstan` | level max on `src` and `tests`, strict and PHPUnit rules, cognitive complexity ≤ 15 | 0 errors | pass |
| Psalm | `composer psalm` | level 1 on `src`, no baseline | 0 errors; `#[\Override]` required; `NoInterfaceProperties` suppressed in `psalm.xml` (tool limitation, ADR-007); no `@psalm-suppress` in `src` | pass |
| Coding standard | `composer cs-check` | PER-CS (E-045, E-046) | 0 of 92 files to fix | pass |
| Complexity | `composer complexity`, `composer phpstan` | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4 per method of `src`; cognitive ≤ 15 (§13) | 162 methods; no accepted breach (empty baseline); the soft budget of 10 public methods is passed by `MappingContext` (11) and `RuleContext` (12), as in kariricode/transformer | pass |
| Mutation | `composer mutation` | MSI ≥ 80 and covered-code MSI ≥ 80 (§19.4) | 843 mutants: 838 killed, 5 escaped; MSI 99.41 %, covered-code MSI 99.41 %; mutation code coverage 100 % (§7) | pass |
| Security | `composer security` | valid manifest and lock, no advisory, no secret | manifest and lock valid; no advisories in the runtime lock or in `.kcode/composer.lock`; `kcode secret:scan` 0 findings (self-test ok) | pass |

Line coverage of `src` by the unit and integration suites is 100 % (475
of 475 lines, 145 of 145 methods; PCOV); §29.1 sets no coverage budget,
mutation testing is the gate (§7).

`composer sbom` (`kcode sbom`) writes a CycloneDX 1.5 document with 2
runtime components (kariricode/contract 2.12.1, kariricode/exception
2.0.2).

The README examples were run outside the repository as printed: the
quick start; the objects example against kariricode/property-inspector
3.0.0 (`ReflectionPropertyInspector`, `ReflectionChangeApplier`: a
request into an entity with a private declared property, the entity into
a readonly view); the processors inside a kariricode/processor-pipeline
3.0.0 `Pipeline`, and the provider in a contract container. The object
scenarios of the unit suite (declarations on both sides, readonly and
uninitialized targets, get hooks, refusals) were also run against
kariricode/property-inspector 3.0.0, with the same results as with the
suite's own implementations of the ports. Each defect the CHANGELOG lists
as fixed was reproduced on the 3.1 design's code before it was written
down.

## 2. Environment and Metadata

| Item | Value |
|---|---|
| Runtime | PHP 8.4.28 CLI, PCOV |
| Toolchain | KaririCode Devkit 1.3.1 with the root configs (ADR-007): PHPUnit 11.5.56, PHPStan 2.3.7 with phpstan-strict-rules 2.1.2 and phpstan-phpunit 2.1.4, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.10, tomasvotruba/cognitive-complexity 1.2.0; `kcode complexity`, `kcode secret:scan` and `kcode sbom` from the devkit |
| Lock | `composer.lock` resolved from Packagist with a clean Composer home; no path repository |
| `extra.kariricode` (gate G4, errata E-044) | `arfa` 1.3 level 1, `asvs` 5.0 level 2, `spec` 4.3.3, `error-code-range` MAP 3700–3799 |
| Error codes | `MapperCode`, 13 codes in 3701–3740, prefix MAP; the installed kariricode/exception 2.0.3, the lowest version allowed, lists the block as claimed, with its codes (§8) |

## 3. Conformance Rules (§29.2)

`tests/Conformance/ArfaConformanceTest.php`; all 27 pass.

| Rule | Reference |
|---|---|
| Every source file is strict and declares exactly one named type | §25, PSR-4 |
| Docblocks meet the five comment criteria (C1 summary; Preconditions, Thread-safety, Side effects, Example, References) | §17 |
| Section markers are 72 columns wide (sources and tests) | §25 |
| Concrete classes are final | §5 |
| Values (8 listed: the attribute, the settings, the rule context, the two events and the three results) are final readonly | §5.2 |
| Readonly classes declare no property hooks, nor `readonly` again inside | E-040 |
| Class constants are typed | §25 |
| Inheritance inside the package is at most two levels deep | §18 |
| No type keeps mutable static state | §5 |
| Names and methods avoid the forbidden patterns (Interface suffix, Manager/Helper/Util, toArray/fromArray/jsonSerialize, magic accessors) | §18, E-001 |
| Public methods are not bare getters (no parameter) or setters (one parameter) | §18 |
| Regular expressions anchor the end with `\z`, never `$` | §24 |
| Call sites with three or more arguments name them (the printf family and calls of a callable the application supplies are exempt) | §30 |
| Contracts are interfaces (3) | §5, §31 |
| Enums are pure unless an external contract reads the value; `MapperCode` is the only enum, with the justification written down | E-003 |
| Every directory is a namespace segment | PSR-4 |
| Error codes are unique and inside the reserved block | §8 |
| Exceptions are built only by their named constructors; nothing throws an uncoded exception | §8 |
| Every concrete exception belongs to exactly one contract family, implements the package marker and extends a kariricode/exception base | §8.4 |
| `composer.json` declares the ARFA, ASVS and Spec versions and the code range; the runtime is PHP, its mbstring extension, kariricode/contract and kariricode/exception; property-inspector is suggested; no `require-dev` | §29.3 G4, E-044, §31 |
| kariricode/contract and kariricode/exception namespaces are imported only where they belong (Inspection by `MapDeclarations`, `AttributeMapper` and the provider, the Runtime family by `AttributeMapper`, DI by the provider, Processor by the integrations, the exception bases by `Exception\`) | §31 |
| The 17 rules are final readonly and implement `MappingRule` | §5.2, ADR-001 |
| `object` parameters only on the paths that read and write the objects a mapping is about (`AttributeMapper`, `MapDeclarations`, `MappingPlan`, `PublicProperty`, `MappedObject`, `ObjectMappingProcessor`) | §30, ADR-003 |
| `composer.json` exposes the eight quality gates | §29.1 |
| Supply chain is pinned: lock committed, CI actions by commit SHA | §32 |

Two further tests check the documentation: 7 ADRs with the seven
canonical sections, this record's status line, the SECURITY.md sections
and the CHANGELOG headings; and that the README, SECURITY.md,
CONTRIBUTING.md, the ADRs, the SPECs, this record and the sources cite
Spec V4.3.3.

`CodeBlockRegistryTest` checks that `MapperCode` is a valid code table,
that the installed CODE-BLOCKS.md leaves 3700–3799 and the prefix MAP to
this package (and, where it lists the block, that the row matches), and
the documented sub-ranges.

## 4. Error Model (§8)

Every exception implements the marker `MapperException`, which declares
`$errorCode` (ADR-004): `InvalidRuleException` (Configuration;
3701–3705), `InvalidMappingException` (Configuration; 3706),
`ConfigurationException` (Configuration; 3720),
`PropertyMismatchException` (Validation; 3730),
`InvalidAttributeException` (Configuration; 3731–3734) and
`UnsupportedInputException` (Validation; 3740). `getCode()` is the
`MapperCode` number; messages start with `[MAP_<code>]`, quote
identifiers, and never contain values.

## 5. Security Controls (ASVS 5.0, level 2 declared)

| Control | Test |
|---|---|
| Settable or declared target properties only, typed, into copies (V15.3.3) | `AttributeMapperTest`, `PropertyTypeTest`, `PathsTest` |
| Private state read only where declared (V15.3.1) | `AttributeMapperTest` (`publicStateIsReadThroughItsHooksAndNothingElseIsRead`, `anIgnoreAppliesOnTheSideItsDeclarationNames`), `PathsTest`, `ObjectRulesTest` |
| Unchanged when not convertible; strict comparisons (V15.3.5) | `TypeRulesTest`, `ValueRulesTest`, `ObjectRulesTest`, `CollectionRulesTest` |
| Nothing instantiated from data (V1.5.2) | `AttributeMapperTest` (the target is an instance), `ObjectRulesTest` (`enumConvertRefusesAClassThatIsNotAnEnum`) |
| Messages without values (V16.2.5) | `ExceptionsTest` |
| No shared state (V15.4) | the conformance rule on static state; `IntegrationTest` (`theObjectProcessorFillsACopyOfItsPrototypePerInput`) |
| No secrets committed | `kcode secret:scan` and its self-test |

SECURITY.md keeps the threat model, the residual risks and the
supply-chain controls.

## 6. Judgment Calls

| Topic | Decision | Reason |
|---|---|---|
| Base | the 3.1 design's aliases, rule names, attribute and dual strategy, rebuilt | the only earlier code; its decisions (ADR-001 to ADR-004 of the design) hold, its implementation leaked private state and lost values (CHANGELOG, Fixed) |
| Version | 3.1.0, the first tag | the version the design documented throughout; nothing was tagged or published before |
| Field maps | keyed by target; source, rules and default optional | one entry per target; the shape attributes and configuration files give (ADR-001) |
| Missing and null | a missing source reaches the rules as null but never writes a null | `coalesce` and `default_value` must see it; a sparse source must not erase a target (ADR-002) |
| Object targets | an instance the caller builds, written as a copy | no constructor skipped, no property left uninitialized by the mapper, readonly targets work (ADR-003) |
| Reading private state | only where an outgoing `#[Map]` opts it in, through the Inspection ports | mass exposure of the design (ADR-003) |
| Writing | publicly settable or incoming-declared properties only, type-checked | mass assignment and reflection's coercion (ADR-003) |
| Target declarations | read by reflection on the class, without values | the inspector refuses uninitialized annotated properties, and empty targets have them (ADR-003) |
| Declaration sides | `target` set: outgoing; `source` set: incoming; neither: both | one class can serve as source and target; both set is refused |
| Unknown source-declared targets | skipped | one source may feed several targets; a closed existing property throws |
| Unconvertible values | returned unchanged | data problems are the validator's to refuse; the target's type check catches what does not fit (ADR-005) |
| Code block | 3700–3799 under MAP, the lowest free block after NRM | registry rule 3 |
| Toolchain | KaririCode Devkit 1.3.1; complexity, secret scan and SBOM from the devkit | the shared checks live in the devkit since 1.3.0 (ADR-007) |
| Psalm | `NoInterfaceProperties` suppressed | Psalm 6.19 does not model PHP 8.4 interface properties; PHPStan and PHP check them (ADR-007) |
| PER-CS 3.1 | checked with `@PER-CS3.0` | PHP-CS-Fixer 3.95 implements 3.0 (E-046) |

## 7. Mutation Testing

Infection 0.35.10 with `infection.json5`: every default mutator on
`src`, the unit and integration suites, only the test cases that cover
each mutant, a 5 s time-out. Timed-out and errored mutants count as
detected.

| Run | Since the previous run | Mutants | Escaped | MSI | Covered-code MSI |
|---|---|---|---|---|---|
| 1 | first measurement | 844 | 23 | 97.27 % | 97.27 % |
| 2 | tests: directional ignores on both sides, an outgoing declaration before an incoming one on a target, a static property first on a target, a get hook read once, target fields in the started event, two parameters of one definition, a flat dotted key holding null, accented capitals; code: the redundant writable filter of closed properties, `PublicProperty::readable()` private, `SourcePath` recursive | 842 | 5 | 99.41 % | 99.41 % |
| 3 | a test of an attribute of another class handed to `MapDeclarations`; documentation | 843 | 5 | 99.41 % | 99.41 % |

Run 3 is this record's. The escaped mutants are equivalent:

| File | Escaped | Why equivalent |
|---|---|---|
| `Core/MapperEngine.php` | 2 | the divisor that turns nanoseconds into milliseconds, 1,000,000, changed by one: the duration moves by one part per million |
| `Core/MapDeclarations.php` | 1 | `ignored()` marks a property with true; callers read the keys only, so false marks it as well |
| `Core/MappingPlan.php` | 1 | the `source` of a convention field map removed: the engine reads the target's own name, which is the same property |
| `Core/PropertyType.php` | 1 | the `(string)` cast of `get_parent_class()`: a property typed `parent` exists only in a class that has one, so the call never returns false |

## 8. Open Items

| # | Item | Closes when |
|---|---|---|
| 1 | G3: independent review for P0 findings | a second reviewer signs off |
| 2 | Closed 2026-12-06: kariricode/exception 2.0.3 lists MAP 3700–3799 as claimed, with its codes; `composer.json` requires ^2.0.3, the lock holds 2.0.3, and `CodeBlockRegistryTest` requires the claim (the runs cited above used 2.0.2) | closed |
| 3 | Release v3.1.0 and the Packagist submission | the maintainer tags the release and submits it |
| 4 | Escaped mutants (§7) | each is killed by a test or stays documented as equivalent |

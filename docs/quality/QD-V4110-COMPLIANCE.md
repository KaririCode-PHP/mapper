# QD-V4110-COMPLIANCE: kariricode/mapper

Quality record of version 4.3.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`62490957c`](https://github.com/KaririCode-PHP/mapper/commit/62490957cc8fe4c6af5ded633b2bcf920407d961),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 97 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 190 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 52 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | mapper-map: 104,639,085 opcache (-3.72%), 84,462,416 jit (-2.59%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 427 tests, 4,618 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (602 of 602), domain 100.00% (429 of 429); branches: 98.09% (667 of 680), domain 97.87% (597 of 610) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 99%, 1,039 mutants, 5 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 41 tests, 3,472 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 65 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 37 run, 2 illustrative | pass |

## Reproduction

[CI run 52397756286](https://github.com/KaririCode-PHP/mapper/actions/runs/52397756286) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`a734bf5d6ec182807de785eb9a7d8a9a821c0dca`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review compared the documents with the code, and its corrections are in. This review read every later change, the README, SECURITY.md and the 4.3.0 changelog section, and ran the README object example with the real kariricode/property-inspector. It corrected the sentences on kariricode/exception and a pointer to an old mutation result. |
| G3: a manual review for P0 issues | Accepted, no P0 | The earlier manual review found no critical defect, and src/ has not changed since. This review tried numbers, dates, time zones and closed properties with hostile values on kariricode/exception 3.0.1 and built the 38 named constructors of the exceptions: every hostile value was refused or left unchanged, as documented. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 2 agree in composer.json, README, SPEC-001 and SECURITY.md. The earlier review checked the threat table and the ASVS map against code and tests; neither they nor the code changed since. |

The decision covers the commits after that revision as well: they add 3 corrections of documents in the reviewer's own words and this record,
and change nothing else.

A value that a rule cannot convert is passed on unchanged, and objects inside objects are not mapped: the README limits name both. One point stays open: cast_int leaves a whole number that is written with a point or an exponent as text when a float cannot hold its digits. The full test suites, the static analysis and the mutation testing were not repeated by the reviewer.

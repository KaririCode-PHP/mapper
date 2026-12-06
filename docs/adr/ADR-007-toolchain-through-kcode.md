# ADR-007: Quality Gates through KaririCode Devkit 1.3.1

## Status

Accepted — V3.1.0

## Date

2026-12-06

## Context

The 3.1 design listed PHP-CS-Fixer, PHPStan and PHPUnit in
`require-dev`, with no lock, no Psalm, mutation, complexity or security
gate, and no CI. Spec V4.3.3 §29.1 names eight gates and §32 a pinned
supply chain; the KaririCode libraries run them through KaririCode
Devkit (`kcode`), which since 1.3.0 also ships the complexity check, the
secret scan and the SBOM.

### Prior Art

- kariricode/normalizer, kariricode/transformer and kariricode/parser
  ADR-007: no `require-dev`, Docker or Makefile; kcode installs the
  toolchain pinned in `devkit.php` and runs it with the root configs.

## Decision

- `devkit.php` pins PHPUnit 11.5.56, PHPStan 2.3.7 with
  phpstan-strict-rules 2.1.2, phpstan-phpunit 2.1.4 and
  tomasvotruba/cognitive-complexity 1.2.0, Psalm 6.19.1, PHP-CS-Fixer
  3.95.27 and Infection 0.35.10, with `root_configs` on.
- `composer check` runs style, PHPStan (level max on `src` and `tests`),
  Psalm (level 1), `kcode complexity` against
  `tools/complexity-baseline.json`, the three suites and mutation
  testing (MSI ≥ 80); `composer security` validates the manifest,
  audits both locks and runs `kcode secret:scan` with its self-test;
  `composer sbom` runs `kcode sbom`.
- CI pins kcode 1.3.1 by version and SHA-256 and every action by commit
  SHA, runs the gates on PHP 8.4 and the suites on PHP 8.5 with the
  lowest dependencies, and reviews dependencies on pull requests.
- Psalm 6.19 does not model PHP 8.4 interface properties:
  `NoInterfaceProperties` is suppressed in `psalm.xml`, as in the other
  processing libraries; PHP and PHPStan check those properties.

## Consequences

### Positive

- Every contributor and CI run the same tools at the same versions.
- The package carries no development dependency.

### Negative

- Contributors install kcode once.

## Alternatives Considered

- **`require-dev`:** the 3.1 design's state; versions drift between
  libraries and pollute the dependency graph of applications.

## References

- KaririCode Specification V4.3.3 §29, §32.
- KaririCode Devkit 1.3.1.

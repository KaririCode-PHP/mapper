# Exception 3 compatibility

Historical record. From 4.3.0 on, the package requires `kariricode/exception` ^3.0 only.

> This record was written while the change was prepared, on the revisions and versions it names.
> It is history: version 4.3.0 carries the change, and [QD-V4110-COMPLIANCE](QD-V4110-COMPLIANCE.md) holds the
> gates and the decisions of that release.

The runtime dependency range accepts published Exception 3.x alongside the
existing 2.x range. The exact manifest conformance assertion follows the new
range. No runtime source or benchmark was changed. The committed lock retains
Contract 2.16.0 and Exception 2.1.10; Composer 2.11.4 regenerated its metadata.
A separate actual Composer installation selected Contract 2.17.3 and Exception
3.0.0; the original dependency versions were restored afterward.

| Check | Existing lock | Published Exception 3 |
| --- | --- | --- |
| PHPUnit (PHP 8.4.29) | 411 tests / 4544 assertions | 411 tests / 4562 assertions |
| PHPStan maximum | PASS | PASS |
| Psalm level 1 | PASS | PASS |
| Executable documentation | 2 passed, 2 illustrative | 2 passed, 2 illustrative |
| OPcache instructions | 104639085 (-3.7183%) | 104639085 (-3.7183%) |
| JIT instructions | 84384416 (-2.6847%) | 84384416 (-2.6847%) |

The performance lanes use the unchanged instruction baseline, PHP 8.4.28,
Valgrind 3.24.0 and the existing 1% tolerance; both installations produce
identical steady instruction counts. The alternative dependency audit passed.
DevKit 1.14.2 PHAR SHA-256:
e327eee05cedd853e5a043468ea4ba194b322067cb03e8df3648e28e92eba637.

These are local compatibility results, not an admission verdict. Fresh CI,
security and other independent admission evidence remain required.

# ADR-008: Specification 4.8.1: One Rule per Named Constructor, Typed Failure Data, a Map Lane

## Status

Accepted — V4.1.0; amends ADR-004 (codes and families stay as it set them)

## Date

2026-12-17

## Context

KaririCode Specification 4.8.1 gives a failure class its shape (§8.4,
E-073, E-074): one named constructor per rule, none taking a part of its
text from its caller; what a handler needs in typed properties; a private
constructor, or, where a class inherited the public constructor of its
`kariricode/exception` base, one declared `@deprecated <version> Private in
<next major>` in the next minor release (`kariricode/exception` ADR-006);
the exception built at the line that finds the fault, never by a helper
that returns it; and a message that never repeats a rejected value
(E-047). An inline override of an analyser names the tool limitation
beside it (E-077), and a component on the request path declares
instruction lanes that read what they produce (§13.4, E-078, E-094).

4.0.0 had four named constructors that took a text:
`InvalidMappingException::invalidFieldMap($target, $reason)`, called for
four rules; `InvalidAttributeException::invalidArguments($property,
$reason)`, for three; `InvalidRuleException::invalidDefinition($field,
$reason)`, for four; and `invalidParameter($field, $parameter, $expected,
$given)`, for eleven, some of which put the rejected value in `$given`: a
precision of -1, an output of `'array'`, a time zone of `'Mars/Olympus'`.
A definition with unknown keys listed them. `RuleContext::invalid()` built
the exception that its callers threw, so the exception reported the
helper's line. The six classes inherited the public constructor of their
base, and none carried typed data. Of sixteen inline `@var` tags, none gave
a reason and one changed nothing. Mapping, which an application does on the
requests it serves, had no lane.

## Decision

1. **One rule per named constructor.** `InvalidMappingException` gains
   `fieldMapNotKeyedByName()`, `sourcePathEmpty()`, `definitionMalformed()`
   and `definitionKeyUnknown()`; `InvalidAttributeException` gains
   `mapSetsSourceAndTarget()`, `mapSourceEmpty()` and `mapTargetEmpty()`;
   `InvalidRuleException` gains `rulesNotAList()`, `ruleMalformed()`,
   `ruleNameMissing()`, `ruleParametersNotAMap()`, one per parameter type
   (`parameterNotAnInteger()`, `parameterNotAString()`,
   `parameterNotABoolean()`, `parameterNotAnArray()`), `parameterEmpty()`,
   `parameterNotAList()`, `parameterListHoldsANonName()`,
   `parameterBelowMinimum()`, which takes the minimum as a number,
   `enumClassInvalid()`, `dateOutputInvalid()` and `timezoneInvalid()`.
   Every call site throws them, and `RuleContext::invalid()` goes, so each
   exception reports the line that found the fault (E-074). The four that
   take a text are deprecated until 5.0.0 and keep their 4.0.0 behaviour.
2. **No rejected value in a message (E-047).** A rule's message names the
   field and the parameter, and for a wrong type the type given, but not the
   value: the precision, the output and the time zone that 4.0.0 repeated
   are gone, and so are the unknown keys of a definition.
3. **Typed failure data**, `public private(set)`, set after `new self`:
   `InvalidRuleException::$alias`, `$field`, `$parameter`, `$minimum`,
   `$givenType`; `InvalidMappingException::$target`;
   `InvalidAttributeException::$property`, `$source`, `$target`,
   `$declaredBy`; `ConfigurationException::$serviceId`, `$resolvedType`;
   `PropertyMismatchException::$property`, `$givenType`, `$class`;
   `UnsupportedInputException::$givenType`.
4. **Constructors.** The six classes declare the constructor they
   inherited, with `@deprecated 4.1.0 Private in 5.0.0`.
5. **Inline overrides.** Removing all sixteen was tried: without the
   `@var mixed $source` of `MapperEngine` nothing changes, so it goes; each
   of the other fifteen still hides a Psalm or PHPStan error and names the
   limitation: Psalm reports `MixedAssignment` for any mixed value, even one
   narrowed next, and neither analyser narrows an array's keys from a filter
   of its keys, or a list's items from a check of each in a loop.
6. **A map lane.** `mapper-map` maps the README's record 1,000 times per
   pass with its field map (a concat, two casts, a nested path and a
   default), reads the mapped fields, disables the cycle collector and
   fails when the count of mapped fields differs from the expected one.
   Instructions per steady pass on PHP 8.4.28,
   `tools/quality/devkit-instructions.json`:

   | Mode | 4.1.0 (baseline) | 4.0.0, same lane |
   |---|---|---|
   | opcache | 107,081,092 | 107,097,092 |
   | jit | 86,154,424 | 86,238,424 |

   The runs set `opcache.file_update_protection=0` through
   `PHP_INI_SCAN_DIR`: with its default of 2 seconds, Devkit 1.9.0 can count
   about 240,000 more instructions in the first lane of a run.
7. **What waits for 5.0.0.** A class for each failure (`ExceptionShapeTest`
   lists the two classes with several codes), the private constructors and
   the removal of the deprecated named constructors.

## Consequences

- A handler reads the field, the parameter, the minimum or the type given
  from typed properties; messages are not part of the compatibility promise
  (§32.3).
- A 4.0 caller of `new` on the six classes and of the deprecated named
  constructors keeps working until 5.0.0.
- `composer perf-cachegrind` gates the cost of a mapping, where Valgrind is
  installed.

## Alternatives Considered

1. **One named constructor that takes the expected type from an enum** —
   rejected: one constructor would state many rules, and §8.4 asks for one
   rule each.
2. **Keep `RuleContext::invalid()`, returning the exception** — rejected:
   the exception would report the helper's line (E-074), and §8.4 allows no
   method outside an exception that returns one.
3. **Private constructors in 4.1.0** — rejected: `new` on the six classes
   would break inside 4.x (§32.3).

## References

- KaririCode Specification 4.8.1 §8.4, §13.3, §13.4, §29.2, §32.3; errata
  E-047, E-073, E-074, E-077, E-078, E-094
- `kariricode/exception` SPEC-001 §2.3 and §4; its ADR-006
- ADR-001, ADR-004, ADR-007

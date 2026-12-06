# ADR-005: Conversions without Loss

## Status

Accepted — V3.1.0

## Date

2026-12-06

## Context

The 3.1 rules converted whatever PHP's casts accepted: `cast_int` cut
1.9 to 1 and saturated `"99999999999999999999"` at PHP_INT_MAX,
`cast_bool` turned every non-zero int into true, `cast_string` wrote
0.1 + 0.2 as `"0.3"`, `cast_float` rounded ints past 2^53,
`datetime_convert` read `"tomorrow"` and moved 30 February to 2 March,
`concat` wrote arrays as `"Array"`, `flatten_collection` overwrote items
with equal keys and `filter_collection` dropped the keys of maps.
`camel_to_snake` split acronyms letter by letter.

### Prior Art

- kariricode/normalizer ADR-002 and ADR-008, kariricode/transformer
  ADR-002: a value a rule cannot convert is returned unchanged; dates
  are read strictly in a known zone; floats are written in their
  shortest exact form.

## Decision

- A rule converts only what it can without loss and returns anything
  else unchanged: `cast_int` takes whole numbers in range (2.0 and
  `"3e1"` included), `cast_float` ints a float holds exactly and finite
  numbers, `cast_bool` 1, 0 and the words of a closed list, `cast_string`
  scalars, null and Stringable objects, with floats in the shortest form
  that reads back as the same float.
- `datetime_convert` reads text with `createFromFormat('!' . format)`
  and refuses any warning (impossible dates, trailing characters), in
  `timezone` (UTC unless set) when the text has no offset; timestamps
  are instants in that zone.
- `enum_convert` writes cases as values or names and reads values back
  only as cases that equal them exactly.
- Collection rules keep every item: `flatten_collection` returns a list,
  `filter_collection` keeps the keys of a map, `map_each` keeps the keys
  of the list.
- The case rules split words with Unicode classes and case changes, so
  acronyms stay whole and accents survive.
- `cast_float`'s `precision` is the one loss, and only on request.

## Consequences

### Positive

- A mapped value is what the source said, or the source's value itself;
  a value that did not convert fails the target's type check instead of
  being written as something else.

### Negative

- Form input such as `"1"` for an int-backed enum needs `cast_int`
  before `enum_convert`.

## Alternatives Considered

- **PHP's casts:** short, and silently wrong on the inputs above.
- **Throw on a value that does not convert:** a rule would stop a whole
  mapping because of the data; the validator refuses data, the mapper
  moves it.

## References

- KaririCode Specification V4.3.3 §19, §24.
- PHP manual: `is_numeric()`, `FILTER_VALIDATE_INT`,
  `DateTimeImmutable::createFromFormat()`, `var_export()`.
- SPEC-002.

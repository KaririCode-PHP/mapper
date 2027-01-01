# SPEC-002: KaririCode\Mapper 4.x — Rule Reference

- **Version:** 4.x
- **Rules:** 17, all registered by `InMemoryRuleRegistry::withDefaults()`

Every rule reads its parameters before the value, through the typed
readers of SPEC-001 §4: a missing required parameter throws
`InvalidRuleException` 3704, a parameter of the wrong type or value
3705, whatever the value. "Unchanged" means the value given is returned
as it is (`===`). A missing source field reaches the rules as null.

## 1. Types (`Core\Rule\Type`)

| Alias | Name | Parameters |
|---|---|---|
| `cast_int` | `type.cast_int` | — |
| `cast_float` | `type.cast_float` | `precision` (int ≥ 0) |
| `cast_string` | `type.cast_string` | — |
| `cast_bool` | `type.cast_bool` | — |

**`cast_int`** (ADR-005). An int stays; a finite float without fraction
inside the int range, and a numeric string (`is_numeric()`, so
surrounding whitespace and exponents) whose number is such a whole
number, become that int (`"3e1"` is 30, `"2.0"` is 2), with every digit
of the text, past 2^53 too (`"9007199254740993.0"`). Fractions, strings
and floats past the int range, booleans, null and other values are
unchanged.

**`cast_float`**. A finite float, an int of magnitude up to 2^53, and a
numeric string whose number is finite become a float; with `precision`,
rounded half away from zero to that many decimals. Larger ints, INF,
NAN, booleans, null and other values are unchanged.

**`cast_string`**. A string stays; an int becomes its decimal form, a
finite float the shortest form that reads back as the same float
(`var_export()`: `"0.30000000000000004"`, `"1.0"`), a Stringable its
`__toString()`, true `"1"`, false and null `""`. Arrays, other objects,
INF and NAN are unchanged.

**`cast_bool`**. A bool stays; 1 is true and 0 false; a string trimmed
and lower-cased that is `true`, `yes`, `1` or `on` is true, `false`,
`no`, `0`, `off` or empty is false. Other ints, floats, strings, null
and other values are unchanged.

## 2. Values (`Core\Rule\Value`)

| Alias | Name | Parameters |
|---|---|---|
| `default_value` | `value.default` | `default` (required, any value), `treat_empty` (bool, false) |
| `concat` | `value.concat` | `fields` (required, a list of non-empty source paths), `separator` (string, `' '`) |
| `split` | `value.split` | `separator` (non-empty string, `','`), `index` (int ≥ 0) |
| `coalesce` | `value.coalesce` | `fallback_fields` (required, a list of non-empty source paths) |

**`default_value`**. Null, and with `treat_empty` the empty string,
becomes `default`; other values are unchanged.

**`concat`**. The value and the values at `fields`, in order, are joined
with `separator`. Strings, ints, floats (as in `cast_string`) and
Stringable objects take part; null, missing fields and empty strings are
left out. When the value or a field holds anything else, the value is
returned unchanged.

**`split`**. A string is split at `separator` and each part trimmed;
without `index` the result is the list of parts, with it the part at
that position, or null when there is none. Other values are unchanged.

**`coalesce`**. A value that is not null is returned; otherwise the
first of `fallback_fields` that exists and is not null, or null.

## 3. Objects (`Core\Rule\Object`)

| Alias | Name | Parameters |
|---|---|---|
| `datetime_convert` | `object.datetime_convert` | `format` (non-empty string, `DATE_ATOM`), `output` (`auto`, `string` or `object`; `auto`), `timezone` (an identifier, UTC) |
| `enum_convert` | `object.enum_convert` | `enum_class` (an enum) |
| `nested_map` | `object.nested_map` | `path` (required, non-empty string) |

**`datetime_convert`** (ADR-005). A `DateTimeInterface`, converted to
`timezone` first when that parameter is set, becomes its text in
`format` (`auto`, `string`) or a `DateTimeImmutable` (`object`). A
string (`auto`, `object`) is parsed with `'!' . format` in `timezone`
when it names no offset; a NUL byte and any parser warning or error leave
it unchanged; with `string` it is unchanged. An int is the Unix timestamp
of an instant in `timezone`: a `DateTimeImmutable` (`auto`, `object`) or
its text (`string`). Other values are unchanged.

**`enum_convert`**. A backed case becomes its value, a pure case its
name, whatever the parameters. With `enum_class`, a value equal (`===`)
to a case's value, or a pure case's name, becomes that case. Other
values are unchanged.

**`nested_map`**. An array or object is walked along `path` as in
SPEC-001 §4; the value found is returned, or null when the path is
missing. Other values are unchanged.

## 4. Collections (`Core\Rule\Collection`)

| Alias | Name | Parameters |
|---|---|---|
| `map_each` | `collection.map_each` | `field` (required, non-empty string) |
| `flatten_collection` | `collection.flatten` | `depth` (int ≥ 1, 1) |
| `filter_collection` | `collection.filter` | `remove_null` (bool, true), `remove_empty` (bool, false) |

**`map_each`**. Each item of an array that is an array or an object
becomes the value at `field` (a path), or null when missing; other items
stay; keys are kept. Other values are unchanged.

**`flatten_collection`**. The items of nested arrays are lifted into one
list, `depth` levels deep; every item is kept and keys are dropped.
Other values are unchanged.

**`filter_collection`**. Items that are null (`remove_null`) or the
empty string (`remove_empty`) are dropped; a list is reindexed, a map
keeps its keys; nested arrays are not walked. Other values are
unchanged.

## 5. String Formats (`Core\Rule\Format`)

| Alias | Name | Parameters |
|---|---|---|
| `snake_to_camel` | `format.snake_to_camel` | — |
| `camel_to_snake` | `format.camel_to_snake` | — |
| `prefix` | `format.prefix` | `prefix` (required, non-empty string), `strip` (bool, false) |

**`snake_to_camel`**, **`camel_to_snake`**. A string is split into words
at every character that is not a letter, a combining mark or a digit and
at case changes (an acronym is one word; digits stay with the word
before them); camelCase lower-cases the first word and capitalizes the
others, snake_case lower-cases every word and joins them with `_`
(multibyte-aware). A string without words, and other values, are
unchanged.

**`prefix`**. A string gets `prefix` in front; with `strip`, a string
that starts with `prefix` loses it and any other string is unchanged.
Other values are unchanged.

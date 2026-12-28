# KaririCode Mapper

[![CI](https://github.com/KaririCode-PHP/mapper/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/mapper/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/mapper)](https://packagist.org/packages/kariricode/mapper)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Maps objects and arrays through #[Map] declarations and per-field rule pipelines, with type-checked object copies.

Every layer has its own shape for the same data: a request DTO is not the
entity, and the entity is not what the API returns. Code that copies one into
the other field by field is repetitive, and a cast in the wrong place changes a
value without anyone noticing. This library lets you declare the copy instead:
where each field comes from, and which rules convert it.

Use it to fill entities or commands from request DTOs, build response views
from entities, rename and cast the fields of a decoded payload, or map records
between two systems. It works on arrays, and on objects through attributes. It
needs no framework and no running service.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Field maps](#field-maps)
- [Rules](#rules)
- [Objects](#objects)
- [Results and events](#results-and-events)
- [Integrations](#integrations)
- [Limits](#limits)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

Mapping starts from the target: each target field names its source and the
rules its value passes through. With arrays you write that as a field map; with
objects you declare it with `#[Map]` on either class, and public properties of
the same name are copied without a declaration. The target you pass in never
changes: you receive a copy.

| You want to | Use | See |
|---|---|---|
| turn a request DTO into an entity or a command | `#[Map]` on the DTO, or on the target | [Objects](#objects) |
| build a readonly response view from an entity | `#[Map]` on the view | [Objects](#objects) |
| rename, cast and flatten the fields of a JSON payload | a field map | [Usage](#usage) |
| fill one field from several, or from the first that has a value | `concat`, `coalesce` | [Rules](#rules) |
| map records inside an import or a queue consumer | the pipeline processors | [Integrations](#integrations) |

The mapper copies and converts; it does not decide whether a value is
acceptable. That is the work of kariricode/validator. For writing an object as
plain data and reading it back from the same rules there is
kariricode/normalizer, and for rows of a database kariricode/orm. Building the
target instance stays with the application.

## Features

**Two ways to map**

| | Field map | `#[Map]` declarations |
|---|---|---|
| From | an array, or objects inside it by dotted path | an object |
| To | an array of named fields | a copy of an object you pass in, readonly classes included |
| Declared in | an array you write | the source class, the target class or both; public properties of the same name need nothing |
| Type check | none; the rules convert | every value must fit its property, without coercion |
| Needs | this package | kariricode/property-inspector or your own implementation of two ports |
| Section | [Field maps](#field-maps) | [Objects](#objects) |

**Conversions**: 17 built-in rules, chained per field. [Rules](#rules) lists them.

- **Casts** to int, float, string and bool that never cut a fraction or guess a
  word; the value comes back unchanged instead
  ([ADR-005](docs/adr/ADR-005-conversions-without-loss.md)).
- **Values from several fields**: a default, the first field that is not null,
  fields joined into one, one string split into parts.
- **Dates and enums**: text or timestamps to dates and back, in a format and
  time zone you name; enum cases to values and back.
- **Nested data**: the value at a path inside an array or object, one field out
  of each record of a list, nested lists flattened, empty items removed.
- **Text**: snake_case and camelCase, a prefix added or removed.
- **Your own rules**: register a rule under an alias, or put an instance in the
  map. The readers that the built-in rules use for paths, numbers, dates, text
  and parameters are public ([Field maps](#field-maps)).

**Control over what is copied**

- **Private state stays private**: a private property is read or written only
  where a declaration opens it, and any property can be ignored
  ([Objects](#objects)).
- **Missing and null are told apart**: a default fills a gap, a null does not
  overwrite the target unless you ask for it ([Field maps](#field-maps)).
- **Mistakes in a map are found early**: an unknown alias or key throws before
  the data is read
  ([ADR-001](docs/adr/ADR-001-rules-registry-and-checked-field-maps.md)).
- **Record of mappings and events**: which rule changed which value, and an
  optional observer for the start and end of each call
  ([Results and events](#results-and-events)).

**Integrations** ([details](#integrations))

- **Pipelines**: a processor for arrays and one for objects, for
  kariricode/processor-pipeline or any consumer of the kariricode/contract
  `Processor` port.
- **Containers**: a service provider for kariricode/contract containers, which
  kariricode/framework boots without configuration.

## Requirements

PHP 8.4 or later, with the mbstring extension.
Composer installs kariricode/contract and kariricode/exception (2.0.3 or
later, or 3.x).

## Installation

```bash
composer require kariricode/mapper
composer require kariricode/property-inspector   # only for mapping objects
```

## Usage

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\Mapper\Core\MapperEngine;

$engine = new MapperEngine();

$fields = $engine->map(
    ['first_name' => 'Walmir', 'last_name' => 'Silva', 'age' => '41', 'newsletter' => 'yes', 'address' => ['city' => 'Crato']],
    [
        'fullName' => ['source' => 'first_name', 'rules' => [['concat', ['fields' => ['last_name']]]]],
        'age' => ['rules' => ['cast_int']],
        'newsletter' => ['rules' => ['cast_bool']],
        'city' => 'address.city',
        'role' => ['default' => 'member'],
    ],
)->mapped;

assert($fields === [
    'fullName' => 'Walmir Silva',
    'age' => 41,
    'newsletter' => true,
    'city' => 'Crato',
    'role' => 'member',
]);
```

`$fields` holds the five target fields with their types: the age is an int, the
city came from the nested address, and the role from its default.

## Field maps

A field map is keyed by **target field**; each definition names where
the value comes from and what happens to it:

| Definition | Meaning |
|---|---|
| `'city' => 'address.city'` | copy the value at a source path |
| `'age' => ['rules' => ['cast_int']]` | the source path is the target's own name |
| `['source' => 'born', 'rules' => [...], 'default' => ...]` | all three keys; each is optional |

- Source paths walk nested arrays and the **public** properties of
  objects with dots (`customer.address.city`); a key that contains dots
  itself is matched first. Target names are literal keys.
- A rule is an alias, a `MappingRule` instance, or
  `[alias or rule, parameters]`; rules run in order, each on the
  previous one's output.
- `default` stands in for a missing or null source before the rules
  run; a missing source reaches the rules as null, so `coalesce` and
  `default_value` can fill it.
- A field whose value ends up null is left out, so a target keeps the
  value it had; with `MapperConfiguration(allowNullOverwrite: true)` a
  null the source holds is written. A missing source never writes a
  null.
- Register your own rules under an alias:
  `$registry = InMemoryRuleRegistry::withDefaults(); $registry->register('cents', new CentsRule());`
  and pass it to the engine.

## Rules

| Alias | What it does | Parameters |
|---|---|---|
| `cast_int` | whole numbers and numeric strings that hold one to int; a fraction is never cut | — |
| `cast_float` | numbers and numeric strings to float; ints past 2^53 stay | `precision` (rounds) |
| `cast_string` | scalars, null and Stringable to text; floats digit for digit | — |
| `cast_bool` | 1, 0 and the words true/yes/1/on, false/no/0/off/"" to bool | — |
| `default_value` | null, and on request `''`, to a default | `default` (required), `treat_empty` |
| `concat` | the value joined with other source fields | `fields` (required), `separator` (`' '`) |
| `split` | a string to its trimmed parts, or one part | `separator` (`','`), `index` |
| `coalesce` | the value, or the first other source field that is not null | `fallback_fields` (required) |
| `datetime_convert` | dates to text and text or timestamps to dates, strictly | `format` (`DATE_ATOM`), `output` (`auto`, `string`, `object`), `timezone` |
| `enum_convert` | cases to their values; values to cases of `enum_class` | `enum_class` |
| `nested_map` | an array or object to the value at a path inside it | `path` (required) |
| `map_each` | each record of a list to one of its fields | `field` (required) |
| `flatten_collection` | nested arrays to one list, keeping every item | `depth` (1) |
| `filter_collection` | arrays without null and, on request, `''` | `remove_null` (true), `remove_empty` |
| `snake_to_camel` | strings to camelCase | — |
| `camel_to_snake` | strings to snake_case, acronyms kept whole | — |
| `prefix` | a prefix added, or stripped | `prefix` (required), `strip` |

Values a rule does not handle, and values it cannot convert (`1.9` for
`cast_int`, `"2026-02-30"` for `datetime_convert`, an array for
`concat`), are returned unchanged.
[SPEC-002](docs/spec/SPEC-002-rule-reference.md) gives each rule's exact
behaviour.

## Objects

A request DTO becomes an entity, and the entity a readonly view:

```php
// illustrative — needs kariricode/property-inspector, the suggested implementation of the Inspection ports
use KaririCode\Mapper\Attribute\Map;
use KaririCode\Mapper\Core\AttributeMapper;
use KaririCode\Mapper\Core\MapperEngine;
use KaririCode\PropertyInspector\Core\ReflectionChangeApplier;
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;

final class SignUp
{
    #[Map(target: 'fullName')]
    public string $name = '';

    #[Map(rules: ['cast_int'])]                   // to the target's "age"
    public string $age = '';

    #[Map(ignore: true)]                          // never read
    public string $csrfToken = '';

    public string $email = '';                    // public: mapped by name

    private string $password = '';                // private, undeclared: never read
}

final class Customer
{
    public string $fullName = '';

    public int $age = 0;

    public string $email = '';

    #[Map(source: 'email')]                       // private: opened by its declaration
    private string $login = '';
}

final readonly class CustomerView
{
    public function __construct(
        #[Map]
        public string $fullName = '',
        #[Map(source: 'age', rules: ['cast_string'])]
        public string $age = '',
        public string $role = 'member',           // readonly, undeclared: never written
    ) {}
}

$mapper = new AttributeMapper(new MapperEngine(), new ReflectionPropertyInspector(), new ReflectionChangeApplier());
$customer = $mapper->map(source: $signUp, target: new Customer())->object;      // a new Customer
$view = $mapper->map(source: $customer, target: new CustomerView())->object;   // a new CustomerView
```

- **Reading.** The source's public properties are read as client code
  reads them (get hooks run); a private or protected property only when
  a declaration on it applies where its class is the source.
- **Writing.** A target property is written when it is publicly
  settable (public, not readonly, no `private(set)`) or carries a
  declaration that applies where its class is the target. Readonly
  classes therefore declare what they receive.
- **Sides.** `#[Map(target: …)]` applies only where its class is the
  source, `#[Map(source: …)]` only where it is the target, and a
  declaration that names neither on both sides, its rules included
  (`SignUp::$age` above casts to int on its way out, and would on its
  way in); one class can be the source of one mapping and the target of
  another.
- **Precedence.** A source declaration wins over the target's own for
  the same property; convention fills what is left, between a public
  source property without a declaration and a publicly settable target
  property of the same name.
- **Refusals.** A source declaration naming a target property that
  exists but is closed to writes, two declarations filling one property,
  contradictory arguments and two classes with nothing to map throw
  `InvalidAttributeException`; a source declaration naming a property
  the target does not have is skipped, so one source can feed several
  targets.
- **Types.** A mapped value must fit its property without coercion:
  `"41"` does not fit an `int` — reflection would cast it — so
  `PropertyMismatchException` is thrown. Converting is the rules' job.
- **The target is an instance**, never a class name: you build it, so
  its constructor runs and the properties nothing maps keep what you
  gave them. `map()` returns a `MappedObject` with the copy (the target
  itself when nothing was written) and the `MappingResult`.

## Results and events

`map()` returns a `MappingResult` with `source`, `mapped` and `mappings`
(one `FieldMapping` per rule that changed a value, when
`MapperConfiguration::$trackMappings` is on, the default), and `get()`,
`has()`, `mappedFields()`, `mappingsFor()` and `transformationCount()`.
An observer receives a `MappingStartedEvent` (target fields, timestamp)
and a `MappingCompletedEvent` (result, duration in ms) per call:

```php
use KaririCode\Mapper\Core\MapperEngine;

$engine = new MapperEngine(observer: static fn(object $event) => $dispatcher->dispatch($event));
```

Results and the completed event hold the data: log fields and counts,
not values.

## Integrations

```php
// illustrative — needs kariricode/processor-pipeline, a serializer, your field maps and your container
use KaririCode\Mapper\Integration\MappingProcessor;
use KaririCode\Mapper\Integration\ObjectMappingProcessor;
use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;

// kariricode/processor-pipeline, or anything that takes a contract Processor
$import = new Pipeline([new DeserializationProcessor($serializer, 'json'), new MappingProcessor($engine, $fieldMaps), $validate]);
$command = new Pipeline([$validateRequest, new ObjectMappingProcessor($mapper, new CreateCustomer())]);

// a kariricode/contract container
(new MapperServiceProvider())->register($container);
```

The provider binds the registry, the engine and the `AttributeMapper` as
singletons (bind a `PropertyInspector` and a `PropertyChangeApplier` for
it). `ObjectMappingProcessor` fills a new copy of its prototype per
input.

kariricode/framework 6.1 boots `MapperServiceProvider` without being told: the
package declares it under `extra.kariricode.providers` of its
composer.json, and `PackageManifest` reads it from the installed
packages. An application that needs another configuration passes its own
instance to `PackageManifest::providers()`, which takes the place of the
declared one.

## Limits

- Objects inside objects are not mapped: a property that holds another DTO is
  copied as it is. Map it with a call of its own, or write a rule for it
  ([SPEC-001](docs/spec/SPEC-001-mapping-engine.md)).
- One call maps one record; for a list, call the mapper per record. A field map
  writes a flat array: a dot in a target name is part of the name
  ([SPEC-001](docs/spec/SPEC-001-mapping-engine.md)).
- A value a rule cannot convert is passed on unchanged. An object refuses it by
  its property type; an array does not, so validate the mapped fields
  ([ADR-005](docs/adr/ADR-005-conversions-without-loss.md)).
- A misspelled parameter name of a rule is not refused: an optional parameter
  then keeps its default ([SPEC-001](docs/spec/SPEC-001-mapping-engine.md)).
- A typo in a source declaration's target name is skipped, not refused, because
  a source may feed targets that lack the property
  ([ADR-003](docs/adr/ADR-003-map-declarations-through-the-inspection-ports.md)).
- Numeric target names cannot be keys: PHP turns `'0'` into `0`, so target
  fields are names
  ([ADR-001](docs/adr/ADR-001-rules-registry-and-checked-field-maps.md)).
- The value alone does not tell "missing" from `null`: a rule calls
  `hasSourceField()` ([ADR-002](docs/adr/ADR-002-one-pipeline-per-field.md)).
- `#[Map]` declarations need an implementation of the Inspection ports, such as
  kariricode/property-inspector
  ([ADR-003](docs/adr/ADR-003-map-declarations-through-the-inspection-ports.md)).

## Errors

Every exception implements `MapperException` and carries a code from
MAP 3700–3799:

| Code | Exception | Family | Meaning |
|---|---|---|---|
| 3701–3705 | InvalidRuleException | Configuration | an alias registered twice or unknown, a malformed rule definition, a missing or invalid parameter |
| 3706 | InvalidMappingException | Configuration | a field map not keyed by target, or a definition the engine cannot read |
| 3720 | ConfigurationException | Configuration | a container binding of the wrong type |
| 3730 | PropertyMismatchException | Validation | a mapped value that does not fit its property, or a copy the applier refused |
| 3731–3734 | InvalidAttributeException | Configuration | contradictory `#[Map]` arguments, nothing to map, a closed target property, two declarations for one property |
| 3740 | UnsupportedInputException | Validation | a processor received input of the wrong kind |

Messages name fields, aliases, parameters, classes, properties and types
— never values. Each named constructor states one rule and sets typed data
that a handler reads instead of the message: `$field`, `$parameter`,
`$minimum`, `$givenType`, `$alias`, `$target`, `$property`, `$serviceId`…
(ADR-008).

## Conformance

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| [OWASP ASVS](SECURITY.md#asvs-50) | 5.0, level 2 |
| Error codes | MAP 3700–3799 |

The records of earlier versions stay in [docs/quality](docs/quality).

## Compatibility

The 35 public types tagged `@api` are covered: within 4.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.11.0 §32.3). The 17 types tagged `@internal` are implementation: other packages do not use them, and they may change in any release. Message texts, performance and cache or serialized formats are not part of the promise.

## Development

The quality gates run through
[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`), with
the configs committed at the root; there is no `require-dev`, Docker or
Makefile. Install once the release that [ci.yml](.github/workflows/ci.yml) pins
by version and SHA-256, then run:

```bash
composer install     # the runtime dependencies, from composer.lock
kcode init           # the toolchain pinned in devkit.php, into .kcode/
composer check       # style, PHPStan, Psalm, complexity, the three suites, mutation
composer security    # validate, audit of both locks, secret scan, fail-closed tests
composer perf-cachegrind  # the instructions of a mapping, where Valgrind is installed (ADR-008)
composer sbom        # CycloneDX 1.5 to sbom.cdx.json
```

| Gate | Result |
|---|---|
| Tests | unit, integration and conformance suites |
| Static analysis | PHPStan level max (strict and PHPUnit rules), Psalm error level 1 |
| Mutation testing | MSI recorded in [QD-V480](docs/quality/QD-V480-COMPLIANCE.md) |
| Instruction counts | the mapping lane within 1% of its baseline (§13.4) |
| Complexity | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4, cognitive ≤ 15 |

[CONTRIBUTING.md](CONTRIBUTING.md) lists every gate; design decisions are
in [docs/adr](docs/adr), the specification in [docs/spec](docs/spec).

## Documentation

- [SPEC-001: KaririCode\Mapper 4.x — The Engine](docs/spec/SPEC-001-mapping-engine.md)
- [SPEC-002: KaririCode\Mapper 4.x — Rule Reference](docs/spec/SPEC-002-rule-reference.md)
- [Architecture decision records](docs/adr) (8)
- [QD-V4110-COMPLIANCE: kariricode/mapper 4.3.0](docs/quality/QD-V4110-COMPLIANCE.md)
- [QD-V480-COMPLIANCE: kariricode/mapper](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/mapper](docs/quality/QD-V460-COMPLIANCE.md)
- [QD-V433-COMPLIANCE: kariricode/mapper 3.1.0](docs/quality/QD-V433-COMPLIANCE.md)
- [KaririCode\Mapper — Documentation](docs/README.md)

## Security

The mapper moves and converts values; it does not validate them.
Validate the result, declare on targets only what a source may set, and
keep `enum_class` to enums your application chose. See
[SECURITY.md](SECURITY.md) for the threat model and the ASVS 5.0
mapping.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/mapper/issues); pull requests
must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework

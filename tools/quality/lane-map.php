<?php

declare(strict_types=1);

/*
 * The workload of the lane mapper-map, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an application maps request data on
 * the requests it serves. Devkit passes the number of passes in $argv[1] and
 * counts the instructions of one steady pass. A pass maps the README's
 * record 1,000 times with its field map: a concat, two casts, a nested path
 * and a default. It reads every result (E-094), and a run whose count of
 * mapped fields differs from the expected one fails (ADR-008).
 */

use KaririCode\Mapper\Core\MapperEngine;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// mapper, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_MAPPINGS = 1_000;

$engine = new MapperEngine();
$record = ['first_name' => 'Walmir', 'last_name' => 'Silva', 'age' => '41', 'newsletter' => 'yes', 'address' => ['city' => 'Crato']];
$fieldMap = [
    'fullName' => ['source' => 'first_name', 'rules' => [['concat', ['fields' => ['last_name']]]]],
    'age' => ['rules' => ['cast_int']],
    'newsletter' => ['rules' => ['cast_bool']],
    'city' => 'address.city',
    'role' => ['default' => 'member'],
];

$passes = (int) ($argv[1] ?? 1);
$mapped = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    for ($i = 0; $i < LANE_MAPPINGS; ++$i) {
        $fields = $engine->map($record, $fieldMap)->mapped;
        $mapped += $fields['age'] === 41 && $fields['newsletter'] === true ? count($fields) : 0;
    }
}

if ($mapped !== $passes * LANE_MAPPINGS * 5) {
    fwrite(STDERR, sprintf("The lane mapped %d of %d fields.\n", $mapped, $passes * LANE_MAPPINGS * 5));
    exit(1);
}

<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Core\Rule\Object;

use KaririCode\Mapper\Contract\MappingContext;
use KaririCode\Mapper\Contract\MappingRule;
use KaririCode\Mapper\Core\RuleParameters;
use KaririCode\Mapper\Core\SourcePath;

// ── Rule: NestedMapRule ──────────────────────────────────────────────
// An array or object to the value at a dotted path inside it.
// ─────────────────────────────────────────────────────────────────────

/**
 * Walks 'path' (required; dots for nesting) into the value, through array
 * keys and the public properties of objects, and returns what it finds,
 * or null when the path does not exist, so the field is left out unless
 * a default follows. Private and protected properties are never read.
 * A value that is neither an array nor an object is returned unchanged.
 * A source path in the field map reaches the same values before the
 * rules; this rule reaches into what an earlier rule produced.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none beyond the get hooks of the public properties the
 * path walks.
 *
 * Example:
 *
 *     ['city' => ['source' => 'customer', 'rules' => [['nested_map', ['path' => 'address.city']]]]]
 *
 * References: ADR-003; SPEC-002 §3.
 *
 * @internal
 */
final readonly class NestedMapRule implements MappingRule
{
    #[\Override]
    public function map(mixed $value, MappingContext $context): mixed
    {
        $path = RuleParameters::nonEmpty($context, 'path');

        return is_array($value) || is_object($value) ? SourcePath::find($value, $path)[1] : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'object.nested_map';
    }
}

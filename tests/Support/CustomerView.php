<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

use KaririCode\Mapper\Attribute\Map;

// ── Support: CustomerView ────────────────────────────────────────────
// A readonly target: only declared properties open to the mapper.
// ─────────────────────────────────────────────────────────────────────

final readonly class CustomerView
{
    public function __construct(
        #[Map(source: 'name')]
        public string $fullName = '',
        #[Map(source: 'age', rules: ['cast_int'])]
        public int $years = 0,
        public string $role = 'guest',
    ) {}
}

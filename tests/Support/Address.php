<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

// ── Support: Address ─────────────────────────────────────────────────
// A value object with public and private state, for paths that walk objects.
// ─────────────────────────────────────────────────────────────────────

final class Address
{
    public function __construct(
        public string $city = 'Crato',
        public string $state = 'CE',
        private string $zip = '63100-000',
    ) {}

    public function zip(): string
    {
        return $this->zip;
    }
}

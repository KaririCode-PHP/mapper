<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

use Stringable;

// ── Support: Label ───────────────────────────────────────────────────
// A Stringable value.
// ─────────────────────────────────────────────────────────────────────

final class Label implements Stringable
{
    public function __construct(
        private string $text = 'KC',
    ) {}

    public function __toString(): string
    {
        return $this->text;
    }
}

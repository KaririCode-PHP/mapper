<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

// ── Support: Visibility ──────────────────────────────────────────────
// Public properties whose set visibility is narrower.
// ─────────────────────────────────────────────────────────────────────

final class Visibility
{
    public private(set) string $privateSet = '';

    public protected(set) string $protectedSet = '';
}

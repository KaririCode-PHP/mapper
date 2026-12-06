<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

// ── Support: Level ───────────────────────────────────────────────────
// An int-backed enum.
// ─────────────────────────────────────────────────────────────────────

enum Level: int
{
    case Low = 1;
    case High = 2;
}

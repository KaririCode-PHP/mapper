<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

// ── Support: Status ──────────────────────────────────────────────────
// A string-backed enum.
// ─────────────────────────────────────────────────────────────────────

enum Status: string
{
    case Active = 'active';
    case Blocked = 'blocked';
}

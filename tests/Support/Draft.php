<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

use KaririCode\Mapper\Attribute\Map;

// ── Support: Draft ───────────────────────────────────────────────────
// A target whose typed properties are not initialized.
// ─────────────────────────────────────────────────────────────────────

final class Draft
{
    #[Map(source: 'name')]
    public string $title;

    public int $count;
}

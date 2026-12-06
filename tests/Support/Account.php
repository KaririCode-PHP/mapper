<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

// ── Support: Account ─────────────────────────────────────────────────
// A smaller target: SignUp declares targets it does not have.
// ─────────────────────────────────────────────────────────────────────

final class Account
{
    public string $fullName = '';

    public int $age = 0;
}

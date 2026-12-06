<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

// ── Support: Customer ────────────────────────────────────────────────
// An entity with publicly settable properties only.
// ─────────────────────────────────────────────────────────────────────

final class Customer
{
    public string $fullName = '';

    public string $displayName = '';

    public string $userEmail = '';

    public int $age = 0;

    public string $role = 'member';

    public string $referral = '';

    public ?string $nickname = 'none';

    public string $password = '';

    public string $csrfToken = '';
}

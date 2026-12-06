<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

use DateTimeImmutable;

// ── Support: Member ──────────────────────────────────────────────────
// An entity filled by convention from mapped fields.
// ─────────────────────────────────────────────────────────────────────

final class Member
{
    public string $fullName = '';

    public int $age = 0;

    public bool $newsletter = false;

    public Status $status = Status::Blocked;

    public ?DateTimeImmutable $birthDate = null;

    /** @var list<string> */
    public array $tags = [];
}

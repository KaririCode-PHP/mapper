<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

use KaririCode\Mapper\Attribute\Map;

// ── Support: SignUp ──────────────────────────────────────────────────
// A request DTO that declares where its properties go.
// ─────────────────────────────────────────────────────────────────────

final class SignUp
{
    #[Map(target: 'fullName')]
    #[Map(target: 'displayName')]
    public string $name = 'Walmir Silva';

    #[Map(target: 'userEmail')]
    public string $email = 'walmir@kariricode.org';

    #[Map(rules: ['cast_int'])]
    public string $age = '30';

    #[Map(ignore: true)]
    public string $csrfToken = 'abc123';

    public string $role = 'admin';

    public ?string $nickname = null;

    private string $password = 'hunter2';

    #[Map(target: 'referral')]
    private string $code = 'KC-2026';

    public function password(): string
    {
        return $this->password;
    }

    public function code(): string
    {
        return $this->code;
    }
}

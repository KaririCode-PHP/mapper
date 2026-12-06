<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

// ── Support: Profile ─────────────────────────────────────────────────
// Public state behind hooks, uninitialized and static properties.
// ─────────────────────────────────────────────────────────────────────

final class Profile
{
    public static string $kind = 'profile';

    public string $first = 'Walmir';

    public string $display {
        get => strtoupper($this->first);
    }

    public string $alias {
        set(string $value) {
            $this->first = $value;
        }
    }

    public string $pending;

    public ?Address $address = null;

    protected string $note = 'kept inside';

    private string $token = 'abc';

    public function token(): string
    {
        return $this->token;
    }
}

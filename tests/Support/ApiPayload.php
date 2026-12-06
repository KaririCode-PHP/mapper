<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

// ── Support: ApiPayload ──────────────────────────────────────────────
// A source with no declarations, in another naming convention.
// ─────────────────────────────────────────────────────────────────────

final class ApiPayload
{
    public string $first_name = 'Walmir';

    public string $last_name = 'Silva';

    public string $country = 'BR';

    /** @var array<string, string> */
    public array $address = ['city' => 'Crato'];

    public Address $billing;

    public function __construct()
    {
        $this->billing = new Address(city: 'Juazeiro do Norte');
    }
}

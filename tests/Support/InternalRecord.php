<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

use KaririCode\Mapper\Attribute\Map;

// ── Support: InternalRecord ──────────────────────────────────────────
// A target that declares where its properties come from.
// ─────────────────────────────────────────────────────────────────────

final class InternalRecord
{
    #[Map(source: 'first_name')]
    public string $givenName = '';

    #[Map(source: 'last_name')]
    private string $familyName = '';

    #[Map(source: 'address.city', default: 'unknown')]
    public string $city = '';

    #[Map(source: 'billing.city')]
    public string $billingCity = '';

    #[Map(source: 'missing.path', default: 'fallback')]
    public string $region = '';

    public string $country = '';

    public function familyName(): string
    {
        return $this->familyName;
    }
}

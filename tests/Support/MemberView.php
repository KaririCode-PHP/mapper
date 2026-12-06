<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Support;

use KaririCode\Mapper\Attribute\Map;

// ── Support: MemberView ──────────────────────────────────────────────
// A readonly response that writes dates, enums and lists as text.
// ─────────────────────────────────────────────────────────────────────

final readonly class MemberView
{
    public function __construct(
        #[Map(source: 'fullName', rules: ['snake_to_camel'])]
        public string $handle = '',
        #[Map(source: 'birthDate', rules: [['datetime_convert', ['format' => 'Y-m-d']]])]
        public string $born = '',
        #[Map(source: 'status', rules: ['enum_convert'])]
        public string $status = '',
        /** @var list<string> */
        #[Map]
        public array $tags = [],
        #[Map(source: 'age', rules: ['cast_string'])]
        public string $age = '',
    ) {}
}

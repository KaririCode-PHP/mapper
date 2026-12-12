<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Contract;

// ── Contract: RuleRegistry ───────────────────────────────────────────
// Rules by alias, so field maps and #[Map] can name them.
// ─────────────────────────────────────────────────────────────────────

/**
 * Maps the aliases rule definitions use ('cast_int', 'concat') to rule
 * instances. Registration is part of setting the engine up; resolving
 * happens on every mapping.
 *
 * Preconditions: an alias is registered once.
 *
 * Thread-safety: implementations decide; register before sharing.
 *
 * Side effects: register() changes the registry.
 *
 * Example:
 *
 *     $registry->register('cents', new CentsRule());
 *     $rule = $registry->resolve('cents');
 *
 * References: ADR-001; SPEC-002.
 *
 * @api
 */
interface RuleRegistry
{
    public function register(string $alias, MappingRule $rule): void;

    public function resolve(string $alias): MappingRule;

    public function has(string $alias): bool;

    /**
     * @return list<string>
     */
    public function aliases(): array;
}

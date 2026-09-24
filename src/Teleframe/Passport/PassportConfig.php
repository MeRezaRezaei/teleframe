<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

/**
 * PassportConfig — plain-PHP opt-in reader for the `teleframe.passport.*`
 * values (design §2/§7, IdentityConfig precedent). Constructible with a raw
 * config array (Laravel's `config('teleframe.passport')` or a plain array)
 * and defaults matching design §7 — INERT BY DEFAULT: enabled=false means
 * the module is fully constructible but nothing runs.
 *
 * Never touches a container or a facade; every read is a plain array
 * lookup. All coercion is string/int/bool typed — zero-regex.
 */
final class PassportConfig
{
    /** @var array<string, mixed> */
    private readonly array $config;

    /**
     * @param  array<string, mixed>  $config  the teleframe.passport values
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge(self::defaults(), $config);
    }

    /** Opt-in gate: false ⇒ module inert (constructible, nothing runs). */
    public function enabled(): bool
    {
        return (bool) $this->config['enabled'];
    }

    /** Bot RSA private key: a PATH to the PEM file (never the PEM itself). */
    public function privateKeyPath(): string
    {
        return (string) $this->config['private_key_path'];
    }

    /**
     * Tenant account id. Null when the config carries 0 (design: account_id
     * env 0 → fall back to the Identity primary-account rule).
     */
    public function primaryAccountId(): ?int
    {
        $accountId = (int) $this->config['account_id'];

        return $accountId === 0 ? null : $accountId;
    }

    /** Nonce registry TTL in seconds (issue/consume window). */
    public function nonceTtl(): int
    {
        return (int) $this->config['nonce_ttl'];
    }

    /** PSR-16 store key for the nonce registry ('' = module default key). */
    public function nonceStore(): string
    {
        return (string) $this->config['nonce_store'];
    }

    /**
     * Which SecureValueTypes the host accepts (allow-list; empty = refuse
     * all, loud at validate()).
     *
     * @return list<string>
     */
    public function allowedTypes(): array
    {
        $allowed = $this->config['allowed_types'] ?? null;
        if (! is_array($allowed)) {
            return self::defaults()['allowed_types'];
        }

        $types = [];
        foreach ($allowed as $type) {
            if (is_string($type) && $type !== '') {
                $types[] = $type;
            }
        }

        return $types;
    }

    /** Identity resolution mode: 'session' (default) | 'field' (wave 2). */
    public function userLookup(): string
    {
        return (string) $this->config['user_lookup'];
    }

    /** Field used for 'field' lookup (email by default — wave 2). */
    public function userLookupField(): string
    {
        return (string) $this->config['user_lookup_field'];
    }

    /** Optional SRP/2FA re-confirm gate (G5 — default off, seam only). */
    public function requirePasswordConfirmation(): bool
    {
        return (bool) $this->config['require_password_confirmation'];
    }

    /**
     * Design §7 defaults: inert, no key path, no tenant, 900s nonce TTL,
     * default nonce store key, the three passport identity types allowed,
     * session-based user lookup on email.
     *
     * @return array<string, mixed>
     */
    private static function defaults(): array
    {
        return [
            'enabled' => false,
            'private_key_path' => '',
            'account_id' => 0,
            'nonce_ttl' => 900,
            'nonce_store' => '',
            'allowed_types' => ['personal_details', 'email', 'phone'],
            'user_lookup' => 'session',
            'user_lookup_field' => 'email',
            'require_password_confirmation' => false,
        ];
    }
}

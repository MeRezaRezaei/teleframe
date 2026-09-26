<?php

/*
|--------------------------------------------------------------------------
| Teleframe Passport — Laravel login via Telegram Passport (design §7)
|--------------------------------------------------------------------------
| Merged into config under the `teleframe.passport` key by
| PassportServiceProvider (this package's OWN provider — registered via
| composer.json extra.laravel.providers, deliberately NOT hooked into
| TeleframeServiceProvider). Hosts may publish and override any key.
|
| Credentials ruling (AGENTS.md hard rule): this file carries a PATH to the
| bot RSA private key PEM — never the PEM itself. PassportKeyLoader resolves
| the path → key string on first use, 0600-checked, in-memory cached; the
| webhook update arrays and any derived key material live only in-call.
|
| Runtime posture: INERT BY DEFAULT — "when one configures them". enabled=
| false means the module is fully constructible (all seams resolve to
| memory/fake defaults) but nothing runs; login() throws loud only when
| someone actually calls it, never silent-drop.
*/

return [

    /* INERT BY DEFAULT (G2). False ⇒ the module is fully constructible but
       nothing runs: login() throws loud only when called. */
    'enabled' => (bool) env('TELEFRAME_PASSPORT_ENABLED', false),

    /* Bot RSA private key: a PATH to the PEM file (0600-checked by
       PassportKeyLoader), never the PEM itself. */
    'private_key_path' => (string) env('TELEFRAME_PASSPORT_PRIVATE_KEY', ''),

    /* Tenant: explicit account id; 0 falls back to the Identity
       primary-account rule (Q7) — PassportConfig::primaryAccountId() nulls
       it. */
    'account_id' => (int) env('TELEFRAME_PASSPORT_ACCOUNT_ID', 0),

    /* Nonce registry: the issue/consume TTL (seconds) and the PSR-16 store
       key. '' binds the in-process MemoryNonceRegistry (tests / plain-PHP);
       a store key binds CacheNonceRegistry over the host's PSR-16 cache —
       durable, so nonces survive between the issuing web session and the
       webhook. */
    'nonce_ttl' => (int) env('TELEFRAME_PASSPORT_NONCE_TTL', 900),
    'nonce_store' => (string) env('TELEFRAME_PASSPORT_NONCE_STORE', ''),

    /* Which SecureValueTypes the host accepts (allow-list; empty = refuse
       all, loud at validate()). */
    'allowed_types' => ['personal_details', 'email', 'phone'],

    /* Identity resolution: 'session' (default — the nonce-issued userId) |
       'field' (wave 2 — email/phone lookup). */
    'user_lookup' => (string) env('TELEFRAME_PASSPORT_USER_LOOKUP', 'session'),
    'user_lookup_field' => (string) env('TELEFRAME_PASSPORT_USER_LOOKUP_FIELD', 'email'),

    /*
    | Field mode binds a login to a CLAIM inside the decrypted payload (an
    | email or phone), not to a web session. That is only safe if the HOST
    | verified that claim itself. This flag is the acknowledgement, and
    | user_lookup=field refuses to resolve without it.
    */
    'require_verified' => (bool) env('TELEFRAME_PASSPORT_REQUIRE_VERIFIED', false),

    /* Users-table columns compared against the payload's plain values. */
    'email_column' => (string) env('TELEFRAME_PASSPORT_EMAIL_COLUMN', 'email'),
    'phone_column' => (string) env('TELEFRAME_PASSPORT_PHONE_COLUMN', 'phone'),

    /* Optional SRP/2FA re-confirm via the callable chain (G5). Off = skip. */
    'require_password_confirmation' => (bool) env('TELEFRAME_PASSPORT_REQUIRE_PASSWORD', false),
];

# Mission — read-only defect hunt across Teleframe (24 lanes, 5 waves)

**Date:** 2026-10-11 · **Mode:** STRICTLY READ-ONLY · **Result:** ~14 CRITICAL · ~48 HIGH · ~55 MEDIUM/LOW

Full raw ledger (509 lines, every finding with its refutation attempt):
[`../evidence/2026-10-11-defect-hunt-full-ledger.md`](../evidence/2026-10-11-defect-hunt-full-ledger.md)

## What this was

A continuous hunt for latent friction and bugs, run as nested parallel subagents over an
18-hour timer. **Nothing was fixed** — read-only was the constraint. Every lane recorded
severity, `file:line`, quoted code, a concrete trigger, the refutation attempt made against
its own claim, and an explicit "rules out" list. ~45 findings were **refuted**, which is
recorded as carefully as the confirmed ones.

The queue was re-ordered twice on evidence rather than severity label: once by a dedicated
reachability triage lane, and once by the test-fidelity lane.

## The four to fix first — all reachable on a DEFAULT install

Adjudicated REACHABLE by an independent lane, not asserted.

| # | Site | Defect | Why first |
|---|---|---|---|
| **S1** | `src/Teleframe/Store/StoreService.php:1518`, `TelegramTier.php:273` | `$entries[0]['fetch']()` called with **zero args**; the only producer declares one required (`TelegramStoreChannel.php:964`) | Object read is **100% broken**, no config needed. `ArgumentCountError` is an `Error` — it **escapes every `catch (RuntimeException)`** in the subsystem (`verify()` `:1040`, `durableMediaFor()` `:199`). Two-line fix. |
| **B2** | `src/Teleframe/Ingest/UpdateIngestor.php:523,830-835` | Every standalone update writes `tf_updates` key `(account_id,0,0)` and purges the previous one's **14 child tables** (`:834`, unconditional) | Triggered by **ordinary traffic** — a contact goes online. Per account only **one** standalone update survives at any moment. |
| **B1** | `src/Teleframe/Bus/IngestConsumer.php:593-604` | `pendingTotal()` takes `array_key_last($summary)`, which on a real XPENDING reply is the **consumers map**, never the count → returns 0 → `return []` **before** `xautoclaim()` | Crash-reclaim is dead code. **Worse than first reported**: the buggy fallback returns 0 for 0 *and 1* consumer, so it fails **precisely** in the single-crashed-process case. |
| **X11** | `src/Laravel/MirrorIngesterFactory.php:117` | The whole `UpdateStored` dispatch runs inside `$db->transaction(...)` — 3 listeners, incl. **arbitrary host handler code** and a blocking Centrifugo HTTP POST | `grep afterCommit` over `src/` returns **zero hits**. Browsers are told a row exists; the row rolls back. |

## The systemic finding — a bug class the suite structurally cannot see

Three **production** Redis bugs plus four `phpredis` `TypeError`s, none visible from any other angle:

- **`xadd` MAXLEN silently dropped** → the 50 000 trim **never runs**. `LaravelRedisAdapter.php:51`
  passes `[$stream,$fields,$id,'MAXLEN','~',$maxlen]`; predis `XADD.php:38` reads
  `$arguments[3] ?? []` — a **string**, not the options array.
  `RedisStreamSink.php:25-30` says it outright: *"a first real deployment OOMs Redis within days."*
- **`xautoclaim` argv becomes `COUNT COUNT`** → `ERR syntax error`. Reclaim is **absent**, not degraded.
- **`xgroup CREATE` loses MKSTREAM** (predis) → fresh Redis fails; both callers swallow it, then every `XREADGROUP` raises `NOGROUP`.
- **phpredis branch**: `xadd`/`xrange`/`xrevrange`/`xautoclaim` all throw `TypeError` (arg hits an `int $param`).
  `PhpRedisConnection::command()` catches `RedisClusterException|RedisException|ErrorException` — **not `TypeError`** — so retry/reconnect never engages and it escapes as a fatal.
  Latent only because config defaults to `predis`; the branch is live-reachable and unguarded.

**Why it survived.** `tests/Support/ArrayRedis.php` is a **second, independent implementation of
the Redis bus verbs**, more forgiving than Redis at exactly the points where Redis would have
refused the production call — and `LaravelRedisAdapterStreamVerbsTest.php:94` **asserts
`'MAXLEN','~',1000` as the expected argv**, pinning the defect as a feature.

> A double that re-implements a library's command semantics is trustworthy only if it
> re-implements them by calling that library. `ArrayRedis` calls nothing, so every shared
> property is coincidence.

Also found: **PHP 8.3 matrix leg runs zero tests** (`verify-php.yml` shards are hard-pinned to
`php:8.4-cli`); `composer.lock` is gitignored so the CI cache key is the literal string
`teleframe-composer-Linux-`; and the credential-guard baseline check uses bare `git diff`
(worktree vs **index**), so a PR appending a blob SHA to the baseline passes while asserting
the receipt is intact.

## Refuted — recorded because a maintainer needs to know which guarantees are real

- **Zero-regex is genuinely clean** — `preg_*` appears nowhere in `src/Teleframe/**` or
  `src/Core/**`; the only hits repo-wide are comments *naming* the ban. Verified by 5 lanes.
  It is a real `disallowedFunctionCalls` directive, not comment-only.
- **`obfuscated2` key derivation is CORRECT.** Confirmed against the Telegram spec pseudocode,
  Telethon (SHA-pinned), and the GramJS copy vendored **in this repo**, plus an executed byte
  proof. The earlier "suspected critical" was a *lane* error (path misses), not a repo defect.
- Vault crypto (Argon2id → XChaCha20-Poly1305, `TAG_FINAL`), MiniApp HMAC (fail-closed, correct
  keyed direction, freshness bound), relay IDOR/CSRF scoping, AES-IGE, SRP, PQ factorization,
  msg_id demux, SOCKS5, HTTP-CONNECT, and entity offsets (correctly UTF-16, measured) all hold.
- **3,400 / 3,412 Eloquent casts** verified against migration types re-derived from the Blueprint
  DSL — **zero contradictions**.
- **Reachability triage refuted 6 of my own CRITICAL/HIGH findings**: three are dead code behind
  non-default flags, one had a *factually wrong* mechanism, two had their impact **inverted**.
  The cross-tenant relay race is protected by a **key-mismatch accident, not a designed
  invariant** — one line of host wiring from closing.

## Corrections recorded rather than hidden

- The `obfuscated2` suspicion was **refuted** — the repo is right, the reporting lane was wrong.
- A docs lane caught **wrong counts in an artifact this hunt produced**
  (`decomposition-footprint.md` claimed 261/2032/467; its own `_provenance` says 258/2023/461).
- The protocol lane twice nearly shipped a false positive from **its own probe** and needed a
  known-good control (`boolFalse#bc799737`) to separate "the code is broken" from "my probe is
  broken" — the repo uses `hash('crc32b')`, not `crc32()`.
- The migrations lane's first extractor produced **100 false positives** by slicing `up()`/`down()`
  as text; corrected to brace-match and follow helper calls transitively.

## Lane ledger

| Wave | Lanes | Areas |
|---|---|---|
| 1 | 8 | MTProto wire · Ingest+Bus · Daemon/Backfill/Supervisor · Store/Backup/S3 · Control/Relay · Handler/Message/Realtime · Bot/Vault/Console · Schema+Migrations |
| 2 | 8 | error-handling tree-wide (293 catch blocks) · concurrency/atomicity · performance · protocol correctness · security · migration reversibility (60 files) · generation determinism · docs-vs-code |
| 3 | 4 | obfuscated2 settlement · test-fidelity class · reachability triage · Passport auth re-derivation |
| 4 | 2 | Eloquent model layer · media/store/miniapp/passport-crypto/identity/tgweb |
| 5 | 2 | vendor-argv adapter class · CI/infrastructure/dependencies |

## Known limits of this hunt

- The 18-hour timer was **not** exhausted — 5 systematic waves, not the full duration.
- Read-only means **nothing is fixed**; these are findings, not repairs.
- Findings are **evidence-backed static analysis**, not runtime reproductions. The one exception
  is the bytes-column MySQL 8.4.11 probe, which ran for real.
- The tree was dirty with ~25 concurrent lanes; their broken intermediate state was attributed to
  them rather than reported as repo defects.
You are an L3 READ-ONLY investigator in the repo /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto package called "teleframe").

CONTEXT: A hunt for "test-fidelity defects". Three production defects survived because a TEST DOUBLE lies about the shape of the thing it fakes. Two more bug-pinning cases are already known, for CONTEXT:
- A docblock claiming "a mislabelled document still fails its hash" where the restore path does no hash check at all.
- Manifest::hash()'s order-insensitivity docblock whose array_walk_recursive guard never fires.
- The claim that updateOrInsert makes ingest idempotent.

YOUR SLICE — two jobs, both in this repo:

JOB A — FIND MORE TESTS THAT PIN A BUG.
A "bug-pinning test" is one whose EXPECTED VALUE encodes a defect rather than correct behaviour, so that FIXING the defect breaks the test — or, worse, the test's name/docblock CLAIMS a guarantee the code does not provide. Systematically sweep tests/ (568 *Test.php files) for:
- assertions that assert a SILENT DEGRADATION IS CORRECT (e.g. expecting a swallowed exception, a swallowed null, a default [] where production should have raised);
- a docblock or test-name claiming a guarantee ("verifies", "ensures", "still", "never", "always", "idempotent", "atomic", "hash", "fails", "throws") that the adjacent production code does NOT actually provide — grep the claim, then grep the production function it names and PROVE the claim is false or unsupported;
- expected values that mirror an implementation's internals rather than a specified behaviour (circular assertions — e.g. tests/Core/MTProto/Transport/Obfuscated2CodecTest.php:70-71 asserts substr(strrev($window),0,32), the exact assumption the implementation makes, so it cannot fail);
- tests that assert a fake's own default back at you.
Search hard and wide. For each finding give: test file:line, the quoted assertion or docblock, the quoted production code that contradicts or does not back it, and why fixing the defect breaks the test.

JOB B — SYSTEMIC COVERAGE CHARACTERISATION (numbers, not vibes).
Quantify:
- how many test files exercise a REAL engine vs a double. Give counts.
- which subsystems have ZERO real-engine coverage. Candidates to check: Redis streams (tests/Bus), Postgres/MySQL (tests/Pg, tests/MySql, tests/Schema, migrations), S3/store media, AMQP/notify queue, Centrifugo realtime, MTProto transport/handshake, Vault/backup, Passport auth, daemon/process supervision, HTTP/Telegram Bot API outbound.
- The MySQL-specific problem: SQLite CANNOT raise MySQL error codes 1101, 1170, 3780, 6125, 1059, 1406, 1265 and CANNOT enforce VARCHAR(n) length. Find EVERY test whose SUBJECT is a MySQL-specific error or a column width/limit, and determine whether it can actually prove anything when it runs on SQLite. Look at tests/Pg, tests/MySql, tests/Schema/*, and any migration test. Give the count and the file list.
- Which tests are gated behind env flags (TELEFRAME_PG, TELEFRAME_MYSQL etc.) and therefore SKIP by default — count them and say what fraction of the suite that is. Check phpunit.xml / phpunit.xml.dist for test suites and env guards.

RULES (ABSOLUTE):
- NEVER edit, create, stage, commit, revert, stash, or checkout anything in the repo. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Do NOT run the full test suite. Do not run phpunit at all — static reading and counting only (find/grep/wc are fine).
- You MAY write throwaway probe scripts to /tmp/fidelity/ ONLY.
- Bound every command: `timeout -k 5 <secs> <cmd>` with 10-60 secs. Exit 124 is a named failure to report, not a silent retry.
- Work in the repo root or with absolute paths; never `git -C` anything that mutates.

FIRST ACTION (before anything else): append one row to /tmp/fidelity/registry.md with: agent id, level L3, rung EXECUTION, parent L2 test-fidelity lane, assigned artifact, start time. Create the file if needed.

DELIVERABLE: write full findings to `/tmp/fidelity/slice-coverage.md` as markdown. Then RETURN only: (a) the bug-pinning test findings, each with test file:line + quoted assertion + quoted contradicting production code, (b) the systemic characterisation WITH NUMBERS — counts, lists, fractions, and a table of subsystem → real-engine coverage present/absent. Dense and specific. Quote code. No speculation — mark anything unverified.

I'll start with the registration gate, then investigate.

Now let me write the deliverable.

Findings written to `/tmp/fidelity/slice-coverage.md`. Registry row appended.

## (a) Bug-pinning tests

**A1. `tests/Core/MTProto/Transport/Obfuscated2CodecTest.php:70-71` — circular assertion** (recurs at :171,173,200,202,226-229; 11 assertions). Test asserts `substr(strrev($window), 0, 32) === $parsed['encryptKey']`. Production `src/Core/MTProto/Transport/Obfuscated2Codec.php:129-134` computes `$reversed = strrev($window); $encryptKey = substr($reversed, 0, 32);` — the test re-applies the implementation's own formula, so it cannot fail if the *formula* is wrong.

**A2. `tests/Passport/NonceRegistryAtomicityTest.php:80` — `test_atomic_consume_is_single_use_under_concurrent_consumes`.** Two **sequential** calls. The only `AtomicCacheStore` used is `tests/Passport/FakeAtomicCacheStore.php:30-38` — a single-threaded array read-then-unset, atomic by construction. **`grep -rn "GETDEL_SCRIPT\|->eval(" tests` → zero hits**: `RedisAtomicCacheStore::eval()` (the Lua carrying the whole guarantee) is never executed by any test. Fixing the defect (real concurrency / real Redis) breaks the file's counter assertions (`:68-75`, `getCalls === 0`).

**A3. `tests/Bus/UpdateDedupTest.php:41` — `test_keys_expire()` asserts the key STILL EXISTS**, comment admits "ArrayRedis expire is a no-op". Prod `src/Teleframe/Bus/UpdateDedup.php:15` claims "Hash expires after 1 hour". Double: `tests/Support/ArrayRedis.php:261-264` "TTL semantics are not modeled". **Stronger: `UpdateDedup` is referenced nowhere outside its own src file** — no dedup is wired into the real ingest path at all. Same no-op `expire()` breaks TTL guarantees for `PtsWatermark` and `IngestConsumer`.

**A4. `tests/Ingest/IdentityLockTest.php:46` — `test_sqlite_and_mysql_are_a_documented_no_op`.** Concurrency-guard test over a class **nothing calls** (verified repo-wide: only `bin/standalone-smoke.php` `class_exists()`). Prod `src/Teleframe/Ingest/IdentityLock.php:46-51`: mysql/sqlite get a depth counter and no SQL — structurally incapable of serializing. Sits on `RecordingConnection` whose `select()` records and returns `[]`.

**A5. `tests/Laravel/Services/RelayTicketBrokerW11Test.php:16-23`** — docblock: "the consume is now a single atomic operation on a Redis-backed cache (GET+DEL via eval)"; "the Redis atomic branch is the same code path exercised by the dashboard API tests". Test sets `cache.default = 'array'` (`:37`), so `RelayTicketBroker.php:194` `instanceof RedisStore` is false and it exercises the **racy read-then-delete fallback** its own docblock says "could both observe the payload". `grep -rn "new RedisStore\|REDEEM_SCRIPT" tests` → zero hits. Making the fallback fail closed (as sibling `RedisAtomicCacheStore.php:174-193` does) breaks the `redeem()`-returns-null assertions.

**A6. `tests/Realtime/UpdateStoredCentrifugoListenerTest.php:60-77`** — `self::assertTrue(true)` as terminal assertion; **injects no logger**, so the class's "A failed publish is logged … and dropped" promise has zero coverage. `catch (Throwable)` wraps both publishes: first succeeds, second throws → per-channel divergence, unobservable.

**A7. `tests/Laravel/Store/MinioHotCacheTest.php:118`** — `test_down_gateway_reads_as_cold_miss_and_writes_are_swallowed`: every assertion IS the degradation. `MinioHotCache.php:63-73` `catch (\Throwable)` around a **write**. Double raises one undifferentiated exception for all ops, so "gateway down" and "S3 403" are indistinguishable. Also `:133` pins corrupt sidecar → `ctime = now` (`MinioHotCache.php:174-180`), making the chunk **permanently un-TTL-evictable** (`EvictionPolicy.php:32`), asserted only with `ttlSeconds: 0`.

**A8. `tests/Schema/MySqlDialPortabilityTest.php`** — self-admitted "untestable against the default (SQLite) run", yet pins `CURATED_DIAL_COUNT = 60` and 4 regex rules for a *MySQL 8.4 rejection*. Its negative test (`:438`) proves the scanner fires on a fake matching its own regexes — circularity one level up.

## (b) Systemic characterisation

**Real engine vs double** (568 files, 3,914 methods): 135 files use an in-repo double, 73 run a real DB (sqlite, or a gated engine), **349 (61%) are pure in-process**. Densest double use: ArrayRedis 27, FakeStoreApi 22, ArrayCache 20, FakeUserScope 18.

| subsystem | real engine | evidence |
|---|---|---|
| Postgres | YES, gated | tests/Pg 4 files/16 methods, `TELEFRAME_PG=1` |
| MySQL 8.4 | YES, gated | tests/MySql 16 files/60 methods, `TELEFRAME_MYSQL=1` |
| Migrations on sqlite | YES | 73 files, strongest real surface |
| Redis streams | **NO** | ArrayRedis only; 3 live tests skip without a server on 127.0.0.1:6379 |
| Redis TTL | **NO** | `ArrayRedis::expire()` is a documented no-op |
| S3/MinIO media | **NO** | FakeS3Gateway + AWS MockHandler; no real endpoint |
| AMQP queue | **NO** | ext-amqp absent from CI images |
| Centrifugo HTTP | **NO** | `HttpCentrifugoBridge` touched by one `assertInstanceOf` |
| Bot API outbound | **NO** | no HTTP-level send test found |
| Passport nonce atomicity | **NO** | see A2 |
| Vault channel transport | **NO** | `TelegramVault` built only in tests (35 sites), but **is** wired at `TeleframeServiceProvider.php:497` |
| MTProto transport | PARTIAL | loopback sockets + pcntl_fork; no real DC |
| Daemon supervision | PARTIAL | one real spawn of a nonexistent binary; ladder on `FakeProcessSpawner` |

**MySQL-specific subjects: 102 methods total.** 60 real-MySQL (gated, skip by default) · 6 source scanner (default, proves nothing about the engine) · 11 driver-code injection on sqlite (default, proves the classifier only — these 3 files are the honest ones) · 25 column-width on sqlite, where sqlite reports one integer type per table and width is literally unobservable. **59% need an env flag + live MySQL.**

**Env-gated / skipping: 96–119 of 3,914 methods (2.5%–3.0%)** — 76 env-flag (Pg 16 + MySql 60), 43 redis/amqp, ≤20 pcntl_fork/openssl. That fraction understates the gap: the real number is "how many can *fail*", and for Redis TTL, S3 media, AMQP, Centrifugo HTTP, Bot API outbound, Passport nonce atomicity and Vault transport it is **zero**. CI installs only `bcmath gmp zip pdo_pgsql sockets intl` (verify-php.yml:202) — no amqp, no redis, no pdo_mysql outside db-tracks.

**Bonus finding (Part C):** four dead seams with green test suites — `IdentityLock`, `UpdateDedup`, `TtlJanitor`, `NullHotCache` are each referenced only by their own src file.

Marked **[UNVERIFIED]**: I did not run `bin/audit-fidelity.php` or read `.brain/decisions/`, so I can't say whether A3/A4 are already recorded as known-dead; and RelayTicketApiTest's cache store is inferred from grep, not read in full.

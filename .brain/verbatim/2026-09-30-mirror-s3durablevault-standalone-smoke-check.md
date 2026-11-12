You are an L1 agent owning ONE small, mechanical task. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation.

CHILD LEVEL: L1. Do this one thing, verify it, report. Do NOT spawn subagents, do NOT widen scope, do NOT refactor anything.

THE TASK — close a lockstep gap that was just opened:
`tests/Standalone/PlainPhpLoadTest.php` is the PHPUnit MIRROR of `bin/standalone-smoke.php`. Its own docblock (around line 78, and a comment at ~274-275) says it mirrors the smoke file check-for-check, and the smoke file's HEADER REQUIRES this file to stay in lockstep with it.

A new check was just added to bin/standalone-smoke.php for a module added this cycle:
  'Laravel\Store\S3DurableVault constructs and round-trips a manifest + chunk offline'
implementing `MeRezaRezaei\Teleframe\Laravel\Store\S3DurableVault` (new this cycle, src/Laravel/Store/S3DurableVault.php; constructed as `new S3DurableVault(string $setId, S3GatewayContract $gateway)`, deliberately plain-PHP-constructible with no container and no secret).

The mirror does not have it, so the two files have DRIFTED. Add the mirror entry.

METHOD:
1. Read tests/Standalone/PlainPhpLoadTest.php in full, and read the corresponding new section in bin/standalone-smoke.php (the `// Laravel\Store (Cycle 38 …)` section, around line 1018-1066, plus the `SmokeS3Gateway` double at ~line 501 and the two new `use` lines near line 76-77). Understand the mirror's existing idiom for how it mirrors a smoke check of this kind.
2. Mirror the check faithfully — same name, same substance, same assertions in spirit. If the mirror's convention differs from the smoke file's (for example it may assert loadability rather than run the body), follow the MIRROR's convention, not the smoke file's; the goal is that the two stay equivalent in coverage, not textually identical.
3. Note the smoke file defines its own inline `SmokeS3Gateway` double because this harness runs with PRODUCTION dependencies only (autoload-dev classes like tests/Laravel/Store/FakeS3Gateway.php are unavailable there). Work out the equivalent for the mirror: check whether the mirror file may use `MeRezaRezaei\Teleframe\Tests\Laravel\Store\FakeS3Gateway` (it is a test, so autoload-dev is available to it) or whether it also needs a local double. Prefer reusing the existing `FakeS3Gateway` if the mirror's conventions allow it, and say which you chose and why.
4. Run `timeout -k 5 200 vendor/bin/phpunit tests/Standalone/` and confirm exit 0 and that your new check is among the passing tests (not skipped). If that directory has no such test, run the single file instead.
5. Prove the new check is not vacuous: break it deliberately, confirm it goes RED, restore, confirm green. Report both outputs. A mirror check that cannot fail is worse than none.
6. Finally, confirm the two files agree on check COUNT: count the check entries in bin/standalone-smoke.php (it currently has 114 ✓ lines) and the mirrored entries in the test, and report both numbers plus any check that exists in one and not the other. If you find OTHER pre-existing drift beyond your one entry, report it — do NOT fix it, just name it precisely.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` (read 30, one test file 200). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify` or the full phpunit suite — that belongs to GitLab CI.
- Edit ONLY tests/Standalone/PlainPhpLoadTest.php. Do NOT edit bin/standalone-smoke.php, do NOT touch src/, and do NOT touch any other test — other agents have uncommitted work in tests/Ingest/ and elsewhere in the tree.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing.
- Never require real AWS credentials or a real MinIO process. Never touch .env or a real Telegram session string.
- Never ask a question — find and print the answer.

DELIVERABLE, in full: (a) the exact entry you added with its line reference and which double you used and why, (b) the deliberate-failure red/green proof with exit codes, (c) the check counts on both sides and any pre-existing drift you found (named, not fixed), (d) any honest limit.

I'll start by reading both files.

Now I'll add the mirror entry. The mirror already imports autoload-dev doubles (`Tests\Support\ArrayRedis`, `ArrayContainer`, `NoopCache` defined locally), so `FakeS3Gateway` is reusable here.

Now the check itself, appended after the last test method:

Green and passing (not skipped). Now the deliberate-failure proof — break the ciphertext-addressing claim:

RED confirmed (exit 1, line 732). Restore and re-verify green:

Green restored (exit 0). Now count checks on both sides.

Now mapping coverage to name any other pre-existing drift precisely:

Done. Report below.

## (a) The entry added

**File:** `tests/Standalone/PlainPhpLoadTest.php` — the only file I edited.

- **Two `use` lines** added at line 30-31: `S3DurableVault` and `S3GatewayContract`; plus line 72 `FakeS3Gateway`.
- **One test method** added at **line 680** (docblock) / **line 700** (signature), named
  `test_the_s3_durable_vault_constructs_and_round_trips_a_manifest_and_chunk_offline` — deliberately the slugified twin of the smoke key `Laravel\Store\S3DurableVault constructs and round-trips a manifest + chunk offline`.

**Double chosen: the existing `MeRezaRezaei\Teleframe\Tests\Laravel\Store\FakeS3Gateway` — reused, not re-declared.** Why: the smoke file needs its own inline `SmokeS3Gateway` only because `bin/` runs under production autoload and cannot see `autoload-dev` classes. The mirror is a PHPUnit test under `tests/`, and `composer.json` maps `MeRezaRezaei\Teleframe\Tests\` → `tests/`, so the double is reachable. The mirror already leans on autoload-dev doubles from sibling trees (`Tests\Support\ArrayRedis`, `ArrayContainer`, `ArrayCache`, and the locally-declared `NoopCache`), so reuse is the file's own convention, and `FakeS3Gateway` is a strict superset of `SmokeS3Gateway` (same four contract methods plus `listAsMap()` and a `failing()` injector). Two real assertions were added on top of the smoke body — `assertInstanceOf(S3GatewayContract::class, …)` and `assertSame($gateway, $vault->gateway())` — plus `assertCount(0, …)` reformulation of the smoke's "every key namespaced" check, which reads better as a failure message than the smoke's count comparison.

## (b) Red/green proof

Deliberate break: stored the chunk under the **plaintext** hash instead of the ciphertext hash, i.e. violated the exact property the check exists for.

```
RED vendor/bin/phpunit tests/Standalone/ --filter s3_durable_vault
      Failed asserting that an array contains
      'teleframe-backup/smoke-set/chunks/305531dc…979'.
      …/PlainPhpLoadTest.php:732
      Tests: 1, Assertions: 5, Failures: 1. EXIT=1

GREEN vendor/bin/phpunit tests/Standalone/
      OK (44 tests, 164 assertions)                EXIT=0
```

Restored from a `/tmp` copy, not `git checkout`. The new check is among the passing tests and is **not skipped** — confirmed with `--filter … --testdox`: `✔ The s3 durable vault constructs and round trips a manifest and chunk offline` (1 test, 10 assertions). Baseline before my edit was 43 tests / 154 assertions.

## (c) Counts and pre-existing drift

**The two numbers do not match, and are not supposed to — flagging rather than "fixing":**

- `bin/standalone-smoke.php`: **114** check entries (`^    '…' => static fn`, verified independently of the brief's "114 ✓ lines", which is a false signal — `grep -c '✓'` returns **1**, a single summary line, so the brief's own count method does not work on this file).
- `tests/Standalone/PlainPhpLoadTest.php`: **35** test methods.

The mirror is deliberately coarser — it folds many smoke entries per method (e.g. `test_store_modules_construct_without_laravel` absorbs smoke entries 32–38, one assertion each). So 114 vs 35 is **aggregate-equivalence, not 1:1**, and a raw count diff proves nothing either way. My one entry restored equivalence for the Cycle-38 S3 tier; it did not change the ratio.

**Pre-existing drift I found and did NOT fix — 4 smoke checks with no mirror coverage.** Verified by token-mapping every smoke key against every identifier in the mirror, then confirmed by grep that the mirror mentions `RelayTerminal`, `RelayFrameDialBridge`, `RelayFactory` and `EchoEliminator` nowhere:

| # | Smoke check |
|---|---|
| 105 | `Facade send writes the elimination registry; echo consumed by dispatcher` |
| 108 | `RelayTerminal dispatches outbound + produces the inbound reply (fake scope)` |
| 109 | `RelayFrameDialBridge constructs + seats a pump without dialing` |
| 110 | `RelayFactory::bridgeFor builds a lazy frame-dial bridge without resolving the vault` |

Honest caveat on these four: they all have dedicated suites elsewhere (`tests/Teleframe/Control/RelayTerminalTest.php`, `tests/Core/MTProto/Transport/RelayFrameDialBridgeTest.php`, `tests/Handler/EchoEliminatorTest.php`, `tests/Laravel/Services/RelayFactoryTest.php`), so this is mirror-coverage drift, not untested code. Whether that is acceptable depends on what the smoke header's lockstep clause actually demands — I did not adjudicate it, as that is a judgement call for the owner of these files, and the fix would touch checks outside my one entry.

## (d) Limits

- I ran `tests/Standalone/` only. Per instructions, `composer verify` and the full suite belong to CI, so **phpstan level 5 has not seen my change**. Two independent `assertNotSame`-free additions (`assertInstanceOf(S3GatewayContract::class, …)`) are trivially type-safe, but that is reasoning, not a gate result.
- Nothing staged, committed, or pushed. `bin/standalone-smoke.php`, `src/`, and all other tests are untouched by me; `git status` shows their pre-existing dirty state (`bin/standalone-smoke.php`, `TeleframeServiceProvider.php`, `AwsSdkS3Gateway.php`, `teleframe.php`, and untracked `src/Laravel/Store/S3DurableVault.php`) from other agents, which I neither read as mine nor modified.
- No AWS credential, MinIO process, `.env`, or session string is involved — the check is pure in-memory PHP.

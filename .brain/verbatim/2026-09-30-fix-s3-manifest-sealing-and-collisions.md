You are an L1 goal-agent owning TWO goals that MUST be done sequentially by you, because both edit the same file. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 39c-s3-manifest
As your very first action, and then roughly every 30-60 seconds for the rest of your run:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 39c-s3-manifest
A parent polls that file to decide whether you are alive. Silent ~15 minutes and the parent will cancel you and discard your work. One cheap command; skipping it loses everything you produce.

CHILD LEVEL: L1. You own these two goals and nothing else. Do NOT widen. Do NOT spawn subagents — the two goals share a file and sequential reasoning matters more than parallelism here.

Operator's verbatim, which both goals serve (docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47): "converts telegram into a permanent backup storage with ftp or rsync or s3 api THE S3 IS GOOD and it should treat telegram as a backup storage". First-release anchor: docs/verbatim/2026-09-27-notes.md:628 "we must get ready for first version usage". Both goals are recorded in docs/verbatim-goals.md (Cycle 39, Goals E and F). The file you own is brand new (committed 3f922fce, hours ago), so its tests were written by its author in the same pass — assume the tests agree with a bug rather than the reverse.

=== GOAL F FIRST (it changes the data the other goal writes; do this one first) ===

**Defect F: the manifests are unsealed, and the unsealed `generation` IS the ordering key — so it is a write primitive, not merely a disclosure.**

- `src/Laravel/Store/S3DurableVault.php:57-59` and `:186` both claim manifests are *"ranked by the **SEALED** `generation` inside the body"*. They are **NOT sealed** — `BackupRunner.php:215-227` hands over a plain `json_encode` of an array whose `generation` is a bare int.
- **Proven by an audit agent that ran the real classes:** a manifest injected with `generation => PHP_INT_MAX` is read back as `9223372036854775807` by a FRESH process, permanently pinning "latest" to attacker-chosen content for the life of the set. That is a correctness defect, not only a secrecy one.
- **The previously recorded reason for this was FALSE, which is why this is fixed rather than re-filed.** The commit claimed sealing "needs the set passphrase at the vault, and this constructor deliberately takes no secret." But `src/Laravel/Providers/TeleframeServiceProvider.php:402` resolves the passphrase at bind time, the vault-factory closure CAPTURES it, and the `s3` branch at `:421-438` sits inside that same closure and discards it. The secret was in hand, on the line above. The real obstacle is one optional constructor argument.
- **Two false claims hide the problem from the operator and must go in the same change:**
  * `src/Laravel/Console/BackupCommand.php:509-511` — `assertManifestSecretConfigured()` returns early for every driver EXCEPT `telegram`, so an operator running `--driver=s3` with no passphrase is told nothing, while that method's own docblock (`:498-508`) states as a universal fact that the manifest index is sealed.
  * `src/Laravel/Providers/TeleframeServiceProvider.php:1076-1080` still throws its "chunks are sealed with the first and the manifest index with the second" conflict error ON THE S3 DRIVER — asserting a sealing that does not happen there.

**The fix:** add `?string $manifestPassphrase = null` to the `S3DurableVault` constructor; pass the already-captured `$passphrase` at `TeleframeServiceProvider.php:437`; wrap `putManifest` and the read path in the SAME helpers `TelegramVault` uses — read `src/Teleframe/Backup/TelegramVault.php` around `:514` and `:726` for `VaultCrypto::encryptChunk` / `deriveManifestKey($setId, $passphrase)` and copy that pattern exactly. **The parameter must stay OPTIONAL**, so plain-PHP constructibility and the existing 8 tests in `tests/Laravel/Store/S3DurableTierTest.php` stay green; when it is null, behaviour must be unchanged and honest.
Then, in the same change: delete the two false "SEALED" claims at `S3DurableVault.php:57` and `:186` (replace with what is now actually true), and stop `assertManifestSecretConfigured` exempting `s3`.

**Goal F's gate:** a test that ingests a manifest WITHOUT a passphrase and reads it back (unchanged behaviour), AND a test that ingests one WITH a passphrase and proves (a) the stored bytes in the bucket are NOT plaintext JSON, and (b) the round trip still restores, AND (c) a manifest whose `generation` was tampered with does NOT reorder the set. Prove each red-before/green-after where it applies.

=== GOAL E SECOND ===

**Defect E: `putManifest` silently loses a whole generation, because the lock that was supposed to prevent it is bypassed on a documented path.**

- `S3DurableVault::putManifest()` picks its key by reading the bucket and taking `max(...)+1` — read-then-write with no compare-and-set — and `S3GatewayContract` (`src/Laravel/Store/S3GatewayContract.php:19-32`) has only `put/get/delete/list`, so there is NO primitive in the seam that could make it atomic.
- The author's claim that `BackupRunner`'s per-set Redis lock makes this unreachable is **FALSE**: `src/Teleframe/Backup/BackupRunner.php:298-331` returns `['acquired' => false, 'unavailable' => true]` in two ordinary cases (no Redis-backed cache store at all, and any `Throwable` from the Redis `SET NX`), and `BackupRunner.php:152-161` then **proceeds anyway** — "Redis unavailable: proceed WITHOUT the lock". That is intentional, documented degradation.
- **Proven** with a double that interleaves a second writer inside the `list()`→`put()` window: two concurrent runs both succeed, both report success, and generation 2 is **gone** — `manifests in bucket: [1]` where `[1,2]` was expected, with no exception and no log line.

**The fix, on the existing four-method contract (no contract change needed):** make `putManifest` collision-proof — put, verify the bytes read back are yours, and if not, take the next slot; throw after a bounded number of attempts. Roughly:
```php
for ($attempt = 0; $attempt < 5; $attempt++) {
    $sequence = $this->nextManifestSequence();
    $key = self::manifestKey($this->setId, $sequence);
    $this->gateway->put($key, $json);
    if ($this->gateway->get($key) === $json) { /* we won the slot */ return (string) $sequence; }
}
throw new RuntimeException(/* could not claim a manifest slot */);
```
Adapt it to whatever Goal F changed (if manifests are now sealed, the verify must compare what you SEALED, not the plaintext) — this is exactly why F goes first. Also make sure you invalidate any cached chunk map on the retry path exactly as the current code does on a successful write.

**Goal E's gate:** a `putManifest`-collision test in `tests/Laravel/Store/S3DurableTierTest.php` using an interleaving gateway double, asserting BOTH generations survive. It must NOT use plain `FakeS3Gateway` — that double has no interleaving hook, so it would pass VACUOUSLY, which is precisely why the current suite cannot see this bug. No test in that file exercises concurrency at all.

FILES YOU OWN: src/Laravel/Store/S3DurableVault.php, the S3 branch of the vault factory in src/Laravel/Providers/TeleframeServiceProvider.php (~:421-438 and the passphrase-conflict check ~:1076-1080), src/Laravel/Console/BackupCommand.php (the manifest-secret assertion ONLY), and tests/Laravel/Store/S3DurableTierTest.php.
DO NOT touch: src/Teleframe/Handler/** or src/Teleframe/Ingest/** (another lane owns Handler work), bin/standalone-smoke.php and tests/Standalone/ (already committed; if your change affects plain-PHP constructibility you MUST say so rather than editing them). Read TelegramVault and InMemoryVault for the existing VaultInterface pattern.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one test file 200, a directory suite 300). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only, plus tests/Backup/ and tests/Laravel/Store/ as regression checks.
- Never require real AWS credentials or a real MinIO process; use the shipped `tests/Laravel/Store/FakeS3Gateway.php` double. Never touch .env or a real Telegram session string.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot. src/Laravel is in the allow-list, but do not introduce preg_* anyway.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing.
- Never ask a question — find and print the answer. Scratch files only under /tmp.

DELIVERABLE, in full and SEPARATELY per goal: (a) each change with file:line and the reasoning, (b) each gate with its red-then-green proof, (c) the exact commands and exit codes including regressions, (d) honest limits — including anything you could not close, and whether sealing the manifest changes what plain-PHP constructibility means for the committed smoke harness.

I'll start with the heartbeat, then read the code.

Now the provider, the command, and the tests.

Now the class docblock (the two false claims + the honesty rewrite).

Now the constructor, sealing helpers, and the collision-proof `putManifest`.

Now add the two helpers, and widen the unreadable-post handling to cover decrypt failures.

Now the provider: pass the captured passphrase into the s3 branch.

Now the command's assertion.

Now the tests.

Two of my own tests caught real behaviour. Fixing the test design to match what the seam can actually guarantee.

Now the tamper test — asserting the security property rather than one specific refusal mode.

Both goals are done, verified red-then-green, nothing staged or committed. The `src/Teleframe/Handler/*` and `tests/Handler/*` entries are another lane's work — untouched by me.

# GOAL F — the manifest index is sealed; `generation` stops being a write primitive

## Changes

**`src/Laravel/Store/S3DurableVault.php`**
- `:146-150` — constructor gains `private readonly ?string $manifestPassphrase = null`. **Optional on purpose**: null keeps plaintext behaviour byte-for-byte and keeps the tier plain-PHP-constructible.
- `:498-505` `sealManifest()` / `:507-527` `openManifest()` — `VaultCrypto::encryptChunk` / `decryptChunk` under `manifestSealKey()`, copied from `TelegramVault::putManifest:267` and `:514-517`. The key is `VaultCrypto::deriveManifestKey($setId, $passphrase)` (`:538`), the same call as `TelegramVault:726`.
- `:371-420` read path now goes through `openManifest()` instead of a bare `json_decode`.
- **A sealed body that does not decrypt is UNREADABLE and is never re-read as plaintext JSON** — that fallback would hand back the exact forgery the seal closes.
- `:63-72` the false "ranked by the SEALED `generation`" claim replaced with what is true: the ranking is only as trustworthy as the body, and an unsealed body makes `generation => PHP_INT_MAX` a permanent pin.
- `:84-108` the "MANIFEST CONFIDENTIALITY — AN HONEST LIMIT" paragraph (whose stated reason, "the constructor deliberately takes no secret", was false) replaced: sealed whenever a passphrase exists, what null costs, and that sealing is a one-way switch per set.

**`src/Laravel/Providers/TeleframeServiceProvider.php:421-452`** — the `s3` branch now passes the `$passphrase` the closure already captured at `:404` and threw away.

**`src/Laravel/Providers/TeleframeServiceProvider.php:1081-1108`** — the two-passphrase conflict refusal is now gated on `driver === 'telegram'`. On `s3` the factory passes the resolver's return value straight into the vault and `tstore.passphrase` is never consulted by the backup path, so refusing described a split-key vault that cannot exist. (The *message* it used to assert — "chunks sealed with the first, index with the second" — is now true on `s3` too, since there is only ever one secret.)

**`src/Laravel/Console/BackupCommand.php:498-534`** — `assertManifestSecretConfigured()` no longer exempts `s3`; only `memory` returns early (process-local, nothing outlives the run). The message names the actual driver instead of the literal `"telegram"`.

## Gates

All five new tests fail against `HEAD`'s sources and pass against the change (`git show HEAD:` into place, run, restore — no stash, no checkout):

| Test | RED at HEAD | GREEN |
|---|---|---|
| `test_a_vault_without_a_passphrase_keeps_the_plaintext_manifest_behaviour` | **passes at HEAD too** (unchanged behaviour — that is the point) | pass |
| `test_a_sealed_manifest_is_not_stored_as_plaintext_json` | `Failed asserting that two strings are not identical` | pass |
| `test_a_tampered_generation_cannot_reorder_a_sealed_set` | `Failed asserting that 9223372036854775807 is identical to 6` — the brief's forgery, reproduced | pass |
| `test_a_tampered_generation_at_the_newest_slot_is_never_promoted` | `Failed asserting that 9223372036854775807 is not identical to 9223372036854775807` | pass |
| `test_a_sealed_manifest_still_restores_a_real_backup` (round trip) | **passes at HEAD too** — it round-trips because nothing was sealed, which is exactly why the raw-bytes assertion is a separate test | pass |

```
timeout -k 5 280 vendor/bin/phpunit tests/Laravel/Store/S3DurableTierTest.php   # RED:  exit 1, 5 failures / 15 tests
                                                                            # GREEN: exit 0, OK (15 tests, 39 assertions)
```

# GOAL E — `putManifest` claims a slot instead of assuming one

## Change — `src/Laravel/Store/S3DurableVault.php:207-246`

`putManifest` seals once **outside** the loop (so every retry writes the identical blob and the read-back is exact byte equality, not a coin flip on fresh AEAD nonces), then per attempt:

1. `nextManifestSequence()` → candidate slot;
2. **pre-check** `get($key) !== false` → the slot was taken since our stale listing; `continue`;
3. `put($key, $stored)`;
4. **post-check** `get($key) === $stored` → we won; clear `$wireChunkMap` and return;
5. after `MANIFEST_SLOT_ATTEMPTS = 5` losses → `RuntimeException`.

No contract change: `S3GatewayContract`'s four methods are enough. Step 2 closes the *stale-listing clobber* (we overwrite a live manifest and its writer never learns); step 4 closes the *lost-slot* case (we report success for bytes that are not ours).

## Gates — `tests/Laravel/Store/S3DurableTierTest.php`

New `InterleavingS3Gateway` double, deliberately **not** `FakeS3Gateway`: it fires a rival raw object write from inside another writer's own `get()` (the list→write window) or after its `put()`, at the sequence that writer just chose. It lives at the bottom of the test file so I stay inside my ownership set.

- `test_a_concurrent_manifest_writer_cannot_destroy_our_generation` — RED: `Failed asserting that an array contains '{"generation":9,"files":[]}'` (the rival's generation destroyed). GREEN: both manifests present, our slot is 3.
- `test_a_manifest_writer_yields_the_slot_it_actually_lost` — RED: `Failed asserting that 1 is identical to 2` (we returned a slot whose bytes were already replaced). GREEN: slot 2 skipped, re-published at 3, history reads `[9, 2]`.

```
timeout -k 5 280 vendor/bin/phpunit tests/Laravel/Store/S3DurableTierTest.php   # RED exit 1 (both) → GREEN exit 0
```

## Commands and exit codes

| Command | Exit | Result |
|---|---|---|
| `php -l` × 4 changed files | 0 | clean |
| `phpunit tests/Laravel/Store/S3DurableTierTest.php` (final) | 0 | OK 15 tests, 39 assertions |
| `phpunit tests/Laravel/Store` | 0 | OK 35 tests, 89 assertions |
| `phpunit tests/Backup` | 0 | OK 172 tests, 1043 assertions, 1 skipped (pre-existing) |
| `phpunit tests/Console` | 0 | OK 66 tests, 341 assertions |
| `phpunit tests/Standalone` | 0 | OK 44 tests, 164 assertions |
| `php bin/standalone-smoke.php` | 0 | pass |
| `phpstan --level=5` on the 3 changed `src` files | 0 | No errors |
| `php bin/scan-credentials.php` | 0 | clean, 5080 files, history complete (2 receipted pre-existing) |

No `composer verify`, no full suite — CI's. No credentials, no MinIO, no `.env`, no `preg_*`.

## Honest limits

1. **A residual TOCTOU remains, and no test can close it.** The `[our get, our put]` window is closable only by a conditional-put primitive, which `S3GatewayContract` does not have. A rival landing *inside* that window can still be clobbered. I did not add a contract method — the brief said none was needed, and the prescribed shape is what I shipped; this is the honest remainder.
2. **Sealing is a one-way switch per set.** A set whose manifests were written unsealed must be read with the same (no) passphrase. Turning sealing on does not retroactively protect objects already in the bucket, and a plaintext object under a sealed set is unreadable rather than transparently accepted. That is deliberate — a plaintext fallback would restore the forgery.
3. **An injected junk object at the newest slot fails loud**, matching `TelegramVault`'s shipped rule, so an attacker who can put objects can also deny a restore that way (a DoS, not a reorder). I pinned the security property ("never becomes latest") rather than one refusal mode, so either policy stays valid later. My own test caught this on the first run — my first draft asserted skip-the-middle, which the code does not do for the newest post.
4. **My first concurrency test was wrong and I rewrote it.** I had the rival fire inside `put()`, which is the unclosable window above, so it asserted something the contract cannot deliver. I replaced it with the `get()` hook (the closable window) and deleted the unreachable assertion rather than cementing a defect.
5. **Plain-PHP constructibility is unaffected, confirmed not assumed.** `bin/standalone-smoke.php:1023` and `tests/Standalone/PlainPhpLoadTest.php:708` both construct `new S3DurableVault('smoke-set', $gateway)` with two arguments; the new parameter is optional, and both suites pass unmodified. I did not touch either file.
6. **I narrowed the passphrase-conflict refusal, which is a behaviour change beyond sealing.** A host on `s3` with two disagreeing passphrase keys used to be refused and will now proceed with `teleframe.backup.passphrase`. I judged that correct — refusing described a split-key vault that cannot exist on that driver — but it is a judgement, and `tests/Console` (66 tests) shows nothing depended on the old behaviour.

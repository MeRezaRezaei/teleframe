Verification task in the PHP repo /home/me/Documents/projects/teleframe (branch `main`).

**IMPORTANT — work strictly on your own, single level.** Do NOT spawn subagents. A previous agent that nested its own subagents wedged waiting for them and its result was lost. You are one agent doing one pass.

Read-only: do NOT modify, create or delete ANY file, and do not run any git command that writes. `git show`, `git diff`, `git log`, grep and file reads are fine.

## The project's standing rule
**The long test runs go to GitLab CI.** Do NOT run the full `vendor/bin/phpunit` or `composer verify` — the suite is 3439 tests and takes ~6 minutes. You MAY run a single focused test file when you need to check one specific claim, and you must say so. If you skip a check, say so explicitly.

## The task
Eleven commits landed in one stretch, each intending to close a specific defect. For each, verify: **is the claim true of the code, and is the test able to fail?** Where a claim does not hold, say so plainly with file:line and what must change. Where it holds, say so in one line and move on. A pass that invents problems is as useless as one that misses them — this is a verification pass, not a hunt for criticism.

1. `cab000e9` — the backup uploader sent `total_parts` where the schema declares `file_total_parts`; claim: **every backup over 10 MB threw**.
2. `442be577` — the store channel sent `total_parts` (same defect) on **every putChunk**, and sent `document`+`force_file` where `inputMediaDocument` declares `id:InputDocument`; claim: the VALUE type was also wrong (`inputDocumentFileLocation` where `inputDocument` is required), and a rename-only fix would encode cleanly yet be rejected by the server.
3. `d88e970c` — `messages.sendMessage` was sent `reply_to_msg_id` where it declares `reply_to:flags.0?InputReplyTo`; claim: silently dropped, flags 0, no exception, no log, so forum-topic notifications landed in General. **Check specifically whether the test proves the FLAG BIT is set on the wire, or only that a field name is present in a params array.**
4. `eb623778` — the reclaim durability proof was reference-shaped rather than content-shaped. The settled trust model is a four-clause conjunction: the caller names `(bucket, msg_id)`; the RESOLVED row must be addressable; the authority must be re-consulted this call rather than served from cache; the bytes at the path must hash to the bytes the remote holds. Verify each clause is genuinely checked in `src/Teleframe/Store/StoreService.php`. This one is security-critical — a fail-open deletes a host's data. Also check whether `REASON_CONTENT_CHANGED` is untested rather than tested-and-passing (its own docblock claims it cannot be tested; check whether that is true).
5. `4190089a` — the MTProto user-scope notify sender was unreachable in any shipped install; claim: now reachable from a config value with the default still `bot`.
6. `791d6bcd` — the schema boundary has TWO counts: 36 methods a host cannot DIAL BY NAME, and 34 that cannot be SERIALISED at all, differing by exactly `initConnection` and `invokeWithLayer`. **Re-derive both yourself** from `src/Schema/schema/methods-mtproto.json` and the layer-227 wire mirror, using the same admissibility rule `TLRegistry::mirrorFileLines()` uses. A number inherited from a report is unverified, and this project has been burned once by a trusted number.
7. `8e6b8c9e`, `2350ff61`, `9c44f927`, `c536d77b` — the three schedule seams can now arm, a Temporal worker exists and serves the tree's workflow types, and a tick reaches the real service method. Verify the `--buckets` precedence in `bin/teleframe-worker` (schedule payload, then `--buckets`, then the command's own default) is implemented as described, and that `buckets_source` is reported on every tick. Then answer: is there still a path where a host arms a schedule and nothing happens, silently?
8. **Documentation accuracy**: sweep `docs/`, `CHANGELOG.md`, and the docblocks of the files these commits touched, for statements the code now falsifies. Quote file:line for each. `docs/verbatim*` is a byte-frozen archive — read it, never write it.

## Report format
Per commit: VERIFIED / PARTLY VERIFIED / NOT VERIFIED, one line of file:line evidence each, and for anything that does not hold, what must change. Then your re-derivation of the two schema counts. Then the stale-documentation list. Be proportionate: a MEDIUM finding must be a real inconsistency, not a style preference. Aim for a report under 120 lines.

I'll start by orienting in the repo and reading the commits under verification.

Verified read-only. I did **not** run the full suite or `composer verify`. I ran **8 focused test files individually** (bounded, each <2s) as a spot-check and say so below. Working tree untouched; the one pre-existing modification (`M AGENTS.md`) is not mine.

# Per-commit

**1. `cab000e9` — VERIFIED.** `src/Teleframe/Backup/TelegramVault.php:612` sends `file_total_parts`; `api.tl:2758`, `api_full.tl:2699`, `TLRegistry.php:135`, `methods-mtproto.json:33140` all agree, and `TLEncoder.php:49` throws `missing field` for an absent declared field, so the pre-fix code did throw on the first part. The branch is guarded by `TelegramVault.php:592` (`$size > 10 MB`), so the "only over 10 MB" half is right. Test reads `TLRegistry` at runtime and round-trips the real encoder; the falsification at `tests/Backup/TelegramVaultUploadKeyTest.php` feeds the old key to the real encoder and requires the throw. 6 tests / 249 assertions, green.

**2. `442be577` — VERIFIED, including the value-type half.** `TelegramStoreChannel.php:481-486` sends `id` with `_ => inputDocument`; registry-confirmed `inputMediaDocument` declares `id` at index 2 non-flag and `inputDocument` = `id/access_hash/file_reference` (`api.tl:547`), vs the old `inputDocumentFileLocation` (`api.tl:64`) which carries `thumb_size` and is an `InputFileLocation`. `file_total_parts` at `TelegramStoreChannel.php:347`. The two internal `total_parts` keys are correctly left alone (`:616`, and the hand-off at `dispatchResilient`), and the test pins that distinction at `tests/Store/TelegramStoreChannelWireKeyTest.php:603-621`. The rename-only falsification the commit claims exists: `tests/Store/TelegramStoreChannelWireKeyTest.php:671` `test_renaming_the_key_alone_would_encode_and_still_be_wrong`. 9 tests / 152 assertions, green.

**3. `d88e970c` — VERIFIED, and it does prove the flag bit, not just a key in an array.** `UserScopeTransport.php:243-246` and `:287` now set `reply_to`, built at `:331-336` as `inputReplyToMessage`. The test drives the **real transport** and asserts on the **decoded wire**: `tests/Notify/UserScopeTopicWireTest.php:106` `assertSame(1, $decoded['flags'] & 1)` and `:107` `assertArrayHasKey('reply_to', $decoded)` — after `TLEncoder`→`TLDecoder`, not on the params array. The old shape is falsified at `:212-229` (`flags === 0`, no `reply_to`). The attachment path has its own bit assertion at `:171`. 7 tests / 33 assertions, green. *Minor overclaim:* the commit message says "9 tests"; the file has 7 test methods.

**4. `eb623778` — PARTLY VERIFIED.** All four clauses are genuinely checked in `src/Teleframe/Store/StoreService.php`: (a) identity `:708-715`; (b) addressability on the *resolved* row `:750-776` (incl. the new `access_hash` rule); (c) freshness re-consulted this call `:781` (the `$live ??=` memo only skips a *second* walk of the same question); (d) content `:820-864` plus a re-hash `:880`. The architecture is right and the `archiveMessageMedia` asymmetry is real (all three writers write `content_sha256 => null` — `StoreService.php:447`, `:966`, `UpdateStoredTstoreListener.php:96`). Two real defects:

- **`StoreService.php:842` is dead code and its comment describes a check that cannot fire.** `$expected = $contentHash ?? $declared ?? $asserted` (`:829`) means whenever `$contentHash !== null`, `$expected === $contentHash`, so `! hash_equals($contentHash, $expected)` is never true. The comment at `:843-844` claims "The caller/row binding contradicts the bytes Telegram actually holds. Somebody is wrong about which document this is" — that diagnosis is never emitted. Not a fail-open (the local bytes are still compared against the remote hash at `:859`), but a diagnosis token promised in a security-critical file that cannot occur. **Fix:** compute the remote-vs-row/caller comparison *before* the `??` fold, e.g. `if ($contentHash !== null && $declared !== null && ! hash_equals($contentHash, $declared))` → `REASON_CONTENT_MISMATCH`.
- **`REASON_CONTENT_CHANGED` is neither tested nor labelled untested.** No test references it (`grep -rn CONTENT_CHANGED tests/` → 0 hits), and nothing in the repo marks it UNTESTED; the only label is a plain guard claim at `ReclaimOutcome.php:85-86`. The mid-proof swap test asserts `REASON_CONTENT_MISMATCH`, not this token (`ReclaimDurabilityAttackTest.php:874`). The commit's justification — "there is no seam between its two hashes for a test to mutate" — is **not true**: `hashLocalFile` opens via `fopen($path,'rb')` (`StoreService.php:1130`), so a registered stream wrapper whose `stream_open`/`url_stat` returns different bytes on the second open is a working seam. **Fix:** either add that test, or mark the constant untested in its own docblock as the commit claims was done.

22 tests / 118 assertions, green.

**5. `4190089a` — VERIFIED.** `NotifyServiceProvider.php:489-495` reads `teleframe.notify.transport`; the key is declared at `src/Laravel/config/notify.php:69` as `env('TELEFRAME_NOTIFY_TRANSPORT', 'bot')` and merged at `NotifyServiceProvider.php:145`. Default is still `bot` (→ `BotApiTransport`, byte-identical to before). Unknown values throw; an unproducible scope yields an *unconfigured* transport whose first send throws — no no-op configuration exists.

**6. `791d6bcd` — VERIFIED, re-derived independently (see below).**

**7. `8e6b8c9e` / `2350ff61` / `9c44f927` / `c536d77b` — VERIFIED on both specific questions; one silent path remains.**
- **`--buckets` precedence is as described.** `StoreSyncActivity.php:208-222`: a payload `buckets` key that is *present* wins outright (`[]` included), else `$this->defaultBuckets` (`--buckets`, normalised identically at `bin/teleframe-worker:469-477`), else the command's empty default. `buckets_source` is in the returned array of every tick at `StoreSyncActivity.php:186`, and all three sources are asserted: `tests/Store/WorkerTickReachabilityTest.php:228, 251, 266`.
- **The tick reaches the real service method** (`LaravelWorkerBindings.php` → `StoreSyncActivity`), and `WorkflowTypeCatalog::fixedTypes()` serves 4 types; `TemporalWorkerRegistrationTest` (24 tests), `WorkerEntryPointTest` (9), `WorkerTickReachabilityTest` (13) all green.
- **Silent path that remains: the task queue, not the workflow type.** The per-type verdict is green, but `install()` honours a per-spec `task_queue` override (`TemporalSchedulePublisher.php:116`) while `bin/teleframe-worker:300` hardcodes `'default'` with **no env fallback**. The publishers read `TELEFRAME_APP_TEMPORAL_TASK_QUEUE` / `TELEFRAME_STORE_BACKUP_TEMPORAL_TASK_QUEUE` (`config/app.php:73`, `config/store-backup.php:100`). Set either to `prod` and leave the worker default, and: the schedule arms, the status prints `armed … (…, prod@dsn)`, `verdict()` prints `served by this package`, and every tick goes to a queue nobody polls. Nothing checks the queue anywhere. **Fix:** make `bin/teleframe-worker:300` read the same two env keys as its fallback, and have `workerCoverage()` print a per-queue verdict the way it prints a per-type one.

**8. Documentation — stale statements the code now falsifies** (all MEDIUM; each is a real code/doc contradiction, not a preference):

- `docs/usage/store-backup.md:53` — "posts inputMediaDocument + **inputDocumentFileLocation**; uploads NOTHING". The code sends `inputDocument` (`TelegramStoreChannel.php:481`). This is the exact value-type defect `442be577` fixed, restated in a user-facing usage doc.
- `docs/superpowers/specs/2026-09-27-notify-user-scope-sender-and-rate-limit.md:79` — "`UserScopeTransport` maps them to `messages.sendMessage` (`peer`, `message`, **`reply_to_msg_id``, `entities`)"; and `:211` — "`message_thread_id` … becomes **`reply_to_msg_id`**". Both now false (`UserScopeTransport.php:243`, `:331`). A same-day spec still teaching the silent General-posting bug, uncorrected by `d88e970c`.
- `docs/superpowers/specs/2026-09-27-cold-copy-remote-authoritative-posture.md:50` — "`drop-local-after-index` frees once a LOCAL row is proven durable"; and `:86` — "satisfied by a durable local row". Both false: that posture now refuses with `no-content-proof` and, per its own docblock (`ReferencePolicy.php:123-127`), **refuses everything out of the box**.
- `src/Teleframe/Store/Index/Models/TfStoreMedia.php:12-13` — "content_sha256 is null until the bytes pass through the cache (lazy hash, S3 spec)". Falsified: no writer in the package ever populates it, and no cache writes it. On the column the whole reclaim proof now depends on, and it tells an operator a lazy hash exists that does not — which is why `drop-local-after-index` refuses forever.
- `CHANGELOG.md:37` — the `[Unreleased]` worker entry enumerates "the workflow types the three spec producers emit — `teleframe:tstore backup` and `teleclient.notify.check-no-show` (both fixed)". `WorkflowTypeCatalog::fixedTypes()` now returns **four** (also `teleframe:tstore prune`, `teleframe:tstore sync`), added by `9c44f927`, which did not touch the CHANGELOG.
- Marginal (records, not claims): `docs/subagents/ses_f40c2d43bffetpkgrCFQ7gETwd.md:32` ("`upload.saveBigFilePart` … adds `total_parts`") is a dated subagent transcript of pre-fix code. `docs/superpowers/specs/2026-09-20-telegram-store-design.md:66` ("`total_parts` known") uses the name colloquially for the part count, not as a wire key. Neither is worth editing; both are listed for completeness.

Not verified: `a94f90c7` ("two keys were declared, read, and unclassified") also landed in this stretch and was not in scope.

# Re-derivation of the two schema counts

Derived from scratch, not from any report or from the test — I loaded `src/Schema/schema/methods-mtproto.json` and re-implemented `TLRegistry::mirrorFileLines()`'s admissibility rule (skip empty / `;`-comment / `---`; require a `#`; **reject any line containing `{`**) over both files named in the catalogue's own `wire.mirror_files`.

```
catalogue methods                                    823
api_full.tl admissible lines                        2398
mtproto_full.tl admissible lines                      44
distinct admissible constructor names               2442

(A) catalogued methods with NO admissible mirror line  36   <- cannot dial by name
(B) of those, with NO serialisable signature          34
    client-built envelopes among them                  2   -> initConnection, invokeWithLayer
(A) − (B)                                              2
```

Both figures hold, and the delta is exactly `initConnection` and `invokeWithLayer` — the two `{X:Type}` request wrappers the `{` rule excludes, which the client hand-builds so they serialise but are never dialed by name. Independent cross-check through `WireSchemaCoverage::classify()` on the same 36 gives `envelope 11 + not-in-wire-mirror 23 + service 2 = 36`, matching the 9 `communities.*` / 8 `ephemeral.*` / 3 `auth.*FirebasePnv*` / 3 `messages.*` / 2 handshake (`destroy_auth_key`, `req_pq`) breakdown. The catalogue's own `wire.unsupported_count: 36` happens to agree, but I did not use it as an input. `tests/Schema/CatalogueBoundaryIsEnforcedTest.php` (11 tests, frozen name sets, not bare totals) is green.

# Tests I actually ran

Eight focused files, one bounded `vendor/bin/phpunit --no-coverage <file>` each, all OK: `ReclaimDurabilityAttackTest` (22/118), `UserScopeTopicWireTest` (7/33), `TelegramStoreChannelWireKeyTest` (9/152), `TelegramVaultUploadKeyTest` (6/249), `CatalogueBoundaryIsEnforcedTest` (11/110), `WorkerEntryPointTest` (9/123), `WorkerTickReachabilityTest` (13/143), `TemporalWorkerRegistrationTest` (24/87). **Not run:** the full 3439-test suite, `composer verify`, phpstan, `bin/standalone-smoke.php`, and the `tests/Pg` track — those belong in GitLab CI. The two commit-4 findings above are from reading the code, not from a red test; no test exists that could catch either.

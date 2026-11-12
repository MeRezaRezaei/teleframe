READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing it concurrently).

ABSOLUTE RULES (violating any is a failure):
- NEVER edit, create, write, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. You are strictly READ-ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40 secs. Exit 124 is a named failure you report.
- Do not run the full test suite or composer verify (too slow, other lanes are running).

YOUR SLICE: DOCBLOCKS IN src/ — the PHP source tree only. Not the markdown docs, not README/AGENTS/llms.txt/CHANGELOG (other lanes own those).

THE DEFECT CLASS: this codebase is unusually heavily documented, and real defects have already been found where a docblock promises a guarantee the code does not provide. A docblock saying "X never happens" is WORSE than no docblock, because a reader relies on it.

ALREADY-CONFIRMED — do NOT re-report these, they are known:
- StoreService.php docblock "a mislabelled document still fails its hash" — restore does no hash check.
- AccountWorker.php:42-44 "survives every restart" — resumeState is always null in production.
- Manifest::hash() has an order-insensitivity docblock that a prior wave already found (do not re-report that one specifically).
- MemoryHotCache.php:51-58 throws with no try/catch despite docs claiming soft cache failures.

WHAT TO HUNT — a docblock contradicted by the SAME FILE's code, and by other code it names:
1. THROW/RETURN contradictions: a docblock that says a method "throws" / "never throws" / "swallows" / "logs and continues" where the code does the opposite, or where the declared @throws tags do not match the actual throw statements.
2. HASH / BYTE-IDENTITY / ORDERING claims: docblocks claiming "byte-identical", "order-insensitive", "stable across runs", "deterministic" where the implementation's actual ordering or formatting differs. Manifest/hash/checksum/serialise/canonicalise code is high-value — hunt it deliberately.
3. IMMUTABILITY / PURITY claims: "never mutates", "read-only", "safe to call concurrently", "does not touch the network / the database", "no side effects" where the code does mutate or does I/O.
4. IDEMPOTENCE / ATOMICITY / TRANSACTIONAL claims: docblocks saying "idempotent", "atomic", "transactional", "all-or-nothing", "exactly once" where retries, partial writes, or a missing DB transaction contradict it.
5. CREDENTIAL / SECRET handling claims: "never logs a credential", "credentials are never written to disk", "vault never dials at construction", "no plaintext" — verify in the code. Check the logging call sites and the vault/backup code in src/Teleframe/Vault/, src/Teleframe/Backup/, src/Core/.
6. LIFECYCLE claims about Process/daemon/supervisor code: "children are always reaped", "guaranteed cleanup", "survives restart", "never orphans".
7. NAMED-SYMBOL drift: a docblock `@param`/`@return`/type hint naming a class, method, config key, env var, or column that no longer exists or has a different name.

WHERE TO LOOK (the repo is large; prioritise): src/Teleframe/ (Vault, Backup, Bus, Ingest, Control, Daemon, Backfill, AccountLifecycle, Mirror, Handler), src/Core/MTProto/ (Transport, Crypto, TL), src/Laravel/Services/, src/Schema/. Use grep for the absolute vocabulary first to find candidates, then READ the surrounding code to confirm or clear each. Do not report a grep hit alone — you must open the file and quote the actual code line that contradicts.

METHOD — precision is the whole value of this lane; a false accusation is costly:
For each finding you MUST have: the exact file:line with the quoted docblock text, the exact file:line with the quoted contradicting code, why a reader is harmed, and your confidence plus an honest note on how someone might refute it.
If you cannot quote BOTH sides, do not report it.

Also produce a "RULES OUT" list: docblock guarantees you checked and found TRUE, with the code line that proves them. A maintainer needs to know which guarantees are real — this is as valuable as the findings.

RETURN: numbered findings with severity (critical/major/minor), then RULES OUT. Include every quoted line.

I'll start by mapping the codebase and grepping for the absolute guarantee vocabulary.

Repo is large (4260 files, 131k lines). Let me grep the absolute guarantee vocabulary in parallel across categories.

Good candidate surface. Let me verify the strongest leads by reading both sides.

Handler.php and RelayTicketBroker look honest. StreamSchema has a nested-ordering question. Let me examine the hash/manifest/checksum code and the "deterministic id" claims, plus the backup/vault credential claims.

ManifestMac's `canonical()` looks suspicious — it iterates chunks in existing order without sorting, yet the docblock claims "chunk keys in a fixed order". Let me verify against ObjectManifest.

ManifestMac chunk ordering is actually safe (ObjectManifest enforces 0..n-1 order). Let me examine the strong determinism/canonicalization claims: RouteIdempotency, TLRegistry, and the backup manifest generator.

RouteIdempotency list-sorting is a real subtlety but not clean docblock drift. Let me examine the BackupRunner header (secretstream/chunk_hashes claim), the vault credential handling, and daemon lifecycle.

Backup docs are honest (they acknowledge non-determinism). Now let me look at the daemon lifecycle (AccountWorker), the Supervisor never-throw claim, and SystemProcessSpawner destructor, which are prime lifecycle targets.

Let me verify the "never dials on construct" claims and the PresenceFeed determinism claim.

Let me verify the "pure/deterministic/no I/O" claims in DataCore factories and the "re-syncs are idempotent" store claim.

Let me examine the TLRegistry canonicalization/crc32 claims and the search indexer NFC byte-identity claim.

Let me check the crc32Canonical docblock and the MirrorFactWriter ordering claims, which have strong determinism language.

Let me hunt the purity/immutability vocabulary and examine the Pruner idempotence claim and RelayFrameDialBridge "never dials" guarantee.

Let me verify the Chunker purity claim, the ChunkPlanner purity claim, and MemoryNonceRegistry's "no I/O" claim — the "pure/no I/O" assertions are easy to falsify.

Let me check the schema generator determinism claim, the RelayFrameDialBridge "never dials" guarantee, and hunt credential-logging call sites.

Let me check PasswordConfirmer's logging (credential-adjacent) and continue the credential hunt in the vault/backup code.

PasswordConfirmer is honest (logs method names only). Let me check RouteTable's "pure string work / hash order" claim, the schema regenerator ksort claim, and hunt for more named-symbol drift.

Let me check the TstoreCommand deterministic-id claim, TelegramStoreChannel's "idempotent re-post guarded by search", and the WarmLedger idempotence claim.

Let me look at the IngestGate / MemoryHotCache region and the EloquentStoreIndex idempotence, plus the Manifest generation ordering in BackupRunner which uses "sorted for deterministic manifests."

Let me hunt named-symbol drift (env vars / config keys / classes named in docblocks) and check VaultCrypto's key-derivation claims.

Let me verify a specific env var naming drift and check the config keys claimed. Let me grep for a docblock env reference and confirm it exists in config, plus verify the TELEFRAME_TSTORE_PREMIUM claim.

Let me check UpdateIngestor's "exactly once, by exactly one writer" claim and the "42" reference, plus the AccountWorker lastSequenceState.

Let me check the DumpWorkspace "NEVER resolved at construction / dir() is pure" claim and the NotificationSender guarantees.

Let me read the rest of DumpWorkspace (release idempotence claim) and check the AccountRouteSeeder idempotent claim.

These are all honest and self-consistent. This codebase is unusually disciplined about its docblocks — most "hunt" targets turned out to be carefully qualified. Let me do a couple more targeted checks on the remaining hot spots: the memory hot-cache was already confirmed, so let me look at Bus/IngestConsumer "exactly once" and the daemon reload/best-effort claims, plus Named-symbol drift via grepping docblock class references that may not exist.

Let me examine the "exactly once" transition claims (TelegramSessionRevoked, TelegramAccount) and the RateLimitPolicy atomic-attempt claim.

I've now surveyed the high-value targets thoroughly. This codebase is exceptionally disciplined — nearly every absolute claim is carefully hedged with honest caveats. My findings are real but the bar I set (quote BOTH sides) eliminated most candidates. Let me do a final verification on the two I'm least sure about, and check the RateLimitPolicy atomic-attempts claim.

Let me verify one more angle on StreamSchema — whether all three named paths (updates, dead-letter, forwarded) actually use the canonical `encode()`.

The StreamSchema docblock names three paths (updates, dead-letter, forwarded targets). Let me verify each actually uses the canonical encode.

Let me verify the TelegramVault manifestKey byte-identity claim that the pruner GC depends on, and check the dead-letter shape claim.

Let me verify the Pruner class claim "delete() on the vault is idempotent, so repeated prunes are no-ops" against TelegramVault::delete, which the VaultInterface doc says throws when absent.

Let me verify the notify "never swallowed / always rethrown" claims against code, and check the ContainerResolver "guaranteed to refuse" claim.

These are honest. I have now done a thorough, precision-focused sweep. This codebase is exceptionally disciplined about its docblocks — nearly every absolute claim carries an explicit honest caveat, and my "quote both sides" bar eliminated most grep hits. Let me record the confirmed findings and check the `check_user_feedback` before finalizing.

I've completed a precision-focused sweep of the PHP source tree. Let me note the methodology outcome before the report: this codebase is unusually disciplined — nearly every absolute docblock claim carries an explicit, honest caveat (e.g. RelayTicketBroker documents its own TOCTOU window; MemoryNonceRegistry states atomicity comes "from LACK OF CONCURRENCY"). My "must quote BOTH sides" bar eliminated the large majority of grep hits. The confirmed defects are real but **minor**, and I present them honestly with refutations.

## FINDINGS

**1. MINOR — `StreamSchema` "byte-identical / fixed key order" does not canonicalize the nested `update` payload.**
`src/Teleframe/Bus/StreamSchema.php:13-16`:
> "Every stream entry (updates + dead-letter + forwarded targets) carries the same stable shape — {account_id, update, ts} — serialized in a fixed key order so payloads are byte-identical for identical entries and can be diffed/verified without drift."

The encoder fixes only the three top-level keys and passes `update` through by value, preserving the caller's key order (`StreamSchema.php:50-54`):
```php
$canonical = [
    'account_id' => (int) $entry['account_id'],
    'update' => (array) $entry['update'],
    'ts' => (int) $entry['ts'],
];
```
`json_encode` (line 56) preserves associative-array insertion order, so nothing sorts keys *inside* `update`. Two entries carrying the same logical update but assembled with different nested key order encode to different bytes.
- **Why a reader is harmed:** the phrase "fixed key order … byte-identical … without drift" reads as a canonicalization guarantee and invites a byte-comparison verifier. That verifier false-mismatches when the same update was built with different nested key order by different producers.
- **Confidence: medium.** **Honest refutation:** "identical entries" may strictly mean `===`-identical arrays (nested order included), and decode→encode round-trip *is* stable, so the literal claim can hold. Also, the sibling `RouteIdempotency::sortedKeys` (`src/Teleframe/Ingest/RouteIdempotency.php:169-178`) *does* recursively `ksort` and explicitly claims "stable across key order at any depth" — so the author knows the distinction, which cuts toward this being an imprecise sentence rather than a real guarantee.

**2. MINOR — same docblock's "same stable shape" is contradicted on the dead-letter path, which appends fields.**
`StreamSchema.php:13-14`: "Every stream entry (updates + dead-letter + forwarded targets) carries the same stable shape — {account_id, update, ts}."
But `src/Teleframe/Bus/IngestConsumer.php:570-577` posts dead-letter entries as the original fields **plus** a tag:
```php
$this->redis->xadd(StreamSchema::DL, '*', $fields + $tag, ['maxlen' => self::DL_MAXLEN]);
```
where `$tag` can add `reason` and `error` (lines 572-575). A dead-letter entry therefore carries `{account_id, update, ts, reason?, error?}` — not "the same stable shape."
- **Why a reader is harmed:** minor — a consumer expecting the strict 3-key envelope on a DL entry meets extra keys. Functionally harmless because `decode()` only checks that the three keys are *present* (`StreamSchema.php:88-92`) and ignores extras.
- **Confidence: low.** **Honest refutation:** the sentence is about the shared base shape; additive per-entry annotation is arguably not a violation of "stable shape," and the wording is loose rather than promising an exact envelope.

*(No CRITICAL or MAJOR findings. Both candidates above are marginal; I report them with their refutations so you can judge, per the "if you cannot quote BOTH sides, do not report it" rule — I could quote both sides here, but neither is a clear-cut lie.)*

## RULES OUT — guarantees checked and found TRUE (with the proving code line)

- **`Handler` immutable record + deterministic id** — `src/Teleframe/Handler/Handler.php:27-61`: all promoted props `readonly`; `id()` = `substr(hash('sha256', hashable()),0,16)`, closure fallback via per-process counter as documented (lines 52-53).
- **`RelayTicketBroker` redeem-exactly-once** — `src/Laravel/Services/RelayTicketBroker.php:205-224`: Redis path uses a single Lua GET+DEL (`eval`, lines 208/210); non-Redis falls back to read-then-delete, and the docblock explicitly says so (lines 28-34, 111-114). Honest.
- **`ManifestMac` canonical chunk order** — `ManifestMac.php:82-119` iterates chunks in given order, but `ObjectManifest::assertChunkOrder` (`ObjectManifest.php:319-333`) enforces exactly `0..count-1` ascending on **both** construction (line 103) and parse (line 200), so the "fixed chunk order" claim is upheld upstream. TRUE.
- **`ExportedAuthorization` never logs/renders bytes** — `src/Teleframe/Passport/ExportedAuthorization.php:63-69`: `toArray()` returns only `id` and `strlen(bytes)`. TRUE.
- **`Supervisor::__destruct` never throws** — `src/Teleframe/Supervisor/Supervisor.php:275-282`: `try { stop(); } catch (\Throwable) {}`. TRUE.
- **`SystemProcessSpawner::__destruct` never throws** — `src/Teleframe/Supervisor/SystemProcessSpawner.php:209-225`: every `kill()` wrapped in `try/catch (\Throwable)`. TRUE.
- **`PresenceFeed` — EVERY announce() publishes, never throws** — `src/Teleframe/Realtime/PresenceFeed.php:39-59`: no early return, publish always attempted, failures caught+logged, never rethrown. TRUE.
- **`LazyUserScope` never dials on construct** — `src/Teleframe/Notify/LazyUserScope.php:70-116`: constructor stores the closure (`Closure::fromCallable`), resolution deferred to `scope()`. TRUE.
- **`DialogPeerResolver` never dials at construct** — `src/Teleframe/Notify/DialogPeerResolver.php:76-89`: stores `LazyUserScope` + int; `resolved()` false until `__invoke`. TRUE.
- **`PasswordConfirmer` never logs the password, always rethrows** — `src/Teleframe/Passport/PasswordConfirmer.php:83-94`: logs method-name chain only, wraps+rethrows as `PassportLoginException`. TRUE.
- **`MemoryNonceRegistry::consume` no-I/O / unset-before-return** — `src/Teleframe/Passport/MemoryNonceRegistry.php:77-91`: reads local array, `unset` (line 80) before any return; no syscall. TRUE.
- **`Chunker` pure, no I/O** — `src/Teleframe/Backup/Chunker.php:20-34`: `substr` + `hash('sha256', …)` only. TRUE.
- **`DumpWorkspace` never creates dir at construct; `dir()` pure** — `src/Teleframe/Store/Backup/DumpWorkspace.php:54-69,79-84`: constructor stores string; `dir()` is `rtrim`/string only; `mkdir` only in `spool()` (line 83). TRUE.
- **`AccountRouteSeeder` idempotent insert-if-absent** — `src/Teleframe/Ingest/AccountRouteSeeder.php:54-68`: `exists()` check then insert-only-if-missing. TRUE.
- **`Pruner` "delete() is idempotent, repeated prunes are no-ops"** — `TelegramVault::delete` (`src/Teleframe/Backup/TelegramVault.php`) returns silently when the id list is empty; `Pruner.php:96-105` only calls delete for chunk-shaped names. TRUE.
- **`EloquentStoreIndex` re-syncs idempotent** — `src/Teleframe/Store/Index/EloquentStoreIndex.php:22-28,58-66,113-119`: `updateOrInsert` on natural keys (`account_id`+`bucket`[+`name`/`msg_id`]). TRUE.
- **`StoreMaintenanceScheduleSpec::installSpec()` deterministic, no fresh id/ts/uuid** — `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php:124-136`: fixed literal keys `'tstore-hot-cache-prune'`/`'tstore-registry-sweep'`, no time/UUID. TRUE.
- **`RelayFrameDialBridge` seating never dials** — `src/Core/MTProto/Transport/RelayFrameDialBridge.php:194-223`: builds `new EncryptedConnection($session)` with no socket; the socket opens later via frame pump. TRUE.
- **`TelegramAccount::markRevoked` idempotent** — `src/Teleframe/Vault/TelegramAccount.php:131-141`: returns false if already revoked, else stamps + saves + returns true. TRUE.
- **`ContainerResolver::refusing()` guaranteed to refuse** — `src/Teleframe/Store/Schedules/Worker/ContainerResolver.php:63-66,88-99`: empty factories ⇒ `resolve()` always throws naming the seam. TRUE.
- **`WarmLedger::record` idempotent** — `src/Teleframe/Warm/WarmLedger.php:111-124`: same `(sha,result)` returns early. TRUE.
- **`TelegramStoreChannel::ensureRegistry` idempotent re-post** — `src/Teleframe/Store/TelegramStoreChannel.php:499-513`: searches for existing marker, returns null if present. TRUE.
- **`ModelGenerator::useLines` ksort-deterministic** — `src/Schema/Generator/ModelGenerator.php:696-712`: dedupes then `ksort`. TRUE.
- **`SchemaRegenerator::businessDeclarations` deterministic** — `src/Schema/Generator/SchemaRegenerator.php:432-436`: `glob` then `sort($files)`; result ksort'ed by caller (line 412). TRUE.
- **`RouteIdempotency::keyFor` stable across key order at any depth** — `src/Teleframe/Ingest/RouteIdempotency.php:169-178`: recursive `sortedKeys` + `ksort(SORT_STRING)` at every level. TRUE.
- **`MessageSearchIndexer::toNfc` honest fallback** — `src/Teleframe/Ingest/MessageSearchIndexer.php:585-599`: returns input unchanged only on Normalizer `false`, as documented. TRUE.
- **`VaultCrypto` Argon2id params** — `src/Teleframe/Backup/VaultCrypto.php:63-70`: matches the documented opslimit/memlimit/alg. TRUE.

**Already-known items I did not re-report** (per instructions): `StoreService.php` mislabelled-doc hash claim; `AccountWorker.php:42-44` "survives every restart"; `Manifest::hash()` order-insensitivity; `MemoryHotCache.php:51-58`. I confirmed `AccountWorker::buildLiveScope` (`AccountWorker.php:255-282`) reads `session_string`/`session_data` fresh each build and never receives a persisted `resumeState`, consistent with the known finding.

No files were modified — this lane was strictly read-only.

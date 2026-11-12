You are an L1 agent. You own ONE half of a goal: make the S3 gateway reachable as a real DURABLE BACKUP TIER. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

IMPORTANT CONTEXT — you are inheriting the residue of an agent that CRASHED mid-work (AI provider 500). Its work is in the tree. Do NOT start over, and do NOT trust it blindly: verify each piece yourself before relying on it.

THE GOAL (docs/verbatim-goals.md, "Cycle 38 — Goal D", half 2). Operator's verbatim, docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47: "converts telegram into a permanent backup storage with ftp or rsync or s3 api THE S3 IS GOOD and it should treat telegram as a backup storage". Anchor: docs/verbatim/2026-09-27-notes.md:628 "we must get ready for first version usage".

THE DEFECT: `S3GatewayContract`'s ONLY consumer in the entire package was `MinioHotCache` — the tstore HOT CACHE, which is by definition evictable and is not a backup. So the operator's S3 never reached the durable path: `teleframe:backup` could write to Telegram or to a process-local InMemoryVault and to nothing else.

WHAT THE DEAD AGENT ALREADY DID (do not redo, do not touch):
- It wrote the SPECIFICATION as a test: tests/Laravel/Store/S3DurableTierTest.php (8 tests, currently all erroring). READ THIS FILE FIRST AND IN FULL — it is your frozen contract. Its class docblock states the design decision you must honour.
- It completed the configurability half: the provider's S3GatewayContract binding now reads `teleframe.tstore.s3` (endpoint/region/bucket/key/secret/use_path_style) instead of literals, and src/Laravel/config/teleframe.php has the matching env keys. BOTH ARE DONE AND CORRECT — leave them alone.

YOUR DELIVERABLE — build the class the test is waiting for:
Create `MeRezaRezaei\Teleframe\Laravel\Store\S3DurableVault` in a NEW file src/Laravel/Store/S3DurableVault.php. Per the test's own docblock, it must implement the ENGINE's `VaultInterface` (read src/Teleframe/Backup/VaultInterface.php and its TWO existing transports, TelegramVault and InMemoryVault, to copy their exact shape, contract and error behaviour). The design rationale the test states, and which you should follow: "S3 is a third transport", a run written to S3 is a REAL backup run using the SAME `BackupRunner` the Telegram path uses — encrypted and deduped identically, not a bespoke side channel — and the layering matches MinioHotCache exactly, so the ENGINE never learns about S3; the Laravel Store layer adapts it.

The four tests that need it (read them for the exact contract — method names, semantics and edge cases are all specified there):
  - test_a_backup_written_to_the_gateway_is_restored_out_of_it (line ~165): a real BackupRunner write then a real Restorer read through the gateway, round-tripped.
  - test_the_s3_tier_reads_the_highest_generation_not_the_newest_write (line ~214): restore must select by GENERATION, not by write recency. This is a correctness property, not an implementation detail.
  - test_the_s3_tier_resolves_a_plaintext_address_through_the_ciphertext_book (line ~233): an address given in plaintext must resolve through the ciphertext book.
  - test_the_container_builds_an_s3_vault_for_the_s3_backup_driver (line ~268): the container must build the vault for an `s3` backup driver.

The whole file runs on `FakeS3Gateway`, the in-memory S3GatewayContract double this repo ALREADY SHIPS at tests/Laravel/Store/FakeS3Gateway.php. Use it. No MinIO process, no AWS account, no network, no real credentials — that is the entire point of testing at the VaultInterface seam.

OWNERSHIP SPLIT — a PARALLEL agent is handling the configurability leftovers at the same time as you. YOU OWN:
  - the NEW file src/Laravel/Store/S3DurableVault.php
  - src/Laravel/Providers/TeleframeServiceProvider.php — ONLY the backup-driver registration region around line 419, where it currently throws `unknown backup driver "s3" — expected memory|telegram`. Read that region and add 's3' consistently with how 'memory' and 'telegram' are wired.
YOU MUST NOT edit: tests/Laravel/Store/S3DurableTierTest.php (it is the frozen contract, and the other agent is fixing one helper-signature bug in it — leave it entirely alone), src/Laravel/Store/AwsSdkS3Gateway.php, the provider's S3GatewayContract binding near line 676, or anything under src/Teleframe/Ingest/ or tests/Ingest/ (dirty from other committed work).
If the other agent has not yet registered the 's3' driver when you run the suite, tests 1-4 may still error — that is their work, not yours. YOUR definition of done is: tests 5-8 green, and the two other backup drivers ('memory', 'telegram') still behaving exactly as before.

Read the neighbouring classes before writing: src/Laravel/Store/MinioHotCache.php (how the Laravel layer adapts an S3GatewayContract), src/Laravel/Store/S3GatewayContract.php, src/Laravel/Store/AwsSdkS3Gateway.php, src/Teleframe/Backup/VaultInterface.php, TelegramVault, InMemoryVault, and the container region at src/Laravel/Providers/TeleframeServiceProvider.php:419.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, one test file 200, a directory suite 300). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify` or the full phpunit suite — that belongs to GitLab CI. Bounded targeted runs only, plus `vendor/bin/phpunit tests/Backup tests/Laravel/Store/ tests/Store/` as regression checks.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot. src/Teleframe and src/Core are STRICTLY zero-regex — do not introduce preg_* in your new file.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing. Other agents are working in the same tree.
- Never require real cloud credentials, never touch .env or a real Telegram session string. Never ask a question — find and print the answer.

DELIVERABLE, reported back in full: (a) the new class with a summary of its design and how each of the four contract tests is satisfied, (b) the provider change with file:line, (c) the test output showing tests 5-8 green plus the regression runs, (d) the exact commands and exit codes, (e) every honest limit you could not close. If the full contract turns out to be larger than one honest pass, implement what you can, leave the tree coherent and green, and write the exact remaining step into a docblock so the next cycle inherits it. A half-done honest limit is acceptable; a faked pass is not.

I'll start by reading the frozen contract and the surrounding classes.

Now I have the full picture. Writing the vault:

Now the provider registration:

The import was already added by the parallel agent. Verifying my edit landed:

Both agents edited the same region. Let me inspect:

Duplicate block from our parallel edits. Removing mine and keeping the other agent's (functionally identical), preserving the corrected error message:

All 8 green. Now the regression runs:

Let me verify phpstan on my two files, plus the credential scan, and confirm I introduced no regex:

The `list()` contract declares `key: string`, so my defensive checks are dead per phpstan. Simplifying to match the interface:

All green. Nothing staged or committed.

## (a) The new class — `src/Laravel/Store/S3DurableVault.php`

`MeRezaRezaei\Teleframe\Laravel\Store\S3DurableVault implements VaultInterface`, constructed as `new S3DurableVault(string $setId, S3GatewayContract $gateway)`. Plain-PHP-constructible, no DI graph, no secret required.

**Design.** Object layout under the one configured bucket:
- `teleframe-backup/<setId>/chunks/<ciphertext sha256>`
- `teleframe-backup/<setId>/manifests/<zero-padded 16-digit sequence>`

Four decisions worth naming:
- **Chunk objects are named by the CIPHERTEXT hash**, never the plaintext address, so the plaintext→ciphertext book lives only in the manifest's `wire_chunks` — same rule as the other two tiers.
- **Ranking is by the sealed `generation`**, with the key sequence used *only* to break ties and to identify the newest post. `S3GatewayContract::list()` is a flat key listing with no recency signal, so "newest key wins" would have been the wrong default here.
- **Fault behaviour is the opposite of `MinioHotCache`, deliberately.** The hot cache swallows a down gateway so a cold cache falls through to Telegram; a backup tier has no fallback, so a swallowed write would be a backup that reported success and stored nothing. Every gateway call propagates; only the client's `false` is read, as a miss.
- **`wireNamesFor()` is exposed** — `Pruner` duck-types it (`Pruner.php:138`) and without it the chunk GC would treat every live chunk as an orphan. `findMessagesByName()` returns the *bare* hash as the entry name because `Pruner::isChunkName` matches exactly 64 lowercase hex chars; manifest entries are prefixed `m` so the GC skips them structurally.

**How each contract test is satisfied:**
1. *Round-trip* — real `BackupRunner` → `putChunk`/`putManifest` → gateway; real `Restorer` → `getLatestManifest` (generation-ranked) + `getChunk` (address-book resolution). Restores after the source file is unlinked.
2. *Highest generation* — `readManifests()` usorts by `generation` desc, sequence desc. The rollback (gen 5 written first, gen 2 last) loses correctly.
3. *Ciphertext book* — `getChunk()` resolves through `wireChunkMap()`; the plaintext hash is never a key because keys are namespaced *and* ciphertext-named.
4. *Container wiring* — the provider's `s3` branch resolves `$app->make(S3GatewayContract::class)`, and `gateway()` exposes it so the test can assert identity.

## (b) Provider change
`src/Laravel/Providers/TeleframeServiceProvider.php:421-441` — an `if ($driver === 's3')` branch inside the `VAULT_FACTORY_KEY` closure, mirroring the `memory` branch. The unknown-driver message at `:443` now reads `memory|telegram|s3`. The `use` import is at `:75`.

**One honest note on process:** the parallel agent had independently written an equivalent `s3` branch into the same region while I was working, so the file briefly carried two identical blocks. I removed mine and kept theirs (functionally identical, mine only added a note about `account`/passphrase), keeping my corrected error message. Net result is one branch. Worth flagging to whoever reads the diff, since the surviving comment is the other agent's prose.

## (c) Test output
```
vendor/bin/phpunit tests/Laravel/Store/S3DurableTierTest.php
OK (8 tests, 21 assertions)                              EXIT=0

vendor/bin/phpunit tests/Backup tests/Laravel/Store/
Tests: 200, Assertions: 1114, Skipped: 1                 EXIT=0
vendor/bin/phpunit tests/Store/
Tests: 564, Assertions: 2337, Skipped: 5                 EXIT=0
```
All 8 pass — including tests 1-4, which the other agent had unblocked. `memory` and `telegram` are unchanged and covered by the green `tests/Backup` suite (the 1 skip is pre-existing, not mine).

Static analysis and hygiene, on my two files only:
```
vendor/bin/phpstan analyse src/Laravel/Store/S3DurableVault.php --level=5           [OK]  EXIT=0
vendor/bin/phpstan analyse .../TeleframeServiceProvider.php --level=5                [OK]  EXIT=0
php bin/scan-credentials.php                                    clean, 5076 files    EXIT=0
```
`grep -c preg_ src/Laravel/Store/S3DurableVault.php` → `1`, and that single hit is the word `preg_*` inside the docblock stating the policy is honoured. No regex, no credentials, no network, no `tests/Ingest/` or generated files touched, nothing staged or committed.

## (e) Honest limits
1. **Manifests are stored as plaintext JSON, not AEAD-sealed.** `TelegramVault` seals them; this tier does not, so a manifest in the bucket reveals the file tree, per-file chunk order and the Argon2id salt to anyone who can list it. Chunks remain sealed — that's `BackupRunner`'s job and it is unaffected. The reason is in the class docblock: sealing needs the set passphrase at the vault, and this constructor deliberately takes no secret so the tier is plain-PHP-constructible; and `VaultInterface` requires sealing only of implementations talking to an *untrusted channel*, which a credentialed bucket is not. The fix (thread `teleframe.backup.passphrase` in; wrap `putManifest`/the read path in `VaultCrypto::encryptChunk` + `deriveManifestKey($setId, $passphrase)`) would break the frozen round-trip contract, which posts a manifest with no passphrase available. **The exact remaining step is written into the `MANIFEST CONFIDENTIALITY` section of the class docblock** for the next cycle.
2. **`list()` is the only inventory.** There is no prefix-scoped listing on `S3GatewayContract`, so `findMessagesByName('')` and `listManifests()` each walk the whole bucket. A bucket shared with the hot cache or a large one makes the prune walk O(bucket). Adding a `listByPrefix` to the contract is the future fix, and it would need `AwsSdkS3Gateway` + `FakeS3Gateway` changes — files I was told not to touch.
3. **`putManifest` is not atomic against a concurrent writer.** The next sequence is `max(existing) + 1`, so two simultaneous `run` calls on one set could collide on a key. The per-set Redis lock `BackupRunner` already holds makes this unreachable through the normal path, but the class itself offers no protection against an out-of-band writer.
4. **The rollback tripwire is per-instance**, as on `TelegramVault` — a fresh process re-reads the bucket from scratch and accepts whatever it finds. That is inherited behaviour, not a regression, but it means the tripwire catches a mid-process rollback only.
5. `composer verify` and the full suite were not run — CI's lane. My phpstan/credential checks were scoped to the two files I own, so a cross-file regression elsewhere in `src/` is not ruled out by what I ran.

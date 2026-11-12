You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the S3/Store backup tier, shipped hours ago) end to end. You MUST NOT expand into other surfaces, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents work in the same tree; your report is the only deliverable). At most TWO narrow subagents, shallow — keep it shallow and report within a reasonable time even if not everything is resolved.

YOUR SURFACE: THE NEW S3 DURABLE BACKUP TIER, WHICH WAS BUILT BUT AUDITED BY NOBODY. Brand-new code (commit 3f922fce) is exactly where defects hide, because it shipped with its own tests written by the same author in the same pass. The operator's requirement, verbatim (docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47): "converts telegram into a permanent backup storage with ftp or rsync or s3 api THE S3 IS GOOD and it should treat telegram as a backup storage". First-release anchor: docs/verbatim/2026-09-27-notes.md:628 "we must get ready for first version usage".

THE CODE: src/Laravel/Store/S3DurableVault.php (new, ~20KB), src/Laravel/Store/AwsSdkS3Gateway.php, src/Laravel/Store/S3GatewayContract.php, and the `s3` branch of the vault factory at src/Laravel/Providers/TeleframeServiceProvider.php around line 421. Its tests are tests/Laravel/Store/S3DurableTierTest.php (8 tests) plus the existing tests/Backup/ suite. The two existing transports it must match are TelegramVault and InMemoryVault behind src/Teleframe/Backup/VaultInterface.php.

THE FOUR SEEDS — each is an honest limit its own author recorded, and each is untested by construction:
1. **Manifests are plaintext JSON, not AEAD-sealed.** TelegramVault seals its manifests; this tier does not, so anyone who can LIST the bucket sees the file tree, per-file chunk order and the Argon2id salt. The author's reasoning: sealing needs the set passphrase at the vault, and the constructor deliberately takes no secret to stay plain-PHP-constructible. Chunks are unaffected. Assess whether that reasoning holds — specifically, whether `teleframe.backup.passphrase` is already resolved somewhere the vault could legitimately read it (check src/Laravel/Providers/TeleframeServiceProvider.php and the backup command), because if it is available, "we could not get a secret" may be false and the real question becomes only about the constructor's ergonomics.
2. **`putManifest` is not atomic against a concurrent writer.** The next sequence is `max(existing) + 1`, so two simultaneous runs on one set could collide on a key. The author notes `BackupRunner`'s per-set Redis lock makes this unreachable through the normal path. Verify that claim — is the lock really always held, and is it held on the S3 path as well as the Telegram path? If the S3 path reaches `putManifest` without the lock, that is a real defect, not a limit.
3. **No prefix-scoped listing on `S3GatewayContract`.** `listManifests()` and `findMessagesByName()` each walk the WHOLE bucket, so a prune is O(bucket), and a bucket shared with the hot cache makes it worse. Quantify: what does this cost at a realistic volume (a bucket with a large media cache plus a few hundred backup generations)?
4. **The generation-rollback tripwire is per-instance.** A fresh process re-reads the bucket and accepts whatever it finds, so the tripwire catches a mid-process rollback only. Decide whether that is acceptable for a BACKUP (a backup that silently restores an older generation after a crash is a real data-loss shape) or whether it needs to be durable.

METHOD (falsify, do not confirm): the tests were written by the author of the code, so assume the tests agree with a bug rather than the reverse. Look for what the tests do NOT assert. Where checkable, PROVE it with a throwaway PHP snippet under /tmp (NEVER in the repo) using the shipped `FakeS3Gateway` double at tests/Laravel/Store/FakeS3Gateway.php, or one bounded targeted phpunit file. Rank by blast radius x likelihood x cheapness. Report the single strongest goal with the verbatim slice, file:line evidence, the minimal concrete change, and a falsifiable test. Name what you ruled out.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only.
- Never require real AWS credentials or a real MinIO process; use the shipped FakeS3Gateway. Never touch .env or a real Telegram session string.
- Never commit, never push. Read-only git only; no git add/checkout/stash/clean.
- Never ask a question — find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the ranked goal with verbatim slice, evidence, minimal fix, falsifiable test, (b) a verdict on each of the four seeds — is the author's stated reason sound, and is it a limit or a defect?, (c) what you ruled out, (d) "NO OTHER GOAL" if that is the truth. Be concrete with file:line. Do not pad.

I'll start by reading the code in question.

Now the falsification. Scratch snippet under /tmp:

A and C need sharper simulations — fixing both:

Report.

---

## (a) RANKED GOAL

**GOAL: `putManifest()` silently destroys a backup generation when the per-set lock is degraded — and the lock IS degraded on a normal, documented path. This is a DEFECT, not seed 2's "limit".**

**Verbatim slice** — `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47`:
> "the app that converts telegram into a permanent backup storage with ftp or rsync or s3 api THE S3 IS GOOD and it should treat telegram as a backup storage"

and the first-release anchor `docs/verbatim/2026-09-27-notes.md:628`: "we must get ready for first version usage".

**Evidence**

1. `src/Laravel/Store/S3DurableVault.php:455-470` + `:171-178` — the sequence is read-then-write with no compare-and-set:
   `nextManifestSequence()` walks `list()`, takes `max(...)+1`, then `putManifest` writes `manifests/<padded>`. `S3GatewayContract` (`src/Laravel/Store/S3GatewayContract.php:19-32`) has `put/get/delete/list` only — **no conditional put, no ETag, no If-None-Match**. There is no primitive in the seam that could make it atomic.

2. The author's claim that the lock makes this "unreachable" is **false**. `src/Teleframe/Backup/BackupRunner.php:298-331` — `acquireSetLock()` returns `['acquired' => false, 'unavailable' => true]` in **two** ordinary cases: no Redis-backed cache store at all (`:301-308`), and any `Throwable` from the Redis `SET NX` (`:322-328`). `BackupRunner.php:152-161` then **proceeds anyway** — "Redis unavailable: proceed WITHOUT the lock". That is a documented, intentional degradation, on every driver, so it applies to the S3 path exactly as to Telegram.

3. **Proven** (`/tmp/s3audit/probe2.php`, throwaway `RacingGateway` double interleaving a second writer inside the `list()`→`put()` window):

```
manifests in bucket: [1]  (expected [1,2])
VERDICT: GENERATION 2 LOST SILENTLY — one manifest object, overwritten
what a restore now reads: 1
```

Two concurrent runs, both succeeding, both reporting success, and one whole generation — including every file and chunk index it carried — is gone with no exception anywhere and no log line. For a backup tier this is the exact shape the class's own docblock says it exists to end (`S3DurableVault.php:62-69`: "a silently swallowed write is a backup that reported success and stored nothing — the exact lie this class exists to end"). Note the irony is exact: the author built the fault behaviour right, then shipped the identical lie one layer up.

The window is wide, not theoretical: `nextManifestSequence()` walks the **entire bucket** (seed 3) before the write, so on a bucket with a media cache the list takes tens of milliseconds of open window per manifest post.

**Minimal concrete change** (one method, no contract change):
Make `putManifest` collision-proof by never writing a key twice. Put first, verify, retry:
```php
public function putManifest(string $json): string
{
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $sequence = $this->nextManifestSequence();
        $key = self::manifestKey($this->setId, $sequence);
        $this->gateway->put($key, $json);
        if ($this->gateway->get($key) === $json) {          // we won the key
            $this->wireChunkMap = null;
            return (string) $sequence;
        }
        // lost the race — our payload was overwritten; take the next slot
    }
    throw new RuntimeException("could not claim a manifest slot for set {$this->setId} after 5 attempts");
}
```
This works on the existing four-method contract (no `If-None-Match` needed), converts a silent loss into either a win or a loud failure, and costs one extra `get`. The stronger fix is `If-None-Match: *` on `AwsSdkS3Gateway::put`, but that widens the contract, so it is the follow-up, not the minimum.

**Falsifiable test** (add to `tests/Laravel/Store/S3DurableTierTest.php`, uses only the shipped `FakeS3Gateway`):
```php
public function test_a_lost_manifest_race_never_silently_drops_a_generation(): void
{
    $gateway = new InterleavingS3Gateway;   // test double: runs $rival->putManifest()
                                             // inside the FIRST list() of the second call
    $a = new S3DurableVault('set-a', $gateway);
    $b = new S3DurableVault('set-a', $gateway);

    $a->putManifest((string) json_encode(['generation' => 1]));
    $b->putManifest((string) json_encode(['generation' => 2]));

    $generations = [];
    foreach ($gateway->listAsMap() as $bytes) {
        $generations[] = json_decode($bytes, true)['generation'];
    }
    sort($generations);

    self::assertSame([1, 2], $generations,
        'a collided putManifest must not overwrite the rival generation');
}
```
Today this asserts `[1]` and fails. Note it must NOT use plain `FakeS3Gateway` — that double has no interleaving hook and would pass vacuously, which is precisely why the current suite cannot see this. That missing hook is itself worth noting: **no test in the file exercises concurrency at all**.

**A cheap second guard, same root cause:** `BackupRunner.php:161` degrading silently should at minimum be visible where it matters. The prune path already does this (`src/Laravel/Console/BackupCommand.php:277-279` prints `WARNING: prune … ran WITHOUT the lock`). The run path degrades to a PSR-3 warning, which on the default `NullLogger` is invisible. Not the ranked goal; name it as the follow-on.

---

## (b) VERDICTS ON THE FOUR SEEDS

**Seed 1 — plaintext manifests. THE AUTHOR'S REASON IS FALSE; the secret is already in hand, in scope, on the line above.**
`src/Laravel/Providers/TeleframeServiceProvider.php:402` resolves it at bind time —
`$passphrase = self::resolveBackupPassphrase($app->make('config'));`
— and the returned closure captures it: `return static function (string $setId) use ($app, $passphrase)`. The S3 branch is `src/Laravel/Providers/TeleframeServiceProvider.php:421-438`, **inside that same closure**, with `$passphrase` already a captured variable, and it discards it: `return new S3DurableVault($setId, $gateway);`. The stated reason (b) — "sealing needs the set PASSPHRASE at the vault, and this constructor deliberately takes no secret" — describes a constraint that does not exist at the call site. Only the constructor's *signature* lacks it. The real question is one optional constructor argument, not a missing secret.

Worse, the consequence is **concealed from the operator by a second false**:
- `src/Laravel/Console/BackupCommand.php:509-511` — `assertManifestSecretConfigured()` **returns early for every driver except `telegram`**. So an operator running `--driver=s3` with no passphrase configured is told nothing, while the method's own docblock (`:498-508`) states as a universal fact that "The manifest INDEX is sealed by the vault with a key derived from teleframe.backup.passphrase".
- `src/Laravel/Providers/TeleframeServiceProvider.php:1076-1080` still throws its "chunks are sealed with the first and the manifest index with the second" conflict error on the S3 driver — a message asserting a sealing that does not happen there.

**Third false, and this one is load-bearing for correctness, not just secrecy:** `S3DurableVault.php:57-59` says manifests are "ranked by the **SEALED** `generation` inside the body", and `:186` repeats "the SEALED generation". They are **not sealed** — `BackupRunner.php:215-227` hands over plain `json_encode` of an array whose `generation` is a bare int. So the entire anti-rollback ordering rests on an attacker-and-rollback-controlled plaintext integer. Which makes seed 1 and seed 4 the same defect wearing two hats: an unsealed `generation` is a *write* to the ordering key by anyone with bucket write access, not merely a disclosure. **Proven** (`/tmp/s3audit/probe.php`): a manifest injected with `generation => PHP_INT_MAX` is read back as `9223372036854775807` by a fresh process, permanently pinning "latest" to attacker-chosen content for the life of the set.

Verdict: **defect, not limit**, and the strongest confidentiality finding on the tier. Minimum fix: add `?string $manifestPassphrase = null` to the constructor, pass `$passphrase` at `TeleframeServiceProvider.php:437`, and wrap `putManifest`/`readManifests` in `VaultCrypto::encryptChunk` / `deriveManifestKey($setId, $passphrase)` exactly as `TelegramVault::openManifest` (`src/Teleframe/Backup/TelegramVault.php:514`, `:726`) does — while keeping the parameter optional so plain-PHP constructibility and all 8 existing tests stay green. Then delete the two "SEALED" claims at `S3DurableVault.php:57` and `:186` until it lands, and stop `BackupCommand::assertManifestSecretConfigured` from exempting `s3`.

**Seed 2 — putManifest atomicity. LIMIT per the author; in fact a DEFECT, and it is the ranked goal above.** The author's specific claim — "`BackupRunner`'s per-set Redis lock makes this unreachable through the normal path" — is falsified at `BackupRunner.php:298-331` + `:161`. The lock is bypassed on two documented paths, proceeds anyway, and the consequence is a silently lost generation.

**Seed 3 — no prefix-scoped listing. LIMIT, correctly characterised, but the cost is worse than the author suggests.** Quantified at 50,000 cache objects in the same bucket (`/tmp/s3audit/probe.php`): `listManifests()` = **55.6 ms per call**, every call. The bucket is shared by design — `TeleframeServiceProvider.php:428-433` deliberately routes the backup tier through **the same** `S3GatewayContract` binding the hot cache uses, so "a bucket shared with the hot cache" is the *shipped* configuration, not an edge case. At 300 generations × a few hundred MB of media cache that is 5–10 s of pure `ListObjects` paging per `teleframe:backup history`, per invocation. It degrades `history`, `verify` and `prune` alike, and it widens the ranked goal's race window (§a.3). Fix is deferred, not urgent: add `list(?string $prefix = null)` to the contract, default `null`, and have `readManifests`/`nextManifestSequence`/`findMessagesByName` pass `self::prefixFor($setId)`. Cheap, but strictly below the two defects above.

**Seed 4 — per-instance tripwire. LIMIT, but understated and under-defended.** Proven cross-process (`/tmp/s3audit/probe3.php`): three generations written, newest object reverted to an older payload, a fresh `S3DurableVault` reads **generation 2, no exception**. Correct diagnosis of the mechanism. Two things the author did not record, both found by the probe:
- The tripwire **does not fire in-process either** for a same-generation-count rollback. `getLatestManifest:207` compares `bestGeneration < $this->highestGeneration`; when the reverted newest manifest still leaves an older generation as the maximum, the values are *equal*, not less, so no throw. The probe prints `in-process rollback: ACCEPTED (tripwire did not fire)`. The tripwire is narrower than its own docblock at `:188-190` claims.
- Making it durable means writing the accepted high-water mark somewhere the bucket rollback cannot also revert — a separate, non-versioned object (or bucket versioning on, which turns the rollback into a visible version id rather than an invisible overwrite).

Verdict: for a **backup**, a crash that silently restores an older generation is a genuine data-loss shape and this needs to be durable — but the priority is lower than the ranked goal, and lower than seed 1, because it takes a bucket-level rollback or an attacker rather than an ordinary concurrent cron.

---

## (c) RULED OUT

- **Plaintext-addressed chunk objects** (a real chosen-plaintext confirmation oracle if present): correctly avoided. `S3DurableVault.php:120-125` stores under the ciphertext hash returned by the caller, and `tests/Laravel/Store/S3DurableTierTest.php:260-287` asserts `assertArrayNotHasKey($plainHash, $gateway->listAsMap())`. Verified as the class docblock claims.
- **Namespace-prefixed keys breaking `Pruner::isChunkName`'s 64-hex-char match** — the author anticipated this at `S3DurableVault.php:260-268` and `findMessagesByName:279-281` returns the **bare** ciphertext hash as the entry name. Correct; the probe confirmed the GC sees chunk-shaped names.
- **`getChunk` miss returning `''` instead of throwing** (`S3DurableVault.php:136-145`): throws, as documented. An empty-string return would have been a silent corruption; it is not there.
- **Unknown/missing `generation` defaulting to 0 and a gen-0 manifest winning** — `generationOf:412-415` returns 0 for a missing field, and `usort:359-361` is a stable-ish total order with the sequence tiebreak, so a legacy v1 set (gen 0, no `generation` key) is handled by `BackupRunner::nextGeneration:463`. Not a defect.
- **Untrusted-input handling in `invertWireChunks:421-435`** — only `string→string` pairs are trusted, and `historyRow:386-396` and `wireNamesFor:157-169` both filter with `is_array`/`is_string` before use. A malformed manifest cannot produce a type error; a mislabelled chunk still fails its own AEAD tag on decrypt.
- **`listManifests` `restorable` logic** — matches `TelegramVault::historyRow` including the "a manifest naming no chunks is not restorable" guard (`:398`, `:406`). Not a divergence.
- **The `unknown` / unreadable-newest-post split** (`:342-350`): an older unreadable post is collected into `$unreadableIds`, the newest fails loud. Matches the documented contract; not papering over.
- **`getChunk`/`wireNamesFor` reading a stale cached `wireChunkMap` after `putManifest`** — `:175` nulls it on every write, and `putManifest` invalidates before any subsequent read. Correct.
- **A same-`setId` cross-set collision** — every key helper threads `$setId` through `prefixFor` (`:472-518`), and `isChunkKey`/`isManifestKey` are set-scoped, so one set's listing cannot read another's manifests. No defect.
- **Credential/exposure hygiene** — no AWS keys, endpoints, or session strings in the new files; nothing to do with `.env`. (Full credential scan is `composer verify`'s first step and belongs to CI, not this lane.)

---

## (d) NO OTHER GOAL

Three further goals are real and should be indexed after this one, all on this same surface: **seal the S3 manifests** (seed 1 — passphrase already in scope at `TeleframeServiceProvider.php:437`; deletes the false "SEALED generation" claims at `S3DurableVault.php:57` and `:186` and the false `BackupCommand.php:510` exemption), **prefix-scoped `S3GatewayContract::list()`** (seed 3 — 55.6 ms per call at 50k objects in the shipped shared-bucket config), and **durable generation high-water mark** (seed 4 — plus the finding that the tripwire does not fire in-process on an equal-generation rollback). None is stronger than the ranked goal, and none belongs to another surface.

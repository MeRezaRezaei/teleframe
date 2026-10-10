# Subagent report `ses_f269f6601ffetbQ31mzvZjIBUy`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f13c47ffe4L3KXPk1I0R5Lk`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-25T16:23:01Z
- messages: 19
- tokens in/out/reasoning: 40096/3579/4589

---

## 1. THE NEXT GOAL

**Cycle 14 W2 — local reclamation: free the Laravel file once the Telegram-hash row is durable.** The verbatim slice, quoted (`docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:52-60`):

> "one kind of backup is the kind that we do pure since we want to use the hash that telegram gives us as media hash somewhere else like a private channel that we store our backups of pictures and for posting them in our public channel we just pass the hash telegram gives **this kind is very important it helps keeping storage of laravel free** and also using the content as needed this helps archiving data very easy too **since we delete something in main laravel storage but its hash in telegram is still in database and the file is in the channel we can store big data and keep our hot data and cold data intact.**"

This is the half the ledger deliberately parked, not delivered — `docs/verbatim-goals.md:749`:

> "**W2 (explicit follow-up, recorded NOT as new goals):** local reclamation — `ReferencePolicy` (`retain-local | drop-local-after-index`) that frees the Laravel file once the `tf_store_media` row is durable."

W1 (re-publish by hash) shipped and is check-marked; the user's "keeping storage of laravel free" / "we delete something in main laravel storage" clause never got built.

## 2. Success criteria (verbatim's own terms)

1. The Laravel local file is actually freed once the hash row is durable — "we can store big data and keep our hot data and cold data intact", "it helps keeping storage of laravel free".
2. The hash row alone remains sufficient afterwards — "its hash in telegram is still in database and the file is in the channel" — so `publishByReference` must still work with **zero** local bytes present.
3. Repo gates: `composer verify` green, `php bin/standalone-smoke.php` exit 0, `src/Teleframe/**` stays `preg_*`-free.

## 3. Verified code gap (checked, not claimed)

- `src/Teleframe/Store/StoreService.php:348` — the W1 docblock literally says *"which is what makes local reclamation **possible later**"*; `publishByReference()` at `:358` stops at delegating to the channel. No reclamation anywhere after it.
- Every `@unlink` in the store is a **temp spool** cleanup, never a user file: `src/Teleframe/Store/StoreService.php:173`, `:533`, `:552`, `:570`; `src/Teleframe/Store/Backup/DumpWorkspace.php:124`.
- `rg -n "ReferencePolicy|drop-local|retain-local|reclaimLocal" src/ tests/` → **0 hits**. No policy object, no reclamation method, no test.
- `src/Laravel/Facades/TStore.php:22-34` — the facade docblock lists `put/get/exists/size/delete/buckets/objects/syncRegistry/indexDataChannel/publishByReference/verify/prune`; nothing that frees a local disk file.
- `src/Laravel/Media/StorageMedia.php:29` — the only Laravel-storage helper is `readFromDisk()`, a read-only Generator; no delete/put side exists to reclaim through.
- The index seam that must gate the drop already exists and is durable: `StoreIndexContract::findMedia()` `src/Teleframe/Store/Index/StoreIndexContract.php:56`, written by `EloquentStoreIndex::upsertMedia()` `src/Teleframe/Store/Index/EloquentStoreIndex.php:113-119`.

## 4. Mission plan

1. **Gap writeup + OO design** (`docs/superpowers/specs/`, `plans/`, dated 2026-09-25) ruling the storage seam: the core must stay plain-PHP-constructible (standalone-smoke gate), so `src/Teleframe/Store/ReferencePolicy.php` (`retain-local | drop-local-after-index`, default `retain-local` = zero behavior change) plus an **injected** deleter callable/interface — never `Illuminate\Support\Facades\Storage` inside `src/Teleframe/`.
2. **`StoreService::reclaimLocal(string $disk, string $path, array $expect)`** — resolve the `tf_store_media` row first; refuse LOUDLY (RuntimeException) when no row, empty `file_reference`, or non-positive `doc_id`; never delete before the row is durable; return a `reclaimed|retained|refused` report. Wire the Laravel side through a `src/Laravel/Store/` deleter adapter over the host filesystem, and add the method to the `TStore` docblock (`src/Laravel/Facades/TStore.php:32`).
3. **Idempotence + no-leak proof** — deleting an already-deleted path is a `retained`-style no-op, not a fatal; a `dry-run` flag so the destructive half is testable without a real disk.
4. **Tests** — `tests/Store/ReferencePolicyTest.php` + `tests/Store/StoreServiceReclaimTest.php`: refusal with no row, refusal on empty `file_reference`, `drop-local-after-index` deletes exactly once and only after the row exists, `retain-local` (the default) never touches the filesystem, and a **re-publish-after-reclaim** test proving `uploadPartCalls === 0` still passes with the local file gone. Zero `preg_*`.
5. **Gates + lockstep** — `bin/standalone-smoke.php` check for the new class, the `PlainPhpLoadTest` lockstep entry, then `composer verify` + smoke; commit, push, CI fire-and-forget per the standing directive.

## 5. Candidates checked and rejected

- **Cycle 12 W2/W3** (farms, app hot-reload, `TemporalAppScheduler`, `AppAiBridge`) — gap is real (`src/Laravel/AppServiceProvider.php:156` throws `RuntimeException('teleframe.app.schedules=temporal needs the wave-2 TemporalAppScheduler …')`; `src/Teleframe/App/` holds 11 files, none of them farm/hot-reload/AI-bridge), but these are **design-doc waves, not verbatim lines** — the user's app-framework words are satisfied by the check-marked Cycle 12, and the ledger ruled them "NOT new goals" twice (`docs/verbatim-goals.md:693`, `:701`, `:707`).
- **Cycle 15 GitLab CI** — open, but `docs/verbatim-goals.md:770-776` measured it as blocked on **credentials only** (`glab` token invalid, MCP disconnected); not autonomously implementable.
- **Cycles 8/8a browser E2E** — user-owned by their own words: *"you cant validate it without me it needs interaction"*.
- **SEC-3** — user-gated destructive history rewrite + session termination; not mine to perform.
- **FTP/rsync storage gateways** — the verbatim says *"with ftp or rsync or s3 api the s3 is good"*; only the S3 gateway exists (`src/Laravel/Store/AwsSdkS3Gateway.php:18`), and the user's own "the s3 is good" marks it as the chosen one, so this is a preference, not a gap.

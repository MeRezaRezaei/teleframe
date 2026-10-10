# Subagent report `ses_f2703db1dffeBFnY8cL3a23YIm`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2757bcc6ffeiTyfo87mvdNttw`
- title: Independent next-goal extraction round 3 (@general subagent)
- started: 2026-09-25T14:33:18Z
- messages: 26
- tokens in/out/reasoning: 165098/7301/11974

---

## VERDICT: GOAL

**Candidate — Telegram media-hash reuse (the "pure backup" slice):** treat Telegram's media hash as the durable storage reference, free local Laravel storage once indexed, and re-publish to a public channel by passing the hash instead of re-uploading.

### Evidence

- **Raw user text (archive, unindexed):** `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:52-60` — *"one kind of backup is the kind that we do pure since we want to use the hash that telegram gives us as media hash somewhere else like a private channel… for posting them in our public channel we just pass the hash telegram gives… since we delete something in main laravel storage but its hash in telegram is still in database and the file is in the channel we can store big data and keep our hot data and cold data intact."*
- **Absent from the goals index:** `docs/verbatim-goals.md` Cycle 11 quotes only two slices from this same file (DB dump `:43-47`, channel/group targets `:38-47`). This slice appears nowhere in the index.
- **A prior ruling overstated coverage** — `docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md:55-58` rules it "already covered, NOT part of this remainder" via `KIND_DATA` + `tf_store_media`. That covers the **indexing half only**.
- **Reality — indexing half exists:** `tf_store_media.file_reference` (`src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:59`), `StoreService::indexDataChannel()` (`src/Teleframe/Store/StoreService.php:310`), and the slim reuse row `(doc_id, access_hash, file_reference, size, mime)` from `TelegramStoreChannel::listAllRows()` (`src/Teleframe/Store/TelegramStoreChannel.php:330-338`).
- **Reality — consumption half does not exist:** every write path re-uploads bytes — `putChunk()` → `uploadPart()` + `sendMedia()` (`TelegramStoreChannel.php:222-236`, `171-178`), `StoreService::uploadInline()` (`StoreService.php:549`). grep for `repost|reuseHash|byHash|publishByRef` outside `src/Schema/Generated` = 0 hits. No surface re-publishes from a stored hash without uploading, and none frees the local file while keeping the hash as the only reference.

### Acceptance
1. `publishByReference(accountId, bucket, msgId, targetPeer)` sends `InputMedia*` carrying the stored `file_reference` with **zero** byte upload (fake scope asserts upload-call count = 0); documents **and** photos.
2. Reclamation: `ReferencePolicy` (`retain-local | drop-local-after-index`) lets `archiveMessageMedia` free the Laravel file once the hash row is indexed.
3. Retrieval + re-publish succeed with no local bytes present — the hash is the single durable reference.
4. Zero-regex rule held; gates green: `composer verify` + `php bin/standalone-smoke.php`; long suites via GitLab CI (deferred, no credits).

### Plan
1. Gap spec + OO design `docs/superpowers/{specs,plans}/2026-09-25-media-hash-reuse-*`; correct the wrong ruling at gap-analysis `:55-58`; rule namespace.
2. Reference publish: new `TelegramStoreChannel::sendByReference()` sibling to `putChunk()` + `StoreService::publishByReference()`.
3. Hot/cold split: `ReferencePolicy` wired into the index path; retrieval falls back to the hash row.
4. Plain-PHP fake-scope tests (0 uploads, reclamation, round-trip) in `tests/Store/`; gates; commit + push; CI fire-and-forget.
5. Add the cycle entry to `docs/verbatim-goals.md` with the verbatim quote; fix the coverage-ledger claim.

### Gated (excluded)
- **Cycle 2/3/8/8a browser-visible `/tg` E2E** — user-owned; raw text at `docs/verbatim/2026-09-24-security-directive-no-session-in-client.md:6`: *"ok wait you cant validate it without me it needs interaction"*.
- **SEC-3** — two user decisions (Telegram session termination; destructive shared-history rewrite). Independent recheck: the SEC-1 redaction is **uncommitted** (file still ` M` in the working tree) and the committed HEAD blob still carries 2 × 1080-char runs (sha256 prefix `e11de7e8d857`), reachable from `main`, `cycle-9-data-core`, `cycle-10-notify`, `inspection/2026-09-22-senior-test` and all `origin/*` refs. Value never printed.
- **GitLab CI runs** — deferred by the user's own credits ruling.

### Checked (verified, not re-extractable)
- **SEC-1 verified:** 3 redaction markers in the file; `php bin/scan-credentials.php` → `clean (4483 git-tracked files scanned)`, exit 0.
- **SEC-2 verified:** `composer.json` → `guard = @php bin/scan-credentials.php`, `verify = ['@guard','@test','@stan','@smoke']` (guard first); `.gitlab-ci.yml:13-14` `stages: guard` and `:38-44` `credential-guard` job.
- Cycles I, 4, 5, 6, 7, 9, 10, 11, 12, 13 all `[x]` with commit evidence; roadmap has **0** unchecked gates; all 8 raw 2026-09-25 directives in `docs/verbatim.md` map to Directives A–E + the security wave.
- Loop hygiene note (not a goal): the SEC-1/SEC-2 changes are still uncommitted — `?? bin/scan-credentials.php`, modified `.gitlab-ci.yml` / `composer.json` / `AGENTS.md`.

READ-ONLY extraction lane. Repo: /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw MTProto Telegram package `merezarezaei/teleframe`).

STRICTLY READ-ONLY. Do NOT create, modify, commit or delete any file. Do not run the full test suite (`composer verify` and bare `vendor/bin/phpunit` are FORBIDDEN — they stall 15+ min). Every command must carry `timeout -k 5 <seconds>`. You may write scratch files ONLY under /ott/devtmp/codeh/codeg-acp/2750182-3d0214d0/opencode/ (outside the repo).

YOUR SLICE — read ALL of these END TO END, do not sample:
  .brain/verbatim/2026-09-21-notes.md            (2601 lines, 169 KB)
  .brain/verbatim/2026-09-21-harness-app-fact.md
  .brain/verbatim/2026-09-22-notes.md            (3982 lines, 251 KB)
  .brain/verbatim/2026-09-22-company-account-hot-reload-listen-react.md
  .brain/verbatim/2026-09-22-senior-inspection-requirement.md
  .brain/verbatim/2026-09-23-notes.md            (1761 lines, 117 KB)
  .brain/verbatim/2026-09-23-fix-wave-completion-merge-and-rescan.md
  .brain/verbatim/2026-09-24-notes.md            (5598 lines, 499 KB)
  .brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md
  .brain/verbatim/2026-09-24-ci-gates-via-gh.md
  .brain/verbatim/2026-09-24-follow-all-verbatims.md
  .brain/verbatim/2026-09-24-separation-of-concerns-package-vs-laravel.md
  .brain/verbatim/2026-09-24-security-directive-no-session-in-client.md
  .brain/verbatim/2026-09-25-notes.md            (8578 lines, 627 KB)
  .brain/verbatim/2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md
  .brain/verbatim/2026-09-26-notes.md            (4037 lines, 423 KB)

FORMAT NOTE (important, saves you a lot of context): these generated day-files repeat a lot. Entries are `> ` prefixed lines following a `` `HH:MM:SS UTC` `` timestamp. Many `> ` lines are `[automatic recovery]` boilerplate — IGNORE those. You can extract just the operator lines efficiently with:
  `cd .brain/verbatim && grep "^> " 2026-09-21-notes.md | grep -v "\[automatic recovery\]" | sort -u`
and read that, then go back to the full file for any thread that looks load-bearing. There are also pasted implementation-plan blobs (single lines 20 KB-145 KB long starting with `/executing-plans`, `/brain`, or "i need you to do the plan ..."). Those are plans the operator dictated, not new requirements — but CHECK their checkbox state, because a plan with unchecked `- [ ]` items is evidence of unfinished work.

THE LENS — THE MASTER GOAL'S STOP CONDITION, CLAUSE (b). From .brain/master-goal.md the goal ends only when "(b) the verbatim compared against reality, double-checked, working, verified". So your question is NOT "what did the operator say" in general. It is:

**What did the operator DESCRIBE — a capability, a requirement, an architecture, an app-facing consumption surface, a Telegram-side model — that the TREE STILL does not deliver?**

NOTE: 2026-09-24-notification-logger-backup-and-bot-framework.md holds the six Version One capabilities (V1.1-V1.6). V1.1=notification/logger system, V1.2=telegram-as-backup-storage (S3/ftp/rsync, 4GB chunks, media-hash reuse), V1.3=mtproto-all for user AND bot, V1.4=telegram-passport login for Laravel users, V1.5=bot+user apps responding to updates and scheduling calls, V1.6=(see file). For EACH of the six, measure what exists in `src/` right now and say plainly whether it is delivered end to end or not. This is the single highest-value thing in your slice — spend your effort there.

For every candidate you MUST measure it against the actual project. Extracting a goal without reading the project is fabrication. Use `ls`, `find`, `grep -rn` over `src/`, `tests/`, `docs/`, `bin/`. A grep that comes out EMPTY is your strongest evidence — report it verbatim with the exact command and its (empty) output.

RANK by blast radius x likelihood x cheapness, WORST FIRST. A milestone 90% built and blocked by ONE thing beats a small trivially-cheap thing.

EXCLUDE anything already closed. Check `.brain/verbatim-goals.md` (9683 lines) — every `- [x]` is DONE, never propose it. Closed, must NOT be re-reported: goal 46.81 (uncommitted wave), 46.82 (publish-mirror baseline window wedging every CI gate), 46.83 (archive losses / extractor DB failure / archive purity). The shard partition and the friction gate's uncovered scripts were fixed 2026-10-18. Do NOT report CI being red.

RETURN a ranked list. For each candidate:
  1. the verbatim quote (operator's words) + `file:line`
  2. the project evidence measured against (`file:line`, commit sha, or an EMPTY grep with the command shown)
  3. why it is NOT already done (name the closed goal you checked, or the absence of one)
  4. blast radius x likelihood x cheapness, one-line reason each
  5. ONE concrete first step
Then: explicitly state what you read and what you RULED OUT. If you genuinely find nothing unfulfilled, say exactly "no other goal" and justify it. That is a real answer. No themes, no "keep improving" — every candidate must be a CONCRETE goal with a mechanically checkable success criterion.

I'll start by orienting in the repo and setting up my scratch space, then work through the slice.

Now the large day files — extracting the operator lines efficiently.

## Lane report — slice 2026-09-21 → 2026-09-26, lens = master-goal clause (b)

Repo pinned at `5810d653542cc0e47f27c6e50a6bc7937cc7474f`, tree clean. Every candidate below is measured against `src/`/`tests/`/`bin/` now.

---

# PART 1 — The six Version One capabilities, measured

Source of all six: `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`.

| # | Capability | What exists in `src/` **right now** | Verdict |
|---|---|---|---|
| **V1.1** | notification/logger core (`:10-36`) | `src/Teleframe/Notify/` — **35 classes**. `NotifyServiceProvider` in `composer.json` `extra.laravel.providers`; `Notify` alias present; `src/Laravel/config/notify.php:93` ships `'transport' => env('TELEFRAME_NOTIFY_TRANSPORT','bot')`. `tests/Notify/` = **39 files** incl. `NotifyBareInstallTest`, `UserScopeTransportReachabilityTest`, `WatchdogDurableAlertTest` | **DELIVERED in code.** Only residue is "no live Telegram run" — a named operator-gated blocker, already recorded |
| **V1.2** | telegram as permanent backup storage, s3 (`:38-47`) | `src/Teleframe/Store/Backup/` — **21 classes**; `src/Teleframe/Store/` — 23 more incl. `ChunkPlanner`; `StoreBackupServiceProvider` registered; `StoreBackup` alias; `S3DurableVault` + `AwsSdkS3Gateway`; `tests/Store/`48 files, `tests/Store/Backup/` 12 | **DELIVERED except three named unstarted items → Part 2 below.** `ftp`/`rsync` are a deliberate carve-out (`docs/usage/integration.md:288`, ruled at `verbatim-goals.md:1068` — the operator's own *"the s3 is good"*) |
| **V1.3** | Laravel DB auto-dump + media-hash reuse (`:49-60`) | `MysqlDumper`/`PostgresDumper`/`DatabaseBackupService`/`DatabaseRestorer`; `StoreBackupServiceProvider` + `StoreBackup` facade; `src/Teleframe/Store/Schedules/Worker/` = **14 classes** incl. `StoreBackupDumpActivity`; **hash-reuse half ships**: `StoreService::publishByReference`, `TStore::publishByReference` (`src/Laravel/Facades/TStore.php:88`), `TstoreCommand.php:228` | **DELIVERED in code.** `src/Laravel/config/store-backup.php:306` keeps `'driver' => env(...,'')` so a stock install cannot dump a production DB — deliberate, documented |
| **V1.4** | mtproto-all, user **and** bot (`:62-63`) | `src/Laravel/Services/TeleframeClient.php:120,189,210,227,280,302` — `user()`, `fromSession()`, `bot()`, `botMtproto()`, `userFromVault()`, `botFromVault()`; `src/Core/Methods/Methods.php` | **DELIVERED as a surface.** 34 methods not serialisable / 36 not dialable by name, with a machine-enforced name-pinned drift guard (`791d6bcd`); the 11 generic envelopes are recorded-not-faked |
| **V1.5** | telegram passport login (`:65-66`) | `PassportServiceProvider` registered + `Passport` alias; `src/Teleframe/Passport/` — **57 classes**, incl. the document surface the ledger once called absent: `PassportDocumentCoverage`, `PassportDocumentResolver`, `PassportFileEnvelope`, `PassportErrorReporter`; `tests/Passport/` = **38 files** | **DELIVERED in code.** Live run still needs the owner's bot — unchecked at `verbatim-goals.md:3743`, a named operator-gated blocker |
| **V1.6** | bot/user app framework (`:68-77`) | `src/Teleframe/App/` — **11 classes**; `AppServiceProvider` registered + `TelegramApp` alias; `AppRunCallWorkflow`/`RunAppCallActivity`/`CheckNoShowWorkflow`; `tests/App/` = **24 files** incl. `AppReachabilityInDaemonProcessTest`, `ExampleAppAcceptanceTest`, `AppScheduleDriverTest` | **DELIVERED in code.** No live Temporal server, so recurrence is proven to *reach the service*, not to fire on a server |

**Six for six are shipped, provider-wired, and tested.** No V1 capability is absent from the tree. What is absent are three sub-items of V1.2 that the ledger itself wrote down as *"Not started, named so it is not lost"*.

---

# PART 2 — Ranked candidates (worst first)

---

### 1. `S3GatewayContract::list()` has no prefix — every backup manifest operation walks the entire bucket

**1. Verbatim (operator's words)**

> *"next thing is the app that converts telegram into a permanent backup storage / with ftp or rsync or s3 api **the s3 is good** and it should treat telegram as a / backup storage it make files into 4 gig chunks and put a pass and sends them / into a channel"*

`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-41`

Also, the framing of the whole capability: *"it should treat telegram as a backup storage"* — a backup tier that degrades to seconds per operation is not a backup tier.

**2. Project evidence, measured**

```
$ grep -rn "listByPrefix" src/ tests/ bin/
--- exit=1 (EMPTY) ---
```

```
$ sed -n '28,32p' src/Laravel/Store/S3GatewayContract.php
    /**
     * @return list<array{key: string, size: int}>
     */
    public function list(): array;
}
```

```
$ sed -n '94,100p' src/Laravel/Store/AwsSdkS3Gateway.php
    public function list(): array
    {
        $found = [];
        $paginator = $this->client()->getPaginator('ListObjectsV2', [
            'Bucket' => $this->config['bucket'],
        ]);
```
No `'Prefix' =>` key. Same for the double: `tests/Laravel/Store/FakeS3Gateway.php:42` `public function list(): array`.

**3. Why it is NOT already done**

It is written down as an unstarted goal and was never closed. `grep -n "Goal G" .brain/verbatim-goals.md` returns exactly two lines — `3626` (a cross-reference) and `3644` (`### Goal G — no prefix-scoped listing…`). **No `- [x] **Goal G` closure exists anywhere in9683 lines.** The Cycle 39 close heading is `verbatim-goals.md:3715`: *"## Cycle 39 closed — Goals E, F, I, J landed"* — G and H are named and not in that list. It is re-listed verbatim at `verbatim-goals.md:3738` under `### Not started, named so it is not lost`. Closed sibling goals D, E and F do not touch it.

**4. Blast × likelihood × cheapness**

- **Blast radius — high.** `S3DurableVault::listManifests()` (`:452`), `nextManifestSequence()` (`:650`) and `findMessagesByName()` (`:403`) all walk the whole bucket. `TeleframeServiceProvider.php:428-433` deliberately routes the **backup tier through the same binding the hot cache uses**, so "a bucket shared with the hot cache" is the *shipped* configuration. Measured by the ledger at **55.6 ms per `list()` call with 50,000 objects**, degrading `teleframe:backup history`, `verify` and `prune` alike. It also widens Goal E's residual race window on every manifest post.
- **Likelihood — certain, not probable.** There is no code path that can avoid it; the paginator is constructed with no prefix.
- **Cheapness — very high.** One **optional** parameter `list(?string $prefix = null)` on the contract; `'Prefix' => $prefix` in the gateway (omitted when `null`, so every existing caller is byte-identical); `readManifests`/`nextManifestSequence`/`findMessagesByName` pass `self::prefixFor($this->setId)` (already computed at `:667`); `FakeS3Gateway::list()` mirrors it. No migration, no config key, no caller signature breaks.

**5. ONE concrete first step**

Add `list(?string $prefix = null): array` to `S3GatewayContract` (`src/Laravel/Store/S3GatewayContract.php:31`) and pass `'Prefix' => $prefix` conditionally in `AwsSdkS3Gateway::list()` (`:97-99`), **then write the test that is red today**: in `tests/Laravel/Store/S3DurableTierTest.php`, assert the double receives a non-null prefix when `listManifests()` runs and that `findMessagesByName()` returns the same result with and without unrelated-prefix objects present in the bucket.

---

### 2. The S3 generation high-water mark is not durable, and the tripwire does not fire in-process

**1. Verbatim (operator's words)**

> *"it make files into 4 gig chunks and **put a pass** and sends them into a channel"*
> *"but this time it can't be a bot chat but channels and groups have the ability that you can add someone into them for backup … it's only a matter of managing indexes and so on"*

`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:41` and `:44-47` — a backup whose *ordering key* can be rewritten by anyone holding the bucket key is not the sealed backup the operator asked for.

**2. Project evidence, measured**

```
$ sed -n '132,133p' src/Laravel/Store/S3DurableVault.php
    /** Highest manifest generation this instance has accepted (rollback tripwire, TelegramVault's rule). */
    private int $highestGeneration = 0;
```

```
$ grep -rni "highwater\|high.water\|rollback.marker\|accepted.generation.object" src/ tests/
0
```

The guard at `:289` is `$bestGeneration < $this->highestGeneration`, against a field that is **`private int` initialised to `0` and written only at `:295`** — so it survives exactly one `S3DurableVault` instance's lifetime. A fresh process starts at 0 and accepts anything.

**3. Why it is NOT already done**

`grep -n "Goal H" .brain/verbatim-goals.md` returns exactly **one** line — `3648`, the goal heading itself. No closure. It is excluded from the Cycle 39 landed list (`:3715`, "Goals E, F, I, J landed") and re-listed at `verbatim-goals.md:3739` under *"Not started, named so it is not lost"*. Goal F (`61bad71d`) sealed the manifest *body* — it did not make the ordering key durable, and F is `[x]`.

**4. Blast × likelihood × cheapness**

- **Blast radius — high, silent.** The accepted high-water mark must live somewhere a bucket rollback cannot also revert. A bucket rollback, or the in-process equal-generation case the goal names, makes a backup silently restore an **older** generation — no exception, no log line, `getLatestManifest()` returns normally.
- **Likelihood — lower than #1.** Requires bucket versioning/rollback or a same-generation-count revert; the ledger proved it *cross-process*, so a hostile or mistaken bucket operator reaches it.
- **Cheapness — medium.** Needs a decision about where the secret/marker enters (a separate non-versioned object, or a documented bucket-versioning requirement) — the ledger itself says so. The write side is one extra small object per accepted generation.

**5. ONE concrete first step**

Write the red test in `tests/Laravel/Store/S3DurableTierTest.php`: write generations 1→2→3, then revert the newest object to generation 2's payload, construct a **fresh** `S3DurableVault`, and assert `getLatestManifest()` throws. It fails today because `$highestGeneration` is `0` in the new instance.

---

### 3. Residual TOCTOU on the S3 manifest slot — no conditional-put primitive exists in the seam

**1. Verbatim**

> *"the metadata of them will be the message context … it's only a matter of **managing indexes** and so on"*

`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:42,47`

**2. Project evidence**

`.brain/verbatim-goals.md:3732`: *"A residual TOCTOU remains on the S3 manifest slot. The `[our get, our put]` window is closable only by a conditional-put primitive `S3GatewayContract` does not have. Needs a contract change plus `AwsSdkS3Gateway` + `FakeS3Gateway` updates."* The seam today has four methods and no atomic primitive — `src/Laravel/Store/S3GatewayContract.php:22,24,26,31`.

**3. Why NOT done** — it is an explicitly unstarted bullet under `### Not started, named so it is not lost` (`verbatim-goals.md:3730`). Goal E (`61bad71d`) narrowed it with a read-back-and-yield, which is a **detection**, not a **prevention** — its own heading concedes "the residual TOCTOU remains".

**4. Blast × likelihood × cheapness** — Blast high (two concurrent runs can both report success while one generation is lost); likelihood low-medium (narrow `[get, put]` window); cheapness medium — one optional `putIfAbsent(string $key, string $bytes): bool` on the contract, a `PutObject` with `If-None-Match: *` in the gateway, the double, and the `putManifest` retry loop.

**5. First step** — add `putIfAbsent(): bool` to the contract with a `FakeS3Gateway` that honours it, and change `putManifest`'s claim path from *write-then-verify-bytes* to *conditional-put, retry on false*.

---

# PART 3 — What I read, and what I RULED OUT

**Read end to end:** `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`, `-separation-of-concerns-package-vs-laravel.md`, `-security-directive-no-session-in-client.md`, `-ci-gates-via-gh.md`, `-follow-all-verbatims.md`, `.brain/verbatim/2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md`, `.brain/verbatim/2026-09-22-company-account-hot-reload-listen-react.md`, `-2026-09-22-senior-inspection-requirement.md`, `.brain/verbatim/2026-09-23-fix-wave-completion-merge-and-rescan.md`, `.brain/verbatim/2026-09-21-harness-app-fact.md`, `.brain/master-goal.md`, and all six day-files 09-21→09-26 by timestamp-block extraction (every block enumerated by size; every short/medium operator block read; large blocks identified as pasted skill-doc and dispatch-prompt blobs). Plus `.brain/verbatim-goals.md` (all 35 unchecked `- [ ]` entries read in context, all Cycle-39 "Not started" bullets).

**RULED OUT — verified delivered, not reported:**

- **"each of our Laravel users a separate session / one mtproto session generated by package for each of laravel users"** (`2026-09-24-separation-of-concerns:13-16`, `-security-directive:7-10`). My first grep (`ManagedSession|managed_session|sessionForUser|tf_sessions|telegram_sessions`) returned **0 hits** and I nearly reported it. Reading further killed it: `TeleframeAuthService` (phone/QR/bot/2FA, `src/Laravel/Services/`) + `TgSessionGuard` (`src/Teleframe/Identity/Guards/TgSessionGuard.php:35`) + `TlUserBinding` deliver exactly this. **Reporting the grep alone would have been fabrication.**
- **"that page should have an auth middleware" / read-only Laravel scoping** — `ScopeTelegramReadOnly.php`, `RequireTelegramUserSession.php`, `ReadOnlyScope`, `RelayReadOnlyGrants`, `ReadOnlyVaultDispatch`.
- **"how the patches work … keep it update from its official telegram"** (09-24:07:26:52) — `bin/build-tgweb.sh:18-19,45,52` (`git clone --depth=1 --branch $TGWEB_BRANCH` from `Ajaxy/telegram-tt`), 4-patch series + 16 KB README in `tgweb-patches/`.
- **handler singleton + hot reload** (09-22:13-16) — `HandlerRegistry.php:24,35`.
- **`ftp` / `rsync` gateways** — documented carve-out, ruled at `verbatim-goals.md:1068` on the operator's own *"the s3 is good"*.
- **`UpdateIngestor::writeUpdate` collapsing standalone updates onto `(account_id,0,0)`** (`verbatim-goals.md:3735`) — **fixed**: `src/Teleframe/Ingest/UpdateIngestor.php:1425-1431` derives `contentIdentity($payload)`. That bullet is stale.
- **`Restorer` did no content verification** (`:4839`) — **fixed**: `src/Teleframe/Backup/Restorer.php:113` `hash_equals($hash, hash('sha256', $plain))`.
- **S3 manifests unsealed / `assertManifestSecretConfigured` exempting `s3`** — closed by Goal F (`61bad71d`), `[x]` at `:3594`-area.
- **`.brain/` reaching the public GitHub tree** (09-26:84 privacy directive) — `bin/public-manifest.txt` is an **allowlist**; `.brain/**` is absent from the globs; gate `bin/check-public-surface.php` exists.
- **Goal46.72 (117 Ingest mutants)** — unchecked, but closed goal **46.73 `[x]`** names it *"the wrong turn the operator named"*. Re-reporting it would contradict the ledger's own ruling.
- **Passport document surface / `setPassportDataErrors` / `getFile`** — implemented (`PassportDocumentCoverage`, `PassportFileEnvelope`, `PassportErrorReporter`, 38 test files).
- **Handler hot reload, Redis-2 routing cache, usage docs, `Supervisor` task-manager/observability, Temporal per-goal automation** — all present.
- **Not reported because they are named operator-gated blockers, not goals an agent can execute:** browser E2E `/tg` (`:548`, *"you cant validate it without me it needs interaction"* — and V2 behind `TELEGRAM_WEB_ENABLED`, outside the master goal's boundary); Passport live run (`:3743`, needs the owner's bot); SEC-3 (`:971`, history rewrite + session termination are the owner's alone); history→MySQL (`:3780`) — the named code cause **is fixed** (`BackfillCommand::resolvePeerArgument` `:335` + `PEER_UNRESOLVED` `:113` refuse a hashless peer by name), `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` exists, and the only remainder is a credentialed run.
- **Not reported per instruction:** goals 46.81 / 46.82 / 46.83; the shard partition and friction-gate script coverage (fixed 2026-10-18); CI redness.

**Nothing was created, modified, committed or deleted in the repo.** Scratch only under `/ott/devtmp/codeh/codeg-acp/2750182-3d0214d0/opencode/`. No `composer verify`, no bare `vendor/bin/phpunit`. Every command carried `timeout -k 5`.

READ-ONLY analysis task. Repo: /home/me/Documents/projects/teleframe. Do NOT edit any file. Do NOT run git commands. PHP 8.3.

We are auditing the artisan console surface for the "reports success, did nothing" defect class: a command that exits 0 having performed no work, when it should have signalled failure.

Analyze EXACTLY these 6 files (read them fully):
- src/Laravel/Console/TstoreCommand.php
- src/Laravel/Console/BackupCommand.php
- src/Laravel/Console/IngestGateCommand.php
- src/Laravel/Console/CluesCommand.php
- src/Laravel/Console/SchemaAuditCommand.php
- src/Laravel/Console/ReindexSearchCommand.php

For EACH command/sub-action, report:
1. `signature` (the artisan name + its sub-actions).
2. The "work seam" — what it calls to actually DO work (service method, DB query, loop).
3. The honest no-op verdict: if the work seam returns an empty result / zero count, what exit code does the command return TODAY, and what SHOULD it return? Classify as one of:
   - HONEST_FAIL (already returns FAILURE/non-zero when nothing was done) — give the line number proving it
   - LEGITIMATE_NOOP (zero work is genuinely correct and success is right, e.g. "nothing to prune because nothing expired") — give the line + a one-line justification
   - DEFECT (returns SUCCESS while having done nothing, where failure is warranted) — give the line number and explain the silent-loss
4. Whether the command can be driven in a test WITHOUT network/Redis/Telegram credentials, or whether it needs live gates. Note the DI injection point that a test would bind/fake (e.g. a container bind key like `self::QUEUE_KEY`, a method that can be overridden, or a model it queries).

Be precise and cite `file.php:LINE` for every claim. Do not speculate — quote the actual code. Report a compact table plus, for each DEFECT you find, the exact minimal change needed (which line, what it becomes, and the message text to print). Return that report as your final result.

I'll read all 6 files fully.

Now let me examine the work seams these commands call.

Let me verify the specific seam behaviours that decide the classifications.

## Audit: "reports success, did nothing" — 6 console files

### Summary table

| # | Command / sub-action | Work seam | No-op verdict today | Should be |
|---|---|---|---|---|
| 1 | `teleframe:tstore buckets` | `StoreService::buckets()` → `StoreIndexContract::listBuckets` (`StoreService.php:282`) | `SUCCESS` (`TstoreCommand.php:124`) | **LEGITIMATE_NOOP** |
| 2 | `…tstore sync` | `StoreService::syncRegistry()` (`StoreService.php:388`) — dialog walk + bucket upsert | `SUCCESS` (`TstoreCommand.php:141`) | **LEGITIMATE_NOOP** (walk ran; zero is its real answer) |
| 3 | `…tstore put` | `StoreService::put()` (`TstoreCommand.php:155`) | writes, or throws → `FAILURE` (`TstoreCommand.php:112`) | **HONEST_FAIL** |
| 4 | `…tstore publish` | `StoreService::publishByReference()` (`TstoreCommand.php:228`) | throws "object not found"/not-indexed → `FAILURE` (`TstoreCommand.php:112`) | **HONEST_FAIL** |
| 5 | `…tstore get` | `StoreService::get()` (`StoreService.php:246`) | `manifestSourceFor` throws `object not found` (`StoreService.php:1651`) → `FAILURE` (`:112`) | **HONEST_FAIL** |
| 6 | `…tstore ls` | `StoreService::objects()` (`StoreService.php:297`) | `SUCCESS` (`TstoreCommand.php:305`) | **LEGITIMATE_NOOP** — read-only list |
| 7 | `…tstore index` | `StoreService::indexDataChannel()` (`StoreService.php:433`) — walks `listAllRows()` | `SUCCESS` (`TstoreCommand.php:333`) | **LEGITIMATE_NOOP** — the walk ran; a zero-document data channel is a real answer |
| 8 | `…tstore verify` | `StoreService::verify()` (`StoreService.php:1021`) | **`return self::FAILURE;`** | **HONEST_FAIL** — `TstoreCommand.php:357` |
| 9 | `…tstore prune` | `StoreService::prune()` → `HotCacheContract::evict()` (`StoreService.php:1060-1063`) | `SUCCESS` (`TstoreCommand.php:365`) | **DEFECT** (see D1) |
| 10 | `…tstore work` (sync driver) | `$queue->isAsync()` (`TstoreCommand.php:371`) | `SUCCESS` (`:374`) | **LEGITIMATE_NOOP** — the driver has no jobs by definition (`SyncUploadQueue.php:33`) |
| 11 | `…tstore work` (async, empty) | `UploadQueueContract::consume()` → `$handled` (`TstoreCommand.php:379`) | `SUCCESS` (`:382`) | **LEGITIMATE_NOOP** — queue genuinely empty |
| 12 | `…tstore schedules --install` | `SchedulePublisher::install()` (`TstoreCommand.php:452`) | `SUCCESS` (`:468`) | **DEFECT** (see D2) |
| 13 | `…tstore schedules` (describe) | `describe()` + `StoreMaintenanceScheduleSpec::describe()` | `SUCCESS` (`:432`) | **LEGITIMATE_NOOP** — pure describe |
| 14 | `…tstore schedule --install` | `TemporalBackupScheduler::install()` (`:711`) | missing seam → `RuntimeException` (`:704`) → `FAILURE` (`:112`) | **HONEST_FAIL** — `TstoreCommand.php:704-708` |
| 15 | `…tstore schedule` (describe) | publisher `describe()` + `NoShowWatchdog` | `SUCCESS` (`:676`, `:688`) | **LEGITIMATE_NOOP** |
| 16 | `…tstore backup` | `DatabaseBackupService::backup()` (`:491`) | `SUCCESS` (`:538`) | **LEGITIMATE_NOOP** — a dump always produces a run |
| 17 | `…tstore backup --prune=N` | `pruneRuns()` (`:534`, `:552`) | prints `Pruned 0 run(s)`, `SUCCESS` (`:535`/`:538`) | **LEGITIMATE_NOOP** — nothing past retention; the backup itself was done |
| 18 | `teleframe:backup run` | `BackupRunner::run()` (`BackupCommand.php:126`) | `SUCCESS` (`:144`) | **DEFECT** (see D3) |
| 19 | `teleframe:backup restore` | `Restorer::restore()` (`:214`) | `SUCCESS` (`:218`) | **LEGITIMATE_NOOP** |
| 20 | `teleframe:backup verify` | `Verifier::verify` / `verifyWithKey` (`:229`, `:242`) | `SUCCESS` (`:239`, `:252`) | **DEFECT** (see D5); no-manifest *does* fail via throw → `:113` |
| 21 | `teleframe:backup prune` (no `--force`) | `Pruner::pruneReportingLock()` (`:332`) | `FAILURE` (`:389`, `:400`) | **HONEST_FAIL** |
| 22 | `teleframe:backup prune` (lock held) | `$result['lock']['acquired']` (`:355`) | `SUCCESS` (`:365`) | **DEFECT** (see D4) |
| 23 | `teleframe:backup status` | `getLatestManifest()` + age vs `max_age_hours` (`:587`, `:647`) | `FAILURE` (`:602`, `:644`, `:656`) | **HONEST_FAIL** |
| 24 | `teleframe:ingest:gate` | `MirrorChunkSync::sync()` (`IngestGateCommand.php:97`) | clue buckets → `FAILURE` (`:228`, `:244`) | **HONEST_FAIL** for all four buckets |
| 25 | `teleframe:ingest:gate` (zero-fact chunk) | `$report['rows']` (`MirrorChunkSync.php:67`) | `SUCCESS` (`:261`) | **DEFECT** (see D6) |
| 26 | `teleframe:clues` | `TfIngestClue` aggregate (`CluesCommand.php:164-165`) | `SUCCESS` (`:192`) | **LEGITIMATE_NOOP** — the designed control half |
| 27 | `teleframe:clues` (faults present) | `count(DISTINCT detail)` (`:260`) | `FAILURE` (`:239`) | **HONEST_FAIL** |
| 28 | `teleframe:clues` (missing ledger) | `QueryException` (`:166`) | `FAILURE` (`:176`, `:180`) | **HONEST_FAIL** |
| 29 | `teleframe:schema-audit` | `regenerateTo()` + `SchemaDiffer::diff()` (`:43`, `:66-67`) | `return 1` (`:48`, `:68`) | **HONEST_FAIL** |
| 30 | `teleframe:reindex-search` (list) | `DB::table('tf_messages')` (`:129`) | `warn` + `SUCCESS` (`:83`) | **LEGITIMATE_NOOP** |
| 31 | `teleframe:reindex-search<id>` | `MessageSearchIndexer::reindexAccount()` (`:89`) | `SUCCESS` (`:115`) | **LEGITIMATE_NOOP** (weak — see note) |

---

### Testability (no network / Redis / Telegram credentials?)

| Command | Offline? | DI injection point a test binds/fakes |
|---|---|---|
| `tstore` | **Yes**, per-action | 6 public bind keys: `CHANNEL_FACTORY_KEY=…channel-factory` (`:42`), `INDEX_KEY=…index` (`:45`), `HOT_CACHE_KEY=…hot-cache` (`:48`), `QUEUE_KEY=…queue` (`:51`), `SCHEDULES_KEY=…schedules` (`:54`), `SERVICE_KEY=…service` (`:57`). Offline doubles all ship: `MemoryStoreIndex`, `MemoryHotCache`, `SyncUploadQueue`, `NullSchedulePublisher`. `backup`/`schedule` additionally bind `BackupSupport::SERVICE_KEY` / `SCHEDULER_KEY` / `WATCHDOG_KEY` (`:730`, `:660`, `:672`) |
| `backup` | **Yes** | `VAULT_FACTORY_KEY = 'teleclient.backup.vault-factory'` (`:40`) → `callable(string): VaultInterface`. Set `teleframe.backup.allow_volatile_vault=true` + `teleframe.backup.driver='memory'` or the run refuses (`:187-196`). Proven: `tests/Console/BackupCommandTest.php:44-52` |
| `ingest:gate` | **No wire, yes DB** | `FETCHER_KEY = 'teleclient.ingest-gate.fetcher'` (`:56`) → `callable(int): ChunkFetcher` fixture (`:264-277`); `PtsWatermark::class` (`:93`) bindable. Needs a migrated DB — `DB::connection()` (`:97`, `:109`) is hard-wired, not a seam. Proven: `tests/Console/IngestGateCommandClueAccountingTest.php` on sqlite `:memory:` |
| `clues` | **Yes**, DB only | No seams — queries `tf_ingest_clues` through `DB::connection()` (`:257`, `:275`, `:291`). Pure read, dials nothing |
| `schema-audit` | **Yes**, fully offline | None — `proc_open([PHP_BINARY, "{$root}/bin/{$generator}"], …)` (`:120`). Needs a writable `sys_get_temp_dir()` and cwd = package root (`:77`) |
| `reindex-search` | **Yes**, DB only | `MessageSearchIndexer $indexer` is **method-injected** (`:76`) — bind a fake in the container. But it is `final class` (`MessageSearchIndexer.php:166`), so a fake must be the real indexer over a sqlite DB with `tf_messages` |

Note on row 31: `reindexAccount` returns `['messages'=>0,'tokens'=>0,'lastId'=>0]` for a nonexistent account (`MessageSearchIndexer.php:508-560`), and `:115` returns `SUCCESS` regardless — so a typo'd account id is indistinguishable from a completed one. Classified LEGITIMATE_NOOP because the command's own docblock (`:104-107`) makes a re-run legitimately re-do work, but it is the weakest call in the table.

---

## DEFECTs — exact minimal changes

### D1 — `TstoreCommand::prune()` · `TstoreCommand.php:365`

`$evicted = $this->storeService()->prune()` (`:362`) returns `HotCacheContract::evict()` (`StoreService.php:1060`). That returns `0` **permanently** for `NullHotCache` (`NullHotCache.php:25-28`), which the provider builds for any `teleframe.tstore.cache` value that is neither `memory` nor `minio` (`TeleframeServiceProvider.php:706-718`). Both "nothing expired" and "there is no cache and never was" print the identical `Hot-cache sweep evicted 0 chunk(s).` and exit 0. A cron cannot tell a working sweep from a permanently dead one.

**Minimal change** — replace `TstoreCommand.php:362-365`:

```php
        $evicted = $this->storeService()->prune();
        $cache = $this->getLaravel()->make(self::HOT_CACHE_KEY);
        $entries = $cache instanceof HotCacheContract ? (int) ($cache->stats()['entries'] ?? 0) : null;

        if ($evicted === 0 && $entries === 0) {
            $this->error(
                'NO-OP: the hot-cache sweep evicted 0 chunk(s) from a cache holding 0 entries — nothing is cached, so nothing was '
                .'swept and nothing ever will be. Check teleframe.tstore.cache.'
            );

            return self::FAILURE;
        }

        $this->info("Hot-cache sweep evicted {$evicted} chunk(s).");

        return self::SUCCESS;
```

(add `use MeRezaRezaei\Teleframe\Store\Cache\HotCacheContract;` to the import block)

### D2 — `teleframe:tstore schedules --install` · `TstoreCommand.php:468`

`$status = $publisher->install(...)` (`:452`) is followed by `return self::SUCCESS;` (`:468`) with no inspection of what came back. The shipped default seam is `NullSchedulePublisher`, whose `install()` returns `'skipped (null schedule driver)'` for every id (`NullSchedulePublisher.php:17-24`) — printed in the table at `:460`. The operator asked to arm recurring work; nothing was armed; exit 0. The `$status[$id] ?? 'not reported by the publisher'` fallback at `:460` has the same hole: a publisher that returns `[]` still exits 0.

**Minimal change** — insert between `TstoreCommand.php:466` and `:468`:

```php
        $unarmed = [];
        foreach ($rows as $row) {
            $status = strtolower((string) $row['status']);
            if (str_contains($status, 'skipped') || str_contains($status, 'not reported')) {
                $unarmed[] = $row['schedule'];
            }
        }

        if ($unarmed !== []) {
            $this->error(sprintf(
                'NOT ARMED: %d of %d schedule(s) were not installed (%s). Nothing recurring will fire. Set a driver that is '
                .'actually read, then re-run --install.',
                count($unarmed),
                count($rows),
                implode(', ', $unarmed),
            ));

            return self::FAILURE;
        }
```

### D3 — `teleframe:backup run` · `BackupCommand.php:144`

`BackupRunner::run()` returns `['uploaded'=>…,'skipped'=>…,'files'=>count($files),'bytes'=>…]` (`BackupRunner.php:359`). `assertPathsConfigured` (`:155-171`) only refuses when the **configured path list** is empty — it never checks files **found**. A path that exists but is empty (or fully excluded) yields `$files = []`, `$chunkHashes = []`, and a manifest is still written with `files: []`/`chunk_hashes: []` (`BackupRunner.php:344-350`). The command prints `uploaded:0, files:0` and returns `SUCCESS`, directly contradicting its own stated rule at `:167` ("A backup that captures no files is not a backup, so this refuses rather than reporting success").

**Minimal change** — insert between `BackupCommand.php:142` and `:144`:

```php
        if ((int) $stats['files'] === 0) {
            $this->error(sprintf(
                'EMPTY: backup set=%s captured 0 file(s) — nothing left this process and no chunk was written, so the set now holds '
                .'a manifest with an empty file list. A backup that captures no files is not a backup. Check that '
                .'teleframe.backup.sets.%s.paths points at a directory that holds files (excludes may have removed them all).',
                $setId,
                $setId,
            ));

            return self::FAILURE;
        }
```

### D4 — `teleframe:backup prune` (lock held) · `BackupCommand.php:365`

`if ($prune['pruned'] === 0) { return self::SUCCESS; }` (`:364-366`) is reached before any refusal branch. When a concurrent backup holds the set lock, the prune reports `scanned:0 / pruned:0` — the repo's own comment at `:352-354` says so — and `:356-359` prints a `warn` that names the cause. The exit code stays `SUCCESS`. An operator's cron sees a green prune that scanned and deleted nothing.

**Minimal change** — replace `BackupCommand.php:364-366`:

```php
        if ($prune['pruned'] === 0) {
            if (! $result['lock']['acquired'] && ! $result['lock']['unavailable']) {
                $this->error(sprintf(
                    'SKIPPED: prune set=%s scanned 0 and deleted 0 because another backup holds the set lock. A skipped prune '
                    .'is not a completed prune — re-run when no backup is in flight.',
                    $setId,
                ));

                return self::FAILURE;
            }

            return self::SUCCESS;
        }
```

### D5 — `teleframe:backup verify` · `BackupCommand.php:252` (and `:239`)

`Verifier::verify()` returns `['checked'=>0,'ok'=>0,'missing'=>0,'corrupt'=>0]` when the newest manifest's `chunk_hashes` is empty (`Verifier.php:174-189`). Both exit conditions at `:252` are then false, so the command prints `verify set=… {checked:0, ok:0, missing:0, corrupt:0}` and returns `SUCCESS`. This is directly reachable from D3: a `run` over an empty path writes exactly that manifest. A set with nothing in it is being reported as verified. (`verifyWithKey` at `:229`/`:239` has the same gap.)

**Minimal change** — insert before `BackupCommand.php:239` and before `:252`:

```php
        if ((int) $result['checked'] === 0) {
            $this->error(sprintf(
                'EMPTY: verify set=%s checked 0 chunk(s) — the newest manifest names no chunks, so nothing was checked and '
                .'nothing could be corrupt. A set whose manifest is empty is not a verified set.',
                $setId,
            ));

            return self::FAILURE;
        }
```

### D6 — `teleframe:ingest:gate` · `IngestGateCommand.php:261`

`$report['rows']` is `count($factRows['rows'])` (`MirrorChunkSync.php:67`). When `updates.getDifference` returns an empty diff — the normal case for an account already caught up — all four clue buckets are empty, `$failed === []` (`:203-206`), and the command falls through to `:257` printing **"Integrity OK — full schema is correct for this chunk"**, returns `SUCCESS` (`:261`), and advances the watermark (`:254`). The gate's entire purpose (`:29-30`: *"if we can ingest the big update … this is how I can make sure my app is working"*) was not exercised: a wrong dial and an empty diff produce byte-identical output.

The honest discriminator needs one key the command cannot currently see — `$chunk` is local to `MirrorChunkSync::sync()` (`MirrorChunkSync.php:54`). **Two-file change:**

`MirrorChunkSync.php:65-77` — add to the returned array:
```php
            'chunkEntries' => count((array) ($chunk['new_messages'] ?? []))
                + count((array) ($chunk['other_updates'] ?? [])),
```

`IngestGateCommand.php` — insert between `:251` and `:253`:
```php
        if ((int) ($report['chunkEntries'] ?? 0) === 0) {
            $this->error(sprintf(
                'NOT PROVEN: account %d fetched an EMPTY update diff (0 entries), so the gate placed0 facts and proved nothing '
                .'about the schema. Nothing was written and the watermark is NOT advanced. Run with --only to inspect without '
                .'moving the cursor, then re-run once the account has updates.',
                $accountId,
            ));

            return self::FAILURE;
        }
```

Using `rows === 0` alone would be a one-line version but is wrong: it also fires when a diff *is* full of entities the dial cannot model — the exact case the operator needs to hear about. The `chunkEntries` key separates "nothing arrived" from "nothing could be placed".

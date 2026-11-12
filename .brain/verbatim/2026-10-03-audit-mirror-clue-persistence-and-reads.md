READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Use `/tmp` for any probe script. Every command must carry a timeout: `timeout -k 5 20 <cmd>` (duration right after the flags). Do not run any artisan/regeneration command.

CHILD LEVEL: L3. You do EXACTLY the narrow thing asked. You must NOT re-plan, widen scope, fix anything, or spawn further subagents.

GOAL (this is the operator's PRIME SUSPECT — be rigorous, this is the highest-value finding):
Determine exactly WHERE the mirror's ingest "clues" are persisted, and whether ANYTHING EVER READS THEM.

Background: `src/Schema/Mirror/MirrorFactDecomposer.php` emits clue strings — the exact strings are:
- line 153: `"{$tfName}: constructor '{$ctor}' is not in catalog ctors — cannot place the fact"`
- lines 192-194: `"{$tfName}: keying column '{$column->name}' missing from payload..."`
- lines 286, 370, 454, 467, 495: other "cannot place the fact" / "cannot link FK" / "positioned child expects a list" / "uncastable value" clues.

Find the FULL pipeline:
1. Which class/method consumes the `clues` array returned by `MirrorFactDecomposer::decompose()` / `decomposeChildren()`? Start from `src/Teleframe/Ingest/MirrorResultIngester.php`, `src/Laravel/MirrorIngesterFactory.php`, `src/Schema/Mirror/MirrorChunkDecomposer.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Laravel/Console/BackfillCommand.php` (1464 lines), `src/Laravel/Console/IngestGateCommand.php`.
2. Are clues written to a DATABASE table? (candidates: `tf_backfill_cursors`, some `tf_*` ledger column, a json column, a log). Give exact `file:line` of the insert/update and the column name.
3. Is there any READER of those clues anywhere in `src/`, `bin/`, `tests/`, or the app at `/home/me/Documents/projects/teleframe-app`? Search for reads of the clue column/table. Report whether a clue is ever surfaced, counted, alerted on, or made a gate fail — or whether it is written and never read (write-only telemetry).
4. Check `src/Laravel/Console/IngestGateCommand.php` in full: does the gate fail on any clue? Does it check coverage at all?
5. Check `bin/` scripts and `composer.json` scripts for any clue-coverage reporting command.
6. Also check the live DB read-only: the app at /home/me/Documents/projects/teleframe-app has MySQL on 127.0.0.1, db `teleframe`, user `teleframe`, password in that repo's `.env` (read it, NEVER print it). Run READ-ONLY queries only (`SELECT`, `SHOW`, `DESCRIBE`) — NO writes, NO inserts/updates/deletes. Check whether any table has a clue/ledger column and whether it holds data.

DELIVER (state each finding as soon as proven, incrementally — don't wait to batch):
- A table: clue string emitted at `file:line` → who receives it → where it is persisted (`file:line` + table.column) → WHO READS IT (or "NOTHING reads it", with the grep that proves absence).
- VERDICT, one line: are the mirror's coverage clues live and acted upon, or thrown away?
- Blast radius: what coverage gap would go unnoticed for how long.
Mark every claim MEASURED (with evidence) or INFERRED. A clean negative is a real result — do not pad.

I'll start by reading the decomposer to see the exact clue strings, then trace the pipeline.

Already a strong signal: clues surface only as `$this->components->warn(...)` in BackfillCommand. Let me confirm the full path.

Key finding forming. Now let me check persistence paths and the other consumers.

Now the critical question: persistence and consumers. Let me trace both callers.

No clue-coverage composer script. Now let me read the factory and the policy — the consumers of the returned arrays.

Now the decisive part: the live daemon path. Let me read the rest of the factory and `MirrorUpdateIngester`.

**MAJOR FINDING** — the live daemon path discards clues. Let me get exact line numbers and check `UpdateIngestor::clue()`.

`UpdateIngestor` DOES consume clues — via PSR-3. Let me verify the sink.

Let me check the backfill cursors schema for a clue column, then hit the live DB.

No clue column in `tf_backfill_cursors`. Now the live DB probe plus app-side reader search.

**MEASURED clean negative on the live DB.** Now the definitive reader-absence proof.

Final checks: the one `bin/` mention, and confirming BackfillCommand sinks are console-only.

**Critical last detail** — `UpdateIngestor` is constructed at `AppServiceProvider`… let me check whether the logger is even injected.

All confirmed. Here is the finding.

## The clue pipeline — four paths, **zero persistence**

**Path A — the gate (`teleframe:ingest:gate`)**

| Clue emitted | Receiver | Persisted? | Read by |
|---|---|---|---|
| `MirrorFactDecomposer.php:153,192,286,370,454,467,495` → `['clues']` (`:142`, `:307`) | `MirrorChunkDecomposer.php:54,66,78` → `:86`; `MirrorChunkSync.php:68` | **NO** — passed straight through; `PtsWatermark::put()` stores only `pts/date/qts/seq` into Redis hash `tg:pts:{id}` | `IngestGateCommand.php:102` (a table *row*: `['clues', count(...)]`), `:118-120` `$this->warn()` — **console only** |

**Path B — the RPC-result route** → `MirrorResultIngester.php:93` folds decomposer clues into the `fkClues` key (`:110`) → `MirrorIngesterFactory.php:253-260` forwards → `BackfillCommand.php:962,965,971 / 1058,1061,1068 / 1345,1348,1355` → `$this->components->warn(...)`. **Console only, not persisted.**

**Path C — the live daemon path: CLUES ARE DISCARDED.** `MirrorIngesterFactory::build()` — the callable the Redis bus consumes, i.e. *every update the daemon ever sees*:
- `MirrorIngesterFactory.php:112` — `$ingester->ingest(...)` return value **not assigned**; the whole `clues`/`fkClues`/`unmappedClues`/`valueClues` array is dropped.
- `MirrorIngesterFactory.php:347` — `ingestNestedSources()` is declared `: void`; `:355` decomposes, `:359` `$writer->write(...)` return **discarded**.

**Path D — `UpdateIngestor`: a consumer that can never fire.** `UpdateIngestor.php:449-451,467-473` does loop clues into `$this->clue($clue)`, and `:844-846` sends them to `$this->logger?->notice($message)`. But `TeleframeServiceProvider.php:118-120` constructs it with `events:` **only** — `logger` falls to its `null` default (`:202`). The nullsafe operator makes every clue a **guaranteed no-op**. Even if a logger were bound, the config default `teleframe.logging.logger` is `''` → `NullLogger` (`:131-144`).

## Persistence: NONE (MEASURED)

Live MySQL `teleframe` on 127.0.0.1:
- Columns named `%clue%`/`%ledger%`/`%telemetr%`/`%diagnos%`/`%anomal%`: **count=0**
- Tables matching the same: **count=0**
- **434** text columns scanned with `LIKE` for all 8 decomposer clue substrings (`cannot place the fact`, `is not in catalog`, `keying column`, `cannot link FK`, `uncastable value`, `expects a list payload`, `not resolvable to a canonical peer`): **0 hits**
- `tf_backfill_cursors` holds **2 rows**, single `reason` = `fetch_failed: PEER_ID_INVALID` (a peer-resolution failure, not a decomposer clue). Its `reason varchar(255)` (`Migrations/2026_09_25_000300...:44`) is the closest thing to a ledger column, and nothing ever writes a clue into it.
- App repo: `grep -rn clue -i app/` → **0 matches**.
- `composer.json` scripts: no clue-coverage reporter (`bin/` has one comment-only mention, `prove-mysql-curated-dial.php:151,162`).

## VERDICT

**Write-only telemetry that is never written and never read** — the clues are computed on every fact, carried through four carefully-documented layers, and then either printed to a console nobody watches or thrown in the bin; nothing persists them, nothing counts them, nothing alerts on them, and the one gate that exists **fails on `fkClues` only** (`IngestGateCommand.php:141`) — so the decomposer's "cannot place the fact" clue, your prime suspect, is **printed and explicitly excluded from the exit code**.

## Blast radius

A fact that fails to place because its constructor is not in the catalog, its keying column is absent, its peer won't resolve, or its value won't cast — **is silently dropped on the live path** (`MirrorIngesterFactory.php:112`/`:359` discard everything). The mirror just loses rows; nothing records that a row was lost, so the gap is invisible. The gate (`IngestGateCommand`) returns `SUCCESS` — "Integrity OK — full schema is correct for this chunk" — while decomposer clues sit non-zero in its own table at line 102, and it then **persists the pts watermark** (`:93`), advancing past the data it failed to place. Because watermark and backfill cursors are monotonic, that data is not merely unreported but **permanently unrecoverable** — it falls outside the resync window and the crawl never revisits it. INFERRED (no artisan run, per instructions); the discard at `:112`/`:359` and the `fkClues`-only gate at `:141` are MEASURED.

Note also that `MirrorChunkDecomposer.php:18-19` documents the intent as *"correctness gate: zero FK clues across the chunk means the schema holds"* — the doc claims a coverage contract the gate does not implement.

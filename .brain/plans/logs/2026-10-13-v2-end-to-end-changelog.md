# PLAN LOG — CHANGELOG: Version Two end to end

**Plan:** `.brain/plans/2026-10-13-v2-end-to-end.md`
**Companion logs:** `…-summary.md` · `…-risks.md` · `…-considerations.md`

## Refuted: two recorded beliefs the measurement overturned

**1. "The Passport document surface is absent — no `SecureData` decrypt in any production path."**
**Partly wrong.** `src/Core/Passport/PassportDecryptor.php:97` exists, `:163` is
`decryptDataCredentials`, and the AES envelope **is** wired live at `PassportLoginService.php:205`
and `PassportAnonymousLoginService.php:359`. What is true is narrower: the **nested per-document**
decrypts are never invoked from `src/`, and `PassportCredentialsVerifier.php:165` says so itself.
`help.getFile` and `setPassportDataErrors` remain genuinely absent — zero code hits.

**2. "The docs contradict each other about whether the package logs a user in."**
**Stale, and self-resolved.** The cited lines `docs/telegram-passport.md:129`/`:134` no longer say
that; the file is 286 lines and `:129` is a closing `}`. The real text is `:252-259` and it is *not*
a contradiction — the class never calls `Auth` itself, while the **default injected ride**
(`PassportServiceProvider.php:429`) does. Both true; one is the class, the other is a host-supplied
closure. Resolved in `c2dd8621 feat(passport): Telegram Passport can now LOG A USER IN`.

Both refutations came from lanes told to *confirm or refute*, not to confirm. That instruction is
the reason they surfaced.

## Refuted: one of my own earlier claims

**"`ReferencePolicy` cold-remote-authoritative is opt-in, so nothing is freed."** True, and worth
recording as a **default decision rather than a defect** — but the plan must not present it as
either broken or correct without the operator's view, because it decides whether the package frees
Laravel storage by default. Left as an open judgement in the considerations log, not silently
resolved.

## Two caps that are honest, not defects

- **`NoShowWatchdog` marks a backup run "due" from `interval_seconds × multiplier` with a 3600s
  floor, and `backupWatchSource` is live while the publisher is `null`.** So with no host cron the
  watchdog **correctly reports the run missing** — which is the watchdog working, not failing. It is
  also why F7 is urgent: the package is currently telling the host its silence is a fault.
- **36 unsupported methods** across three named families (23 layer-gap, 11 envelope, 2 service
  messages) — and `CatalogueBoundaryIsEnforcedTest` pins all three and both boundary counts, so a
  schema update that moves them fails instead of rotting.

## Decisions this plan makes

| # | decision | rejected alternative |
|---|---|---|
| P-1 | S1 fixes the bus ordering and the payload→id change **as one slice** | a `bus_carries_payload` flag, leaving both paths live and neither proven |
| P-2 | Remove the payload form from the stream schema | keep it as a deprecated fallback — two live paths, neither provable |
| P-3 | ftp/rsync: **remove the claim** (S5) | implement two transports — a product decision that does not block v2 |
| P-4 | Build the live gate, report the green as owner-gated | skip S3 as "needs the account anyway" |
| P-5 | Do **not** reopen FK work | treat F3 as FK work — it is the entity-to-entity axis, and the FK axis is measured complete |
| P-6 | Umbrella config publish tag, asserted by `prove-host-install.php` | document six tags and let a host discover the gap |

## Measurement provenance

Every figure came from a command a lane ran against HEAD `55653879`. The load-bearing ones:
`AccountWorker.php:107` · `RedisStreamSink.php:43` · `IngestConsumer.php:266` ·
`UpdateStored.php:7,15-23` · `StreamSchema.php:50-52` · `AppTrigger.php:25-31` ·
`TeleframeServiceProvider.php:468,879-887,932-935` · `config/store-backup.php:61-76,77-78,93` ·
`config/teleframe.php:502` · `ProcessCatalog.php:33-36` · `NoShowWatchdog.php:236` ·
`Docs/schema/model-relation-gap.md:1b,52` · `capability-method-matrix.md:110,134,261,383` ·
`ProveHostInstall` PASS · `MethodRegistry` 972/1008 · `grep -rliE "rsync|\bftp\b|sftp" src/` zero hits.
---

## ADDENDUM — S1's mechanics were WRONG, and the Phase-0 measurement caught it before any code

The plan wrote S1 as *"replace the payload form on the stream entry"*. Two lanes dispatched to
enumerate the blast radius and settle the id choice both came back saying that is **not
implementable**:

> `UpdatePollerService::processUpdate()` (`:723`) hands the raw update straight to
> `RedisStreamSink::handle()` (`:39-54`), which `xadd`s and returns. **No database is touched
> anywhere on that path.** The row is created later, by the very consumer that would read the id.

So the id **cannot** be on the entry as the producer writes it — the row does not exist yet. S1 is an
**inversion of the direction of data flow**: ingest moves into the producer, the commit happens
there, and the entry is published after commit carrying the key. That is precisely what the
operator wrote, which is why the plan's own F1/F2 diagnosis was right and its remedy was wrong.

The same measurement produced three facts the plan did not have:

- **`tf_updates` has NO surrogate primary key.** `2026_09_14_200030_...php:40-46` declares
  `$table->primary(['account_id','seq','position'])` and there is no `id()` column — on that table
  or on any of its ~20 children. `TfUpdate::$primaryKey = 'account_id'` is a documented stand-in that
  `UpdateDispatcher.php:446-455` already records as dangerous. So candidate (a) does not exist, and
  adding one is a migration across the parent and all 20 children.
- **3 of the 4 real writers are RAW pass-through** — `IngestConsumer.php:407` (DL replay), `:496`
  (routed forward), `:658` (DL publish) never call `StreamSchema::encode()`. Touching only
  `RedisStreamSink` leaves the dead-letter and routed-target streams **mixed-version by
  construction**.
- **Exactly one reader consumes the payload** — `IngestConsumer::handleEntry:478` reads
  `$entry['update']` **four times**. The other eight are transport-only. And
  `AccountUpdateStream.php:24-90` is a live trap: its injected reader expects a decoded update
  array, is never wired in `src/` today, and will break the moment someone wires it.

The id decision and its three falsifiers are recorded in `docs/decisions.md` **D-039**, and the S1
section of the plan is corrected in place. Recorded here so the miss is visible rather than quietly
patched — and because it is the second time in this cycle that a measurement upstream overturned a
plan written from a static reading (the first was the graph's commit-SHA stamp).

---

## ADDENDUM 2 — the design lane found a THIRD flaw in S1, and it is the worst one

The second Phase-0 lane was asked to design the producer-path refactor. It came back with a
blueprint **and** with a blocker that invalidates the slice a second time:

> `TeleframeServiceProvider.php:362` binds `DaemonCommand::MIRROR_INGESTER_KEY` **unconditionally in
> every Laravel host**. `DaemonCommand.php:301` and `:970` read it, so `IngestConsumer.php:520`
> takes the mirror branch and `:549` is reached **only when the mirror seam is unbound**. The mirror
> branch **writes no `tf_updates` row at all** — proven by the repo's own
> `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:12-50`: *"neither call site reaches
> `UpdateIngestor` at all"*.

So in a default install **there is no committed row to publish an id for**. D-039's design object —
the thing the whole inversion hangs on — does not exist on the live path. The plan assumed
`IngestConsumer:549` was production; it is the BC fallback.

S1 is therefore **three changes, not one**: make the producer write rows (step 0), then invert
(steps 1-2), then migrate the consumer (steps 3-4). Steps 2+3+4+6 are **one release** — landing
part of it publishes entries no consumer can process, which is worse than not starting.

Five decisions came out of it and are now in `docs/decisions.md` **D-040 … D-044**:

- **D-040** `UpdateIngestor` becomes the daemon's truth writer; the mirror seam is retired from the
  bus path **only** — it still serves backfill and RPC-response paths. *Falsifier: a live account
  showing fact rows the mirror produced and `UpdateIngestor` does not — a live measurement, not a
  test, which is why step 0 is flagged as the highest-risk item.*
- **D-041** the producer mints `producer:<accountId>:<fromPts>:<ordinal>`, because the frame identity
  was the **Redis entry id** and under the inversion no entry exists when the key must be derived.
- **D-042** the entry carries `constructor` **even when no row was stored** (`RPC_RESULT_CTORS` and
  no-surface ctors store nothing) with `-1/-1` sentinels — without this a routed `updates.*`
  container is silently lost.
- **D-043** the dead-letter entry does **not** retain the payload; replay becomes a re-notification,
  not a re-ingest. **This is a real, deliberate loss of forensic bytes** and is named as such.
- **D-044** `AccountUpdateStream` returns a committed key. Safe today (never wired in `src/`), a
  silent breaker the moment someone wires it.

**And the one way the ordering proof can be green and prove nothing**, which is the finding I would
most want a future session to keep: `tests/Ingest/IngestTestCase.php:17-24` uses `sqlite :memory:`,
where a **second connection is a different database**. The ordering test proves commit-visibility by
querying from an independent connection — on `:memory:` that connection sees an empty database, the
assertion passes, and nothing is proven. It must run on a file-backed SQLite or on PG/MySQL.

**Three corrections to one slice, in one turn, all caught before a line of code was written** — by
measurement, not review. That is the argument for measuring the blast radius before touching the
wires, and it is now the third time this cycle (after the graph's commit-SHA stamp and the payload→id
swap) that a plan written from a static reading was wrong.

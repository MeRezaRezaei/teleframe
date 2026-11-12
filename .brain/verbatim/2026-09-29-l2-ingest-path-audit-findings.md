You are an L2 read-only auditor in /home/me/Documents/projects/teleframe (PHP/Laravel, MTProto library). Repo HEAD c5291343. WORKING TREE IS SHARED with other agents: do NOT edit, stage, commit, or write ANY file. Read-only investigation only. Every command MUST have a real timeout, e.g. `timeout -k 5 30 <cmd>`. Never run the full test suite, `composer verify`, Redis, or Docker.

CHILD LEVEL: L2. You own exactly ONE narrow scope. Do NOT spawn further agents, do NOT re-plan, do NOT widen scope into neighbouring areas, do NOT fix anything.

YOUR SCOPE: the ingest path. Files: src/Teleframe/Ingest/** (ingestion, routing/idempotency/TTL, mirror synchronisation, queries), src/Teleframe/Ingest/Events/UpdateStored.php, src/Teleframe/Mirror/**, src/Laravel/Events/** (TelegramUpdateReceived / TelegramResynced / TelegramGapDetected) and their listeners (src/Laravel/Realtime/**), plus the tests that cover them (tests/Ingest*, tests/Mirror*, tests/Handler*).

METHOD (required, in this order):
1. First run a focused graph query, e.g. `timeout -k 5 60 graphify query "How does an update flow from the bus into Ingest, the mirror, and the UpdateStored event?"` (graphify is at /home/me/.local/bin/graphify; graphify-out/graph.json exists). Use `graphify path` / `graphify explain` if they help.
2. Then read the actual code and confirm everything at real call sites (file:line). Findings must be verified by reading the implementation, not inferred from names.
3. Optionally run at most TWO single-file tests, only if they directly evidence a finding: `timeout -k 5 120 vendor/bin/phpunit tests/SomeFile.php`. Nothing else.

WHAT COUNTS AS A FRICTION (rank by blast radius x likelihood x cheapness to fix):
- silent or permanent UPDATE LOSS in the ingest path (dedup keys, TTL/GC windows, ordering, out-of-order updates, edit/delete handling, gap handling);
- UpdateStored not exactly-once (fired twice, or never fired) — the mirror/handler intake depends on it;
- unbounded or N+1 database reads/writes on the hot ingest path, or missing indexes on a query the code actually issues;
- unbounded in-memory growth (caches/maps keyed per update/chat/user that never get evicted);
- dead-letter or failure paths that are never retried/recovered;
- DB transaction scope bugs (write outside a transaction, non-atomic multi-write);
- failing/dead code paths; stale comments that contradict the code; a gate/guard that cannot actually fire; duplicated logic; untested critical path; a TODO that outgrew its issue;
- absolute-time / wall-clock fixtures and other flakiness that will fail CI intermittently;
- FAKE-GREEN tests: assertions that cannot fail, mocks so loose the real path is never exercised, tests that pass for the wrong reason;
- DEAD: unused classes/methods/options, unreachable branches.

ALREADY-KNOWN-CORRECT / OUT OF SCOPE — do not re-report:
- cursor-after-`$onBatch` behaviour in backfill;
- the deliberately loud hot-reload `psubscribe` refusal;
- anything about topics already fixed in recent commits d4d4e19f, 5b4417e3, cc2dad2b (bus drains, consumer group, bounded strikes, MAXLEN, reclaim verbs, teleframe:routing, default session resolver, per-instance consumer names).
- Redis wire keys are frozen/opaque: tg:stream:updates, teleclient, tg:bus:routes, tg:stream:dead-letter, tg:bus:strikes, reload channel. Do not suggest renaming them.
- src/Teleframe/** and src/Core/** are ZERO-REGEX by project rule; never propose preg_*/regex there.
- Never propose editing @generated files. Never print or read secrets/.env.

ALSO NOTE (pre-existing modified files, do not touch): AGENTS.md and tests/Bot/BotClientEmptyBodyTest.php.

DELIVERABLE — report back in plain text, terse, no praise, no narrative. For each finding, in this exact form:
  SEVERITY: CRITICAL | HIGH | TIME-BOMB | DEAD | FAKE-GREEN
  FILE:LINE  <path>:<line>
  QUOTE: "<the actual source line(s) you read>"
  PROBLEM: <one or two sentences>
  TRIGGER: <the concrete sequence of events that makes it happen>
  FIX: <the minimal, specific fix>
If you have no verified finding, say exactly: NO VERIFIED FINDINGS. And list the files you actually read, and the graphify queries you ran. Never claim a finding you did not read the code for.

I'll start with the graphify query.

Read the code. Findings below.

```
SEVERITY: CRITICAL
FILE:LINE  src/Schema/Mirror/MirrorFactWriter.php:41
QUOTE: "                $db->table($table)->insert($row);"
PROBLEM: The default daemon mirror path is a plain INSERT with no upsert and no dedup key. A redelivered bus entry (which the consumer is explicitly at-least-once by design) hits the (account_id,id) primary key on tf_messages / (account_id,seq,position) on tf_updates and raises a QueryException whose text is neither FOREIGN KEY nor NOT NULL, so line 50 rethrows it. The entry then burns its 3 strikes and is dead-lettered: the update is permanently lost and never re-emitted as UpdateStored. Contrast UpdateIngestor.php:295, which uses updateOrInsert and is genuinely idempotent.
TRIGGER: (1) consumer crashes mid-batch after the DB commit but before ack -> the un-acked tail is redelivered; or (2) reclaimStalePending()/XAUTOCLAIM transfers an in-flight entry from a slow worker; or (3) operator runs replayDeadLetter(); or (4) Telegram itself redelivers a message already mirrored. Any of these makes every already-stored message a permanent dead-letter.
FIX: In MirrorFactWriter::write, use insertOrIgnore (or an upsert on the table's key columns) instead of insert, and treat a duplicate-key violation as "already stored" rather than rethrowing — or gate the write on the same updateOrInsert semantics UpdateIngestor already uses.

SEVERITY: HIGH
FILE:LINE  src/Teleframe/Ingest/MirrorUpdateIngester.php:61
QUOTE: "        $fact = $this->decomposer->decompose($table, $accountId, $payload);
        $write = $this->writer->write($db, $fact['rows']);"
PROBLEM: The whole mirror ingest (parent row + every child row, tens of INSERTs for one message) runs with no DB::transaction, and MirrorFactWriter deliberately swallows FK/NOT NULL failures and keeps going. A mid-list failure therefore leaves a half-written mirror committed, and the consumer's retry then collides with the PK of the rows that did land.
TRIGGER: Any child INSERT that fails with a NOT NULL / FOREIGN KEY error after the parent row committed (e.g. a document media child whose parent doc is not yet mirrored). The parent row is permanently committed, the child is silently dropped, and the retry re-inserts the parent into a PK collision.
FIX: Wrap the decompose+write pair in DB::transaction($db, ...) so a partial fact is rolled back rather than committed; keep the fkClues collection, but collect clues and write them after a successful commit.

SEVERITY: HIGH
FILE:LINE  src/Teleframe/Ingest/UpdateIngestor.php:378
QUOTE: "                    if (str_starts_with($ctor, 'update') && ! in_array($ctor, self::UPDATE_CONTAINERS, true)) {
                        $first ??= $this->writeUpdate($item, $accountId, $ctor, $seq, $position);
                    }"
PROBLEM: Every member of an `updates` container is written, but only the FIRST is returned, and ingest() dispatches UpdateStored only for the returned root. Members 2..N are stored in tf_updates / the messages mirror and never emit UpdateStored, so the handler pipeline, Centrifugo bridge and TStore index never see them. This contradicts ingestBatch()'s own documented contract at line 198 ("one UpdateStored per stored root, in order").
TRIGGER: Any multi-update `updates` / `updatesCombined` container with 2+ update* members (the common case for a difference with several new messages).
FIX: Collect every member root into a list and return it, or dispatch UpdateStored per member from inside writeUpdateContainer rather than only for $first.

SEVERITY: HIGH
FILE:LINE  src/Teleframe/Ingest/UpdateIngestor.php:332
QUOTE: "    private function writeUpdate(array $payload, int $accountId, string $ctor, int $seq = 0, int $position = 0): Model
    {
        $key = ['account_id' => $accountId, 'seq' => $seq, 'position' => $position];"
PROBLEM: Every seq-less update collapses onto (account_id, 0, 0) and line 340 then purges the prior occupant's children. The poller emits every new message as a bare ['_' => 'updateNewMessage', 'message' => ...] with no seq field (UpdatePollerService.php:551), so on the non-mirror path (Teleframe::ingest / Teleclient::ingest / BackfillCommand / a host with no mirror ingester bound) the whole update log is one row that each new message overwrites. Only the nested tf_messages rows survive, because those are keyed by (account_id, id).
TRIGGER: Two consecutive new messages on one account through the UpdateIngestor path: the second purges the first's tf_updates_* children and overwrites its constructor.
FIX: Thread a per-account monotonic position (or the message id / a counter) for the seq-less short dial instead of defaulting to 0/0, so each short update gets its own fact key.

SEVERITY: DEAD
FILE:LINE  src/Teleframe/Ingest/TtlJanitor.php:64
QUOTE: "                $deleted = DB::table($table)
                    ->where($ttlColumn, '<=', $now)
                    ->limit($this->batchSize)
                    ->delete();"
PROBLEM: The sweep is a guard that cannot fire: TTL_TABLES (line 24) is an empty array, so sweep() returns [] unconditionally — TtlJanitorTest.php:34,46,55 assert exactly that. If anyone ever adds a table back, the very first Postgres run fails, because `DELETE ... LIMIT` is MySQL/SQLite syntax and is a syntax error on the project's primary driver.
TRIGGER: Adding one entry to TTL_TABLES on Postgres -> SQLSTATE 42601 on the first sweep.
FIX: Either delete the class and its test, or make the sweep Postgres-safe (ctid / `whereIn(pk, select ... limit n)`) before re-enabling it.

SEVERITY: DEAD
FILE:LINE  src/Teleframe/Ingest/RouteIdempotency.php:48
QUOTE: "            dirname(__DIR__, 2) . '/Laravel/Migrations/2026_08_28_000013_create_tf_routes_table.php',"
PROBLEM: The whole class is unreachable: no production code calls seen(), mark(), storedId(), isUpdatePayload() or migrationPaths() (only bin/standalone-smoke.php constructs it, and RouteIdempotencyTest.php does not test it at all — it tests UpdateRouter instead). The migration path it returns does not exist on disk, so the method would fatal if anything ever called it.
TRIGGER: Any call to RouteIdempotency::migrationPaths() -> file-not-found; any call to seen()/mark() -> SQLSTATE 42P01 (relation tl_route_* does not exist).
FIX: Delete RouteIdempotency and drop its entry from bin/standalone-smoke.php; the curated dial has no route tables, and UpdateIngestor.php:229 already documents that the dedup is gone.
```

Also noted but below the reporting bar (not filed as findings): `MessageSearchQuery.php:26` interpolates `%`+user query+`%` into a LIKE with no escaping of `%`/`_`; `UpdateStoredCentrifugoListener.php:42` reads `created_at`, which the curated dial does not have, so `ts` is always null.

FILES READ
- src/Teleframe/Ingest/: UpdateIngestor.php, MirrorUpdateIngester.php, RouteIdempotency.php, TtlJanitor.php, PtsWatermark.php, UpdateRouter.php, UpdateRoutingCache.php, RoutingEventGateway.php, IdentityLock.php, SafeDelete.php, SelfOriginatedClassifier.php, EntityAggregator.php, MirrorChunkSync.php, ChunkFetcher.php, MtprotoChunkFetcher.php, AccountRouteSeeder.php, RoutingSettingsObserver.php
- src/Teleframe/Ingest/Events/: UpdateStored.php, MessagesDeleted.php
- src/Teleframe/Ingest/Queries/: DialogQuery.php, MessageQuery.php, MessageSearchQuery.php, UserQuery.php
- src/Laravel/Events/: TelegramUpdateReceived.php, TelegramGapDetected.php, TelegramResynced.php, Concerns/ConcernsDispatchEvent.php
- src/Laravel/Realtime/: UpdateStoredCentrifugoListener.php, UpdateStoredTstoreListener.php
- src/Laravel/MirrorIngesterFactory.php; src/Teleframe/Bus/IngestConsumer.php, RedisStreamSink.php
- src/Schema/Mirror/MirrorFactWriter.php, MirrorFactDecomposer.php
- src/Laravel/Services/UpdatePollerService.php (lines 250-340, 500-570, 640-700)
- Migrations: 2026_09_14_200010, 2026_09_14_200030, 2026_09_14_299999
- Tests: tests/Ingest/{MirrorUpdateIngesterTest, MirrorIngesterSeamTest, NestedIngestTest, TtlJanitorTest, RouteIdempotencyTest}.php, tests/Laravel/Realtime/UpdateStoredTstoreListenerTest.php

GRAPHIFY QUERIES RUN
- `graphify query "How does an update flow from the bus into Ingest, the mirror, and the UpdateStored event?"` (truncated at 53/586 nodes; used only to locate UpdateIngestor/MirrorUpdateIngester/UpdateStored, then confirmed by reading source)

No tests were run; every finding above was confirmed by reading the implementation at the quoted lines.

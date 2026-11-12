You are an L2 read-only auditor in /home/me/Documents/projects/teleframe (PHP/Laravel, MTProto library). Repo HEAD c5291343. WORKING TREE IS SHARED with other agents: do NOT edit, stage, commit, or write ANY file. Read-only investigation only. Every command MUST have a real timeout, e.g. `timeout -k 5 30 <cmd>`. Never run the full test suite, `composer verify`, Redis, or Docker.

CHILD LEVEL: L2. You own exactly ONE narrow scope. Do NOT spawn further agents, do NOT re-plan, do NOT widen scope into neighbouring areas, do NOT fix anything.

YOUR SCOPE: the supervisor / operations read model. Files: src/Teleframe/Supervisor/** (especially src/Teleframe/Supervisor/OpsReadModel.php), src/Laravel/Console/SuperviseCommand.php, any dashboard controllers/views that consume it, and its tests: tests/Supervisor/OpsReadModelTest.php, tests/Laravel/Console/SuperviseCommandTest.php.

METHOD (required, in this order):
1. First run a focused graph query, e.g. `timeout -k 5 60 graphify query "How does OpsReadModel read state for the supervise command and dashboard, and where is it called from?"` (graphify at /home/me/.local/bin/graphify; graphify-out/graph.json exists). Use `graphify path` / `graphify explain` if they help.
2. Then read the actual code and confirm everything at real call sites (file:line). Verify by reading the implementation, never infer from names.
3. Optionally run at most TWO single-file tests, only if they directly evidence a finding: `timeout -k 5 120 vendor/bin/phpunit tests/SomeFile.php`. Nothing else.

WHAT COUNTS AS A FRICTION (rank by blast radius x likelihood x cheapness to fix):
- UNBOUNDED OPS READS: a query with no LIMIT / no pagination / no cursor over a table that grows forever (ingested updates, stream entries, per-chat state, history) — anything that turns into an O(table) or O(all-rows) scan on a hot operator surface;
- N+1 queries: a loop issuing a query per row/account/chat;
- missing index for a query the code actually issues (verify against src/Laravel/Migrations/**);
- read path that can THROW or deadlock (e.g. a blocking Redis read inside a loop, no timeout);
- read model whose returned state can silently disagree with reality (stale cache with no invalidation, wrong aggregate, off-by-one on LIMIT/ordering, unstable sort);
- supervise command that cannot actually fire a guard (a check whose branch is unreachable, or a threshold that can never be reached);
- failing/dead code paths; stale comments contradicting the code; duplicated logic; untested critical path; TODO drift;
- absolute-time / wall-clock fixtures and other flakiness that will fail CI intermittently;
- FAKE-GREEN tests: assertions that cannot fail, mocks so loose the real query path is never exercised, tests passing for the wrong reason;
- DEAD: unused classes/methods/options/config keys, unreachable branches, a public method nothing calls.

ALREADY-KNOWN-CORRECT / OUT OF SCOPE — do not re-report:
- cursor-after-`$onBatch` behaviour in backfill;
- the deliberately loud hot-reload `psubscribe` refusal;
- topics already fixed in recent commits d4d4e19f, 5b4417e3, cc2dad2b (bus drains, consumer group, bounded strikes, MAXLEN, reclaim verbs, teleframe:routing, default session resolver, per-instance consumer names).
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

Let me verify the normalizeEntries shape handling empirically.

FINDINGS

  SEVERITY: HIGH
  FILE:LINE  src/Laravel/Console/SuperviseCommand.php:111
  QUOTE:
        $ops = new OpsReadModel(
            redis: $this->laravel->bound(OpsReadModel::REDIS_KEY) ? $this->laravel->make(OpsReadModel::REDIS_KEY) : null,
            supervised: static fn (): array => array_map(
                static fn (ProcessState $row): array => $row->toArray(),
                $supervisor->report(),
            ),
        );
  PROBLEM: `--status` runs at line 80-82, BEFORE `supervise()` (line 92) is the only caller of `adopt()` (Supervisor.php:109). So `$supervisor->specs` is still empty and `report()` (Supervisor.php:171 iterates `$this->specs`) always returns `[]`. `--status` therefore always prints `supervised: []` and `summary.supervised_running: 0`, while `sources.supervisor` stays `'ok'` (line 64) — a healthy-looking answer that is always wrong. The docblock at line 106-107 ("the same snapshot the dashboard section renders, so the CLI and the page can never disagree") is false: OpsController.php:45-48 reads `OpsReadModel::SUPERVISOR_STATE_KEY`, which SuperviseCommand never references.
  TRIGGER: Run `php artisan teleframe:supervise --status` while daemon/ingest are supervised and healthy; the ops JSON reports zero supervised processes.
  FIX: In `status()`, resolve the same seam the controller does — `supervised: $this->laravel->bound(OpsReadModel::SUPERVISOR_STATE_KEY) ? $this->laravel->make(OpsReadModel::SUPERVISOR_STATE_KEY) : (fn () => array_map(..., $supervisor->report()))`.

  SEVERITY: HIGH
  FILE:LINE  src/Teleframe/Supervisor/OpsReadModel.php:158
  QUOTE: "        $raw = $redis->xrange(StreamSchema::DL, '-', '+', $this->limit);"
  PROBLEM: Docblock at line 144-145 claims "The dead-letter stream's most recent entries", but XRANGE from '-' with COUNT n returns the OLDEST n (LaravelRedisAdapter.php:129-134 passes it through verbatim). DL is bounded only at `DL_MAXLEN = 10_000` (IngestConsumer.php:89). So once 50 dead letters accumulate, the ops page shows the same 50 oldest entries forever and never surfaces a newly dead-lettered one; `summary.dead_letters` (OpsSnapshot.php:54) pins at 50 while `summary.dead_letter_total` climbs.
  TRIGGER: 51+ entries on `tg:stream:dead-letter` (a host with a recurring poison update); ingest dead-letters a fresh entry with a new error and the ops page/`--status` never shows it.
  FIX: Read the tail instead of the head — `$redis->command('XREVRANGE', [StreamSchema::DL, '+', '-', 'COUNT', (string) $this->limit])`, then `array_reverse` the normalized map to keep ascending order; fall back to the current xrange if the command is unsupported.

  SEVERITY: HIGH
  FILE:LINE  src/Teleframe/Supervisor/OpsReadModel.php:208
  QUOTE: "            $entryId = is_int($id) ? (string) ($fields[0] ?? $id) : (string) $id;
            $body = is_int($id) ? array_slice($fields, 1) : $fields;"
  PROBLEM: For the predis RESP2 shape (a list of `[id, [k,v,k,v]]`, which LaravelRedisAdapter::xrange returns unfiltered), `array_slice($fields, 1)` leaves `[[k,v,k,v]]`; `array_is_list($body)` is true, so the pairing loop runs `i=0, n=1`, `0+1 < 1` is false, and `$paired` stays empty. Verified by executing the method's own body: every field is dropped. Docblock line 191-193 claims "the same normalization IngestConsumer performs" — IngestConsumer.php:600-608 handles this shape, this does not.
  TRIGGER: Any predis-backed host (`LaravelRedisAdapter::isPredis()`); every `dead_letters` row reports reason='', error='', account_id=0, ts=0 — the ops page shows entry ids with all evidence blanked.
  FIX: Replace the `$isList`/`array_slice` branch with IngestConsumer's rule — when `$id` is int and `is_array($fields[1])`, use `$entryId = (string) $fields[0]` and pair over `$fields[1]`.

  SEVERITY: HIGH
  FILE:LINE  src/Teleframe/Supervisor/OpsReadModel.php:64
  QUOTE: "        $sources = ['supervisor' => 'ok'];"   (and line 60, 98)
  PROBLEM: `supervisedRows()` swallows every `Throwable` and returns `[]` (lines 183-187), but the caller never learns about it — `sources['supervisor']` is hardcoded `'ok'` on both the no-redis path (line 60) and the full path (line 64, echoed at line 98). The class docblock at lines 25-28 promises "never a silently-empty page pretending there is nothing wrong"; this is precisely that. Note the closure is host-supplied and, per SuperviseCommand's own usage, runs `Supervisor::report()` → `spawner->isAlive()`, which shells into `proc_get_status` and can throw.
  TRIGGER: A host's `teleclient.supervisor.state` closure throws (spawner failure, container error); `/ops` and `--status` return 200 with `supervised: []`, `supervised_running: 0`, `sources.supervisor: "ok"`.
  FIX: Have `supervisedRows()` return `?array` (null on throw) and set `$sources['supervisor'] = 'unavailable'` in that case, mirroring the three existing try/catch blocks.

  SEVERITY: HIGH
  FILE:LINE  src/Teleframe/Supervisor/OpsReadModel.php:118
  QUOTE: "        $hash = $this->redis?->hgetall(StreamSchema::STRIKES_KEY) ?? [];"
  PROBLEM: Unbounded full-hash read on every ops page load / `--status`, followed by a `usort` of every field (line 136) before `array_slice` at line 140 — the LIMIT is applied after the whole hash has crossed the wire and been sorted. The only bound is `STRIKE_TTL = 3600` applied to the WHOLE KEY (IngestConsumer.php:501), and every new strike refreshes it — so the hash is bounded by "entries currently failing", not by any fixed cap, and a host with a persistently poison update keeps it warm forever.
  TRIGGER: A host whose ingest fails steadily: each distinct failing entry adds a field, each strike refreshes the key TTL, and every operator page load ships and sorts the entire hash.
  FIX: Replace `hgetall` with a bounded `HSCAN` (`$redis->command('HSCAN', [STRIKES_KEY, '0', 'COUNT', (string) ($this->limit * 4)])`) and cap `$rows` during the loop, or add a `hscan` method to RedisConnectionContract + LaravelRedisAdapter + ArrayRedis.

  SEVERITY: HIGH
  FILE:LINE  src/Laravel/Console/SuperviseCommand.php:70
  QUOTE: "        if ($specs === []) {
            $this->components->error(
                'No processes to supervise: set teleframe.supervisor.processes (or pass --process=).'
            );

            return self::FAILURE;
        }"
  PROBLEM: Process-name resolution and the empty-specs guard run at lines 62-76, BEFORE the `--status` branch at line 80. `--status` is the operator's diagnostic and needs no specs at all, yet it aborts with FAILURE whenever `teleframe.supervisor.processes` is unset or names something the catalog cannot build (`processNames()` line 169 throws UnknownProcessException) — exactly the misconfiguration an operator runs `--status` to diagnose. The snapshot it would print is never reached.
  TRIGGER: `TELEFRAME_SUPERVISOR_PROCESSES` unset to empty, or set to a name outside the catalog; run `php artisan teleframe:supervise --status` → FAILURE, no JSON, no bus/failing/dead-letter data.
  FIX: Move the `if ((bool) $this->option('status')) { return $this->status(); }` branch above the `processNames()`/`specsFor()` block and make `status()` take no `Supervisor`.

  SEVERITY: HIGH
  FILE:LINE  src/Teleframe/Supervisor/OpsSnapshot.php:66
  QUOTE: "            if (($row['status'] ?? null) === ProcessState::RUNNING) {"
  PROBLEM: `countRunning()` requires associative rows. The class docblock at OpsReadModel.php:23 tells hosts the seam is "the live Supervisor's report()", and `Supervisor::report()` (Supervisor.php:167-194) returns `list<ProcessState>` — OBJECTS. For an object, `($row['status'] ?? null)` is an illegal offset suppressed by `??`, so it silently evaluates to null: `supervised_running` is always 0. Worse, `toArray()` (line 47) then json_encodes the raw objects, emitting camelCase `lastExitCode`/`backoffSeconds` instead of the `last_exit_code`/`backoff_seconds` keys every other row shape uses — a silently different contract depending on which seam shape the host bound.
  TRIGGER: A host binds `teleclient.supervisor.state` to `fn () => $supervisor->report()` as the docblock instructs; `/ops` shows `supervised_running: 0` and camelCase keys.
  FIX: Normalize the seam in `OpsReadModel::supervisedRows()` — map `ProcessState` instances through `toArray()` and cast scalars with `(string)`, leaving arrays untouched; then `countRunning()` can rely on the documented array shape.

  SEVERITY: DEAD
  FILE:LINE  src/Teleframe/Supervisor/OpsReadModel.php:122
  QUOTE: "            $count = (int) $attempts;
            if ($count < self::FAILING_AT) {
                continue; // reset by a later success — not a failure.
            }"
  PROBLEM: Unreachable in production. The only writer of STRIKES_KEY is `IngestConsumer::strike()` (line 498-500), which stores `hget+1` (always ≥ 1); `clearStrike()` now `hdel`s the field on success (line 520) and its own docblock states "A success must not create a field... do not write a '0' placeholder." So no field with value 0 can exist, making `FAILING_AT = 1` (line 42) and this branch dead. Two comments are also now false: line 110-112 ("it resets to 0 on the entry's first success") and the test's `'2-0', '0'); // reset by a later success` (tests/Supervisor/OpsReadModelTest.php:45) — the latter fabricates a state the writer can never produce, so it is the only thing keeping the dead branch alive (FAKE-GREEN).
  TRIGGER: N/A — dead branch; the fabricated `'0'` field in the test is the only path to it.
  FIX: Delete the `if ($count < self::FAILING_AT) continue;` guard and `FAILING_AT`, correct the two docblocks to "a success deletes the field", and drop the `'2-0' => '0'` fixture from the test.

  SEVERITY: DEAD
  FILE:LINE  src/Laravel/Console/SuperviseCommand.php:256
  QUOTE: "        $ticks = $this->option('ticks');

        return is_numeric($ticks) && (int) $ticks > 0 ? (int) $ticks : null;"
  PROBLEM: An invalid or non-positive `--ticks` silently returns null, which is the "run until stopped" value — a typo disables the bound the option exists to provide. The whole-repo grep finds no test exercising `--ticks` at all, and the option is absent from every test in SuperviseCommandTest.php, so the only guard on an unbounded supervision loop is untested.
  TRIGGER: `php artisan teleframe:supervise --ticks=0` or `--ticks=abc`; the command supervises forever instead of erroring or bounding, and the operator has no signal that the bound was dropped.
  FIX: When `--ticks` is supplied and does not parse to a positive int, emit `$this->components->error(...)` and return `self::FAILURE`; add a test for both `--ticks=1` and `--ticks=nope`.

  SEVERITY: DEAD
  FILE:LINE  src/Teleframe/Supervisor/ProcessCatalog.php:64
  QUOTE: "    public function has(string $name): bool
    {
        return isset(self::SHIPPED[$name]) || isset($this->overrides[$name]);
    }"
  PROBLEM: Public method with no caller outside the class — the only reference in the repo is `commandFor()` at line 78. Nothing in src/, tests/, or the supervise command consults it, and `commandFor()` already throws the loud `UnknownProcessException` that is the intended way to probe membership.
  TRIGGER: N/A — unused public surface on a class documented as "a name → argv map".
  FIX: Make it `private`, or delete it and leave `commandFor()` as the single membership probe.

FAKE-GREEN NOTE (attached to the findings above, not separate): tests/Supervisor/OpsReadModelTest.php:20-39 asserts a single dead letter, so it never exercises the XRANGE-returns-oldest bug; its only backend is `ArrayRedis`, whose `xrange()` (tests/Support/ArrayRedis.php:346-364) returns the associative `id => fields` shape, so the predis path in OpsReadModel::normalizeEntries is never executed. tests/Laravel/Console/SuperviseCommandTest.php:92-109 asserts only `expectsOutputToContain('dead-letter')` and `spawns === 0`, never the `supervised` rows, so the always-empty `--status` state is invisible. Both files pass (5/5 and 7/7 green), confirming the gaps rather than contradicting them.

FILES READ
src/Teleframe/Supervisor/OpsReadModel.php, OpsSnapshot.php, Supervisor.php, ProcessCatalog.php, ProcessSpec.php, ProcessState.php; src/Laravel/Console/SuperviseCommand.php; src/Laravel/Http/Controllers/Dashboard/OpsController.php; src/Teleframe/Bus/StreamSchema.php; src/Teleframe/Bus/IngestConsumer.php (lines 440-560, 585-628); src/Teleframe/Bus/RedisConnectionContract.php; src/Teleframe/Bus/LaravelRedisAdapter.php (lines 120-175, 290-310); src/Laravel/config/teleframe.php (supervisor block); tests/Supervisor/OpsReadModelTest.php; tests/Laravel/Console/SuperviseCommandTest.php; tests/Support/ArrayRedis.php (xadd/xrange/hgetall/llen/expire/compareIds).

GRAPHIFY QUERIES
`graphify query "How does OpsReadModel read state for the supervise command and dashboard, and where is it called from?"` (176 nodes, truncated by the tool's 2000-token budget; start set resolved to OpsReadModel, Supervisor::supervise/report/tick, DashboardRoutes).
Test runs: `vendor/bin/phpunit tests/Supervisor/OpsReadModelTest.php` (OK 5/5), `vendor/bin/phpunit tests/Laravel/Console/SuperviseCommandTest.php` (OK 7/7).

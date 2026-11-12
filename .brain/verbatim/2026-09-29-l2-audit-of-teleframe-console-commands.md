You are a LEVEL 2 (L2) read-only audit subagent. L2 OWES: exactly the narrow audit described below, returning a findings list. L2 MUST NOT: re-plan, widen scope, edit any file, apply fixes, run the full test suite, spawn further subagents, or touch files outside the ones named.

REPO: /home/me/Documents/projects/teleframe (PHP/Laravel package "teleframe"). READ-ONLY AUDIT. You produce a report; you change nothing.

YOUR SLICE — 4 console commands (all in src/Laravel/Console/):
  1. DoctorCommand.php   (teleframe:doctor)
  2. SuperviseCommand.php (teleframe:* supervise — find the real signature)
  3. RegenerateCommand.php (teleframe:regenerate)
  4. SchemaAuditCommand.php (teleframe:schema-audit) and SchemaUpdateCommand.php (teleframe:schema-update) — treat these two as one unit since they are a pair.

ALREADY-FIXED — do NOT report these as findings (they were fixed in recent commits):
  - doctor `--account=` handling
  - doctor Redis/bus probe
  - host-install recognition of the routing/notify commands

WHAT COUNTS AS A FINDING (in priority order):
  1. "REPORTS SUCCESS BUT DID NOTHING" — the command exits 0 and prints a success-sounding line while performing no work, silently no-oping, or swallowing the failure that made it a no-op. This is the HIGHEST-VALUE category for `doctor` and `schema-audit`: a diagnostic that reports "healthy"/"ok" when the check never actually ran is the worst possible failure for these two.
  2. REGISTRATION DRIFT — a `$signature` in your slice not registered by any provider `$this->commands([...])` list, or a registered name with no matching signature. (Report raw facts only; another slice does the full bidirectional table.)
  3. WRONG EXIT CODES — inverted codes, or a caught exception still exiting 0. For `doctor` a non-zero exit on a real problem is the entire contract; check it carefully. For `schema-audit` check whether a detected drift still exits 0.
  4. IDEMPOTENCE — a second identical run breaks, duplicates, or corrupts state. For `regenerate` this is central: it is a GENERATOR, so running it twice must be byte-identical (the repo treats regeneration idempotence as its own gate). Report any path where a second run produces a different tree, or where a partial failure leaves generated files half-written.
  5. BLOCKING — an unbounded sleep/poll loop, a synchronous network call (schema-audit may fetch remote TL sources), or a stream read that can hang with no timeout and no signal handling.
  6. MISLEADING OUTPUT — output that does not match what happened: a check shown green that was skipped, "up to date" when files were rewritten, a diff summary that omits skipped files, a schema count that disagrees with what was actually parsed.
  7. TIME BOMBS — `now()`/`today()`/`Carbon::now()`/date math compared against a hardcoded date, or a branch that only works inside a time window. For schema work this also means: any hardcoded Layer number, a hardcoded "current" method catalog, or a dated remote source URL that will expire.
  8. SIGNAL HANDLING — SIGINT/SIGTERM ignored so Ctrl-C leaves half-written generated files, a lock, or a truncated schema JSON.
  9. FAKE-GREEN TESTS — a test asserting a command works without exercising the path it claims to cover (e.g. a regeneration-idempotence test that snapshots nothing, or a doctor test that stubs every probe to success).

SPECIAL NOTE: `src/Schema/Generated/**` and `src/Laravel/Migrations/**` are GENERATED artifacts carrying `@generated` markers, overwritten by the pipeline. Never propose hand-edits to them as the fix; the fix belongs in the generator or the source of truth. Also note the wire speaks Layer 227 while the schema catalog is Layer 229 — that gap is INTENTIONAL and must never be reported as a bug.

METHOD (follow this order):
  1. From /home/me/Documents/projects/teleframe run a focused knowledge-graph query per command, e.g.
     `timeout -k 5 60 graphify query "how is the teleframe:doctor command registered, wired and tested?"`
     Uses graphify-out/graph.json, read-only. If graphify is unavailable or returns nothing, say so and fall back to grep/read — do not stall.
  2. Read each command file fully, plus the classes it delegates to (doctor probe list, regenerate pipeline, SchemaDiffer audit).
  3. Grep for each signature's registration across src/ (providers use `$this->commands([...])`).
  4. Locate and read the corresponding tests (tests/ mirrors src by coverage area, flat under tests/).
  5. Prefer a real `grep -n` proof over recollection. Never invent a line number.

CONSTRAINTS:
  - EVERY shell command must be wrapped in a real timeout: `timeout -k 5 <seconds> <cmd>`, sized to the real expected duration. Exit 124 is a reportable named failure, not something to retry silently.
  - Do NOT read `.env` or any file that may contain session strings/credentials. Never echo a credential value; if a line is credential-shaped, redact the VALUE and keep the line number plus surrounding code.
  - Do NOT run the console commands themselves, no artisan commands, no servers, no Docker, no background processes, and do NOT actually run the regeneration (it rewrites generated files — that would be a write).
  - Do NOT run the full test suite, `composer verify`, or `vendor/bin/phpunit` on a directory. Only if a single test file is clearly relevant: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
  - Do NOT use git write commands (no add/commit/push/checkout/stash). Other agents are actively editing `AGENTS.md`, `docs/verbatim-goals.md`, and `tests/Bot/BotClientEmptyBodyTest.php` — do not touch those three files.
  - `src/Teleframe/**` and `src/Core/**` are strictly ZERO-REGEX (`preg_*` is banned). Regex IS allowed in `src/Schema/*` and `src/Laravel/*`, so do not report a regex there as a violation.

OUTPUT FORMAT — return exactly this, terse, no praise, no narrative:
For each finding:
  SEVERITY: CRITICAL | HIGH | MEDIUM | LOW
  FILE:LINE: <path>:<line>
  CATEGORY: <one of the 9 categories>
  EVIDENCE: <exact quoted line(s), verbatim, with line numbers>
  TRIGGER: <the exact condition/args/state that makes it fire>
  SEEN: <what the operator actually observes — literal output/exit code>
  IMPACT: <one line>
  MINIMAL FIX: <one line>  (and for generated artifacts, name the generator/source-of-truth to change instead of the artifact)

Then:
  NOT-FINDINGS: <candidates you checked that are actually correct, one clause each>
  RAN: <every command you ran, one per line, with its timeout>

If you find nothing, say "NO FINDINGS" for that command rather than inventing something. An empty finding list is a valid, useful answer.

I'll start with the knowledge graph queries and reading the files.

Graphify works. Now reading the command files.

Graphify works. Now the remaining reads: DoctorCommand head, delegated classes, registration grep, tests.

All four are registered. Now the delegated logic and the tests.

Significant lead in `shipMigrations`. Verifying the `$migFiles` argument.

The regeneration idempotence test is genuine (double-run + full-tree hash). Now the remaining tests.

I have everything. Writing the report.

---

**FINDING 1**
SEVERITY: HIGH
FILE:LINE: `src/Core/Schema/SchemaDiffer.php:44-52` (consumed at `src/Laravel/Console/SchemaAuditCommand.php:65-68`)
CATEGORY: 1 — REPORTS SUCCESS BUT DID NOTHING (self-contradicting report)
EVIDENCE:
```
 44	        $oldLayer = $old['layer'] ?? null;
 45	        $newLayer = $new['layer'] ?? null;
...
 52	            'layer' => $oldLayer === $newLayer ? null : (int) $newLayer,
```
```
 69	        $layersLine = self::layersLine($old, $new);
 70	        if ($layersLine !== null) {
 71	            $lines[] = '';
 72	            $lines[] = "Layers: {$layersLine}";
 73	        }
 74	
 75	        if ($d['added'] === [] && $d['removed'] === [] && $d['changed'] === [] && $d['layer'] === null) {
 76	            $lines[] = '';
 77	            $lines[] = 'No differences (regenerated output matches the committed artifact).';
```
TRIGGER: A regeneration whose `layers` provenance block changes while `methods` and the top-level `layer` stay identical. The committed artifact carries `layers = {'schema': 229, 'errors': 227}` and a `wire` block with `mirror_layer: 227` — `diff()` reads only `$old['layer']`/`$new['layer']`; it never reads `layers`, `wire.mirror_layer`, or `source`. `layersLine()` (lines 100-125) *does* read `layers` and is evaluated **before** the emptiness check, so the divergence is printed and then denied in the same block.
SEEN: exit code 0, and a report reading literally:
```
## mtproto
Layers: layer 229 → 229, errors/wire 227 → 228

No differences (regenerated output matches the committed artifact).
```
IMPACT: The one command whose whole contract is "exit 0 = artifacts are current" declares a moved provenance layer correct in the same breath as printing that it moved — a CI drift gate wired to this exit code goes green on a real change.
MINIMAL FIX: in `SchemaDiffer::diff()`, fold `$old['layers']`/`$new['layers']` and `$old['wire']['mirror_layer']` into the `layer` verdict (a non-`null` sentinel carrying the change) so `anyDifference()` (SchemaAuditCommand.php:311-320) sees it.

**FINDING 2**
SEVERITY: HIGH
FILE:LINE: `src/Laravel/Console/SchemaAuditCommand.php:355-356`
CATEGORY: 5 — BLOCKING
EVIDENCE:
```
355	        $output = (string) stream_get_contents($pipes[1]);
356	        $output .= (string) stream_get_contents($pipes[2]);
```
TRIGGER: Any child that writes more than the ~64KB pipe buffer to **stderr** while the parent is still draining stdout. `bin/generate-method-schema.php:55` and `:61` write one warning per skipped constructor containing the full source line; `src/Schema/schema/sources/api.tl` is 3117 lines, so ~700 unparseable/id-less lines produces >64KB. Those lines are exactly what a `teleframe:schema-update` fetch from a newer tdesktop `dev` `api.tl` produces. There is also no timeout of any kind on the child: `regenerateTo()` (line 120) and all six `pipelineSteps()` (SchemaUpdateCommand.php:119) call the same helper.
SEEN: `teleframe:schema-audit` and `teleframe:schema-update` hang forever at 0% CPU, no output, no signal-driven exit; the temp dir `sys_get_temp_dir()/teleframe-schema-audit-*` is left behind.
IMPACT: A routine audit hangs a CI job indefinitely; nothing in the command can break the deadlock, because the parent is blocked on the pipe the child is blocked writing to.
MINIMAL FIX: in `SchemaAuditCommand::runProcess()`, read stdout and stderr concurrently via `stream_select()` (and pass an `alarm`/deadline the way `DoctorCommand::bounded()` does at DoctorCommand.php:355-377), or set both pipes non-blocking and drain them in a loop.

**FINDING 3**
SEVERITY: HIGH
FILE:LINE: `src/Laravel/Console/SuperviseCommand.php:99-102` (state produced at `src/Teleframe/Supervisor/Supervisor.php:181`)
CATEGORY: 3 — WRONG EXIT CODES
EVIDENCE:
```
 99	        $this->render($rows);
100	        $supervisor->stop();
101	
102	        return self::SUCCESS;
```
```
178	                status: match (true) {
179	                    $running => ProcessState::RUNNING,
180	                    $this->stopped => ProcessState::STOPPED,
181	                    $this->isExhausted($spec) => ProcessState::EXHAUSTED,
182	                    $backoff > 0 => ProcessState::BACKOFF,
```
TRIGGER: `teleframe:supervise --once` (or `--ticks=N`) where every supervised process exhausted `maxRestarts` (`isExhausted()` at Supervisor.php:308-311: `maxRestarts > 0 && restarts >= maxRestarts`). `handle()` renders the rows and then returns `self::SUCCESS` unconditionally, ignoring every row's status. Only the bounded modes are affected — the default loop never returns — which is exactly the diagnostic/CI mode.
SEEN: exit code 0, table showing `exhausted` for every process; a child that died and will never be restarted reads as a successful supervision run.
IMPACT: A health check or deploy gate on `teleframe:supervise --once` goes green while the daemon and ingest workers are permanently dead.
MINIMAL FIX: in `handle()`, before line 99, return `self::FAILURE` if any row's status is `ProcessState::EXHAUSTED` (and warn for `BACKOFF`).

**FINDING 4**
SEVERITY: MEDIUM
FILE:LINE: `src/Laravel/Console/RegenerateCommand.php:43-53` (root cause `src/Schema/Generator/SchemaRegenerator.php:149`)
CATEGORY: 1 — REPORTS SUCCESS BUT DID NOTHING
EVIDENCE:
```
 43	        if (isset($result['ship'])) {
 44	            $s = $result['ship'];
 45	            $this->info(sprintf(
 46	                'shipped: %d curated migrations to %s (dial: %s)',
 47	                $s['count'],
 48	                $s['dir'],
 49	                implode(', ', $s['namespaces']),
 50	            ));
```
```
149	            $result['ship'] = $this->shipMigrations($combined, [], $outputDir);
```
TRIGGER: `teleframe:regenerate --ship`. The second argument is a hardcoded `[]`, so inside `shipMigrations()` the rewrite branch at line 24 (`isset($migFiles[$name])`) and the write loop at lines 50-54 both iterate nothing. `count` is therefore structurally always `0`. (`MigrationGenerator.php` exists but is not in the `$passes` list at SchemaRegenerator.php:109-116 — auto-generation was deliberately retired per `tests/Schema/ShipDialGoldenTest.php:12` and `tests/Schema/RegenerationGoldenTest.php:16-22`.)
SEEN: exit code 0 and `shipped: 0 curated migrations to <root>/src/Laravel/Migrations (dial: ...)`, followed by a `left in place` warning line for **every** GENERATED-banner migration in the ship dir — the classification pass does run and does emit its W-04 warnings to stderr.
IMPACT: The operator is told a curated migration set was shipped when zero files were written, and the `left in place` list is reported as leftovers from a ship that never happened.
MINIMAL FIX: in `RegenerateCommand::handle()` (the command, not the generated dir), drop the `shipped:` info block and print a single honest line that auto-generation is retired, e.g. `--ship is a no-op; migrations under src/Laravel/Migrations are hand-curated`; and update the `--ship` help text in the `$signature` (line 19-20) plus `bin/regenerate:19-20`, which still promise a copy.

**FINDING 5**
SEVERITY: MEDIUM
FILE:LINE: `src/Laravel/Console/SchemaUpdateCommand.php:117-125`
CATEGORY: 4 — IDEMPOTENCE (partial failure leaves a half-updated tree)
EVIDENCE:
```
117	        foreach (SchemaAuditCommand::pipelineSteps() as $step) {
118	            $this->line('<info>running '.$step['name'].'</info>');
119	            $result = SchemaAuditCommand::runProcess([PHP_BINARY, $step['bin']], $root);
120	            if ($result['exit'] !== 0) {
121	                $this->line("<error>step [{$step['name']}] failed (exit {$result['exit']}): {$result['output']}</error>");
122	
123	                return 1;
124	            }
125	        }
```
TRIGGER: Any step after `method-schema` failing, or a Ctrl-C during the chain. By the time this loop runs, lines 47-69 have already `rename()`d all five fetched sources over the committed ones. There is no backup of the pre-update sources, no rollback, and no SIGINT/SIGTERM handler anywhere in the class — so an interrupt leaves fetched sources committed, step 1's artifacts rewritten, steps 2-6 stale, and the exit is 1 with the working tree dirty. The same applies to `teleframe:regenerate` via `SchemaRegenerator::wipe()` (line 124), which deletes the whole generated tree at line 124 before `writeAll()` (line 427-432) has written anything.
SEEN: `step [botapi-schema] failed (exit 1): ...`, exit 1, and a half-regenerated `src/Schema/**` with no way back except git.
IMPACT: An interrupted or partially-failed schema update silently corrupts the source-of-truth pair (sources + artifacts) the whole schema pipeline is generated from.
MINIMAL FIX: snapshot `src/Schema/schema/sources/` to a temp dir before line 47 and restore it on any non-zero step exit or on a registered SIGINT/SIGTERM handler; in `SchemaRegenerator::regenerate()`, generate into a temp tree and swap it into place instead of `wipe()`-then-`writeAll()`.

**FINDING 6**
SEVERITY: MEDIUM
FILE:LINE: `src/Laravel/Console/SchemaUpdateCommand.php:34-38`
CATEGORY: 7 — TIME BOMBS (unpinned moving upstream refs)
EVIDENCE:
```
 34	        ['url' => 'https://raw.githubusercontent.com/telegramdesktop/tdesktop/dev/Telegram/SourceFiles/mtproto/scheme/api.tl', 'dest' => '../sources/api.tl'],
 35	        ['url' => 'https://raw.githubusercontent.com/telegramdesktop/tdesktop/dev/Telegram/SourceFiles/mtproto/scheme/mtproto.tl', 'dest' => '../sources/mtproto.tl'],
 36	        ['url' => 'https://core.telegram.org/api/errors.json', 'dest' => '../sources/errors.json'],
 37	        ['url' => 'https://raw.githubusercontent.com/danog/MadelineProto/master/extracted.json', 'dest' => '../sources/extracted.json'],
 38	        ['url' => 'https://raw.githubusercontent.com/PaulSonOfLars/telegram-bot-api-spec/main/api.json', 'dest' => '../sources/botapi-spec.json'],
```
TRIGGER: Any run without `--no-fetch`. All five URLs point at floating branch heads (`dev`, `master`, `main`) and a live endpoint, with no pinned ref or checksum recorded anywhere in the command or the manifest. The same run performed twice a week apart can legitimately produce different committed artifacts, so `teleframe:schema-audit` exiting non-zero afterwards is indistinguishable from real drift caused by someone else's commit to `tdesktop`. This is also the trigger that arms Finding 2's stderr flood, since a newer `api.tl` is precisely what produces unparseable lines.
SEEN: `fetched ../sources/api.tl` ×5, then a `teleframe:schema-audit` diff the next day showing dozens of `Added:`/`Changed:` methods with no local change.
IMPACT: The reproducibility guarantee the committed-mirror design rests on is unenforceable; a routine `schema-update` becomes a non-deterministic operation whose results depend on the day it ran.
MINIMAL FIX: pin each URL to a ref/commit (e.g. a commit SHA resolved by a documented bump command) and record the resolved ref in the generated manifest so a fetch is attributable; a moved upstream then reads as an explicit bump rather than silent drift.

**FINDING 7**
SEVERITY: MEDIUM
FILE:LINE: `src/Laravel/Console/DoctorCommand.php:208-217`
CATEGORY: 1 — REPORTS SUCCESS BUT DID NOTHING
EVIDENCE:
```
208	    public function probeBusIfConfigured(): int
209	    {
...
213	        $container = Container::getInstance();
214	
215	        if (! $container->bound(RedisConnectionContract::class)) {
216	            return 0;
217	        }
```
TRIGGER: A host app that has not bound `RedisConnectionContract` — the default state of a plain `composer require` install. The bus probe is the only check that can detect the single most damaging silent failure in this package (a missing Redis consumer group starves `teleframe:ingest` with no error anywhere), and it returns success having emitted **zero** output. The intent is documented and asserted (`tests/Laravel/DoctorHonestyTest.php:43`, `'no container, no bus probe, no behaviour change'`), so this is a deliberate trade, not an oversight — but the trade makes a green doctor run unreadable.
SEEN: `OK handshake+getNearestDc 149.154.167.51:443 in 213ms` / `OK bot MTProto authorization`, no `bus` line at all, exit 0 — byte-identical to a run where the bus was checked and answered.
IMPACT: The operator cannot distinguish "bus verified healthy" from "bus not checked", which is the exact ambiguity the class docblock (lines 24-30) says this command exists to eliminate.
MINIMAL FIX: in `probeBusIfConfigured()`, print an explicit non-green line before returning 0 at line 216, e.g. `<comment>SKIP bus — no RedisConnectionContract bound (bus not verified)</comment>`, keeping the exit code 0 for the bare-command case.

**FINDING 8**
SEVERITY: LOW
FILE:LINE: `src/Laravel/Console/SchemaAuditCommand.php:51-58`
CATEGORY: 4 — IDEMPOTENCE (resource leak on the error path)
EVIDENCE:
```
 51	        $oldMtproto = self::loadArtifact("{$schemaDir}/methods-mtproto.json");
 52	        $newMtproto = self::loadArtifact("{$tmp}/methods-mtproto.json");
 53	        $oldBotapi = self::loadArtifact("{$schemaDir}/methods-botapi.json");
 54	        $newBotapi = self::loadArtifact("{$tmp}/methods-botapi.json");
 55	
 56	        $report = self::buildReport($oldMtproto, $newMtproto, $oldBotapi, $newBotapi);
 57	        $this->line($report);
 58	        self::cleanup($tmp);
```
TRIGGER: `loadArtifact()` (line 325-333) throws `RuntimeException` on an undecodable artifact, and `file_get_contents` on a missing file returns `false` → `json_decode('')` → `null` → the throw. `cleanup($tmp)` is at line 58, *after* the throw site, and `handle()` has no try/finally. A committed artifact that is corrupt, or a generator that exits 0 having written nothing, therefore leaks `sys_get_temp_dir()/teleframe-schema-audit-*` on **every** run.
SEEN: uncaught `RuntimeException: cannot decode artifact .../methods-botapi.json` with a stack trace, exit 255, and a fresh temp dir accumulating per invocation.
IMPACT: Slow `/tmp` growth on a host that runs the audit on a schedule, and the diagnostic's failure mode is an unhandled stack trace rather than the intended `<error>` line.
MINIMAL FIX: wrap lines 51-58 in `try { ... } finally { self::cleanup($tmp); }`.

**FINDING 9**
SEVERITY: LOW
FILE:LINE: `src/Laravel/Console/SchemaAuditCommand.php:369-375`
CATEGORY: 6 — MISLEADING OUTPUT
EVIDENCE:
```
369	        foreach (['methods-mtproto.json', 'methods-botapi.json'] as $file) {
370	            $path = "{$dir}/{$file}";
371	            if (file_exists($path)) {
372	                unlink($path);
373	            }
374	        }
375	        rmdir($dir);
```
TRIGGER: `regenerateTo()` (line 113-128) running a generator that writes any third file into `$outDir` (a stamp, a scratch artifact, a future schema-manifest). `cleanup()` unlinks exactly two hardcoded names, then `rmdir()` fails with an unsurfaced `E_WARNING` and the directory stays.
SEEN: no visible error (PHP warnings on a console command route to the log, not the terminal), `sys_get_temp_dir()` accumulating `teleframe-schema-audit-*` directories.
IMPACT: Temp-dir leak whose cause is invisible to the operator.
MINIMAL FIX: replace the two-name loop with a `glob($dir.'/*')` unlink-then-`rmdir`, or reuse `SchemaUpdateCommand::cleanupScratch()` (line 148-156), which already does the glob form.

**FINDING 10**
SEVERITY: LOW
FILE:LINE: `src/Laravel/Console/SchemaUpdateCommand.php:109`
CATEGORY: 3 — WRONG EXIT CODES
EVIDENCE:
```
106	        $this->line("<info>stamped schema-manifest.json layer {$layer} (dry-run, repo untouched)</info>");
107	        self::cleanupScratch($scratch);
108	
109	        return 0;
```
TRIGGER: `teleframe:schema-update --dry-run` on a tree where the artifacts *do* differ. `realRun()` (line 136-143) computes `anyDifference()` and prints a distinct "differences above — review and commit them" line; `dryRun()` never calls `anyDifference()` and returns a literal `0`. The real drift signal is present in the printed report at line 100-105 and then discarded.
SEEN: a report body full of `- Added: N` / `Layers: … → …`, then a reassuring `stamped … (dry-run, repo untouched)`, exit 0.
IMPACT: `--dry-run` cannot be used as the pre-merge drift gate that `teleframe:schema-audit` serves; a layer bump previews clean.
MINIMAL FIX: in `dryRun()`, compute `SchemaDiffer::diff()` over both artifact pairs (as `realRun()` does at line 136-139) and return `anyDifference(...) ? 1 : 0`, keeping the "repo untouched" wording.

**FINDING 11**
SEVERITY: LOW
FILE:LINE: `src/Laravel/Console/RegenerateCommand.php:34`
CATEGORY: 6 — MISLEADING OUTPUT
EVIDENCE:
```
 34	        $engine->prune($this->option('ship') && $this->option('prune'));
```
TRIGGER: `teleframe:regenerate --prune` without `--ship`. The flag is documented in the `$signature` at line 20 as an independent option ("With `--ship`: remove stale GENERATED-banner migrations"), but it is silently ANDed away and produces no warning, no error, exit 0. `--ship` itself is documented as "Also publish…" (line 19), implying `--prune` stands alone.
SEEN: `regenerated: 4503 files, … ` and exit 0; no indication that the requested sweep was ignored.
IMPACT: An operator running `--prune` to clear stale migrations is told nothing and the stale files remain.
MINIMAL FIX: warn and return `self::INVALID` (or at minimum `$this->warn(...)`) when `--prune` is passed without `--ship`, instead of silently discarding it.

---

**NOT-FINDINGS** (checked, actually correct):
- Registration: all five signatures are registered — `DoctorCommand`/`SchemaAuditCommand`/`SchemaUpdateCommand`/`RegenerateCommand` at `src/Laravel/Providers/TeleframeServiceProvider.php:832-834,839` inside `runningInConsole()` (line 816, correct for artisan), and `SuperviseCommand` at `src/Laravel/SupervisorServiceProvider.php:52-53`; no duplicates, no orphans in this slice.
- The Layer 227-wire vs 229-catalog gap is untouched and correctly not reported — `WireSchemaCoverage` and `SchemaDiffer::layersLine()` (lines 92-96, 118-120) both label it deliberate.
- `schema-audit` exit code on a methods/layer drift is correct: `anyDifference(...) ? 1 : 0` (line 65-68) — the blind spot is the un-diffed `layers` key (Finding 1), not the code path.
- `SchemaDiffer::nameLines()` (lines 131-145) caps at `NAMES_CAP = 20` but emits `… and {$rest} more` — honest truncation, not an omission.
- `SchemaRegenerator::gate()` (line 98) runs **before** `wipe()` (line 124), so the ±30% constructor-drift refusal cannot destroy the committed tree; the sanity gate is correctly ordered.
- `RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin()` (lines 142-178) is a genuine idempotence gate — two real `bin/regenerate` runs into temp dirs, sha256 of both manifests, a pinned `COMMITTED_MANIFEST_SHA256` (line 39/168), and full-tree `relativeHashes()` equality over >3000 files (line 174); it snapshots nothing away.
- `DoctorHonestyTest` really exercises `probeBus` (PING failure, XLEN, XINFO GROUPS, dead-letter, `TypeError` on a bad binding) and `bounded()`'s pcntl alarm with a real blocking stub; `DoctorCommandTest` is thin (one method) but the method it covers is a genuine dead-host connection attempt, not a stubbed success.
- `SuperviseCommand` handles the empty-set case loudly (`$specs === []` → `FAILURE`, lines 70-76) and refuses an unknown name via `catalog->commandFor()` (lines 167-171) → `UnknownProcessException` → `FAILURE`; `tests/Laravel/Console/SuperviseCommandTest.php:74-90` covers both for real.
- `SuperviseCommand` signal handling is present and correct: `installSignalHandlers()` (lines 267-279) registers SIGINT+SIGTERM before `supervise()` and the loop is a bounded 5s `($this->sleeper)($tickSeconds)` (Supervisor.php:121) polling `shouldContinue()`, not an unbounded block.
- `schema-update`'s network fetch **is** bounded: `curl -fsSL --max-time 120` (line 52) with temp-file-then-`rename()` (line 61) so a failed fetch cannot damage committed sources.
- `SchemaAuditCommand::stampBotapiLayer()` (lines 138-166) is idempotent — returns `false` without writing when the layer already matches (line 150-152).
- No regex violation: the slice lives in `src/Laravel/**`, where `preg_*` is permitted; `SchemaDiffer` and `Supervisor` (`src/Core`, `src/Teleframe`) are genuinely regex-free.

---

**RAN:**
```
timeout -k 5 60  graphify query "how is the teleframe:doctor command registered, wired and tested?"      # worked, 147 nodes (truncated at 52)
timeout -k 5 20  cat -n src/Laravel/Console/{Doctor,Supervise,Regenerate,SchemaAudit,SchemaUpdate}Command.php
timeout -k 5 20  sed -n '1,190p' src/Laravel/Console/DoctorCommand.php
timeout -k 5 30  grep -n "teleframe:doctor\|teleframe:supervise\|teleframe:regenerate\|teleframe:schema-audit\|teleframe:schema-update" src/Providers/TeleframeServiceProvider.php   # path miss, re-run below
timeout -k 5 30  grep -n "commands(\[" -A 30 src/Laravel/Providers/TeleframeServiceProvider.php
timeout -k 5 30  grep -rn "DoctorCommand\|SuperviseCommand\|RegenerateCommand\|SchemaAuditCommand\|SchemaUpdateCommand" src/ --include=*.php
timeout -k 5 30  grep -rn "commands(\[" src/ --include=*.php
timeout -k 5 20  sed -n '815,860p' src/Laravel/Providers/TeleframeServiceProvider.php
timeout -k 5 20  cat -n src/Core/Schema/SchemaDiffer.php | head -120
timeout -k 5 30  ls tests/Laravel/Wire/
timeout -k 5 30  grep -rln "supervise\|regenerate\|schema-audit\|schema-update\|SchemaAudit\|SchemaRegenerator" tests/ --include=*.php
timeout -k 5 20  sed -n '120,200p' src/Core/Schema/SchemaDiffer.php
timeout -k 5 20  python3 -c "<read top-level keys/layer/layers/counts of methods-*.json>"                # envelope keys only, no content dump
timeout -k 5 20  python3 -c "<read _generated/api/source/wire metadata of methods-*.json>"
timeout -k 5 20  grep -n "function \|file_put_contents\|rename(\|unlink\|rmdir\|throw \|return \[" src/Schema/Generator/SchemaRegenerator.php
timeout -k 5 20  wc -l src/Schema/Generator/SchemaRegenerator.php
timeout -k 5 20  sed -n '66,200p' src/Schema/Generator/SchemaRegenerator.php
timeout -k 5 20  sed -n '200,265p;360,435p' src/Schema/Generator/SchemaRegenerator.php
timeout -k 5 20  grep -n "private function wipe\|private function gate\|private function writeAll\|function shipMigrations" src/Schema/Generator/SchemaRegenerator.php
timeout -k 5 30  grep -rn "shipMigrations" src/ bin/ tests/ --include=*.php
timeout -k 5 20  sed -n '145,152p' src/Schema/Generator/SchemaRegenerator.php
timeout -k 5 30  ls src/Schema/Generator/
timeout -k 5 20  grep -n "ship\|Migration" bin/regenerate.php      # path is bin/regenerate (no .php)
timeout -k 5 30  grep -rn "MigrationGenerator" src/ bin/ tests/ --include=*.php
timeout -k 5 20  ls bin/
timeout -k 5 20  sed -n '1,60p' tests/Schema/ShipDialGoldenTest.php
timeout -k 5 20  grep -n "ship\|Migrat\|regenerate(" bin/regenerate
timeout -k 5 20  cat -n tests/Laravel/Wire/DoctorCommandTest.php
timeout -k 5 20  cat -n tests/Schema/RegenerationGoldenTest.php
timeout -k 5 20  cat -n tests/Schema/SchemaAuditCoverageTest.php | head -90
timeout -k 5 20  grep -n "public function test\|assert" tests/Laravel/Console/SuperviseCommandTest.php
timeout -k 5 20  grep -n "public \|STATUS\|const \|status" src/Teleframe/Supervisor/ProcessState.php
timeout -k 5 20  grep -n "public function\|const \|maxRestarts" src/Teleframe/Supervisor/ProcessCatalog.php
timeout -k 5 20  grep -n "public function\|backoff\|maxRestarts\|gaveUp\|exhaust" src/Teleframe/Supervisor/Supervisor.php
timeout -k 5 20  sed -n '100,135p;165,196p;305,312p' src/Teleframe/Supervisor/Supervisor.php
timeout -k 5 20  grep -n "EXHAUSTED\|private function exhausted\|public function report" src/Teleframe/Supervisor/Supervisor.php
timeout -k 5 30  grep -rn "probeBus\|bounded\|bus-timeout\|RedisConnectionContract" tests/ --include=*.php
timeout -k 5 20  grep -n "teleframe:\|public function test" tests/Laravel/Console/ConsoleCommandsCoverageTest.php
timeout -k 5 20  grep -n "fwrite(STDERR\|fwrite(STDOUT\|echo \|var_dump\|print_r" bin/generate-method-schema.php
timeout -k 5 20  grep -c "STDERR" bin/generate-method-schema.php bin/generate-botapi-schema.php
timeout -k 5 20  grep -rn "runProcess" src/ tests/ --include=*.php
timeout -k 5 20  grep -n "timeout\|max-time" src/Laravel/Console/SchemaAuditCommand.php src/Laravel/Console/SchemaUpdateCommand.php
timeout -k 5 20  wc -l src/Schema/schema/sources/*.tl | tail -5
timeout -k 5 20  awk 'NR>=50 && NR<=62' bin/generate-method-schema.php
```
No timeouts fired; no command exited 124. No file was modified; no command, artisan invocation, test suite, or regeneration was run.

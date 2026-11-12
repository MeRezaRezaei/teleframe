You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: **ingest, supervisor, backfill, daemon internals, and account lifecycle** — `src/Teleframe/Ingest/**`, `src/Teleframe/Supervisor/**`, `src/Teleframe/Backfill/**`, `src/Teleframe/Daemon/**`, `src/Teleframe/AccountLifecycle/**`. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (ingest+mirror, supervisor/ops, backfill, daemon+account lifecycle) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -10` and read those commit messages in full. Already fixed there, do NOT re-report: the daemon drains the bus every rotation; `IngestConsumer::ensureGroup()` creates the consumer group; the strikes hash no longer grows per success; the stream is bounded by `MAXLEN`; `xpending`/`xautoclaim`/`xrange`/`xdel`/`hdel` exist on the real adapter; `teleframe:routing` exists; the daemon has a default session resolver via `bindIf`; **the consumer name is now per-instance (frozen base + host + pid + static counter), because a shared name let two workers reprocess each other's unacked tail and let XAUTOCLAIM rob a merely-slow worker.**

**ONE KNOWN CORRECT FINDING — do not re-report, but DO extend it:** the backfill cursor is advanced only AFTER `$onBatch` returns, so a crash re-fetches a page rather than skipping it — that path is correct. Hot reload's `psubscribe` REFUSES loudly because predis offers no non-blocking read — deliberate, documented. Do not re-report either.

**THEN AUDIT:** what would make a first real host's data pipeline silently lose an update, double-write one, or wedge — under real volume and a real fleet?
- **UPDATE LOSS.** The pipeline is at-least-once. Find every path where an entry can be ACKED without being durably stored, or stored without being acked in a way that wedges the group. The strike ledger caps at 3 attempts then dead-letters — is the dead-letter ENTRY itself complete enough to replay, or does it carry only a reason? **Can a dead-lettered update be recovered by an operator AT ALL, and does a command exist that does it?** That is the key question.
- **DOUBLE-WRITE, now that names are unique.** With per-instance names, is `UpdateStored` fired EXACTLY ONCE per stored update? Can it double-fire on a redelivery, and does that break listeners that are not idempotent (Centrifugo publish, TStore write, Passport link)?
- **THE SUPERVISOR / OPS READ MODEL.** `src/Teleframe/Supervisor/**` + `OpsReadModel` + `SuperviseCommand`. Does the ops page compute anything that can be WRONG rather than merely unavailable? Does it do unbounded work (HGETALL of a large hash, SCAN over all keys) on every page load, at real volume?
- **BACKFILL, beyond the cursor.** Beyond the ordering (which is correct): is the fetch QUEUE durable across a restart, or does an interrupted run lose its queued peers? Is the attempt ledger bounded? Does a throttled peer get moved to the back correctly, or can it starve?
- **ACCOUNT LIFECYCLE.** `AccountLifecycleObserver` + the daemon's re-seat. Can an account be double-seated, or seated after removal, in a race? Is the lifecycle event dispatched exactly once?
- **TIME-DEPENDENT TESTS:** any test fixture pinning ABSOLUTE dates/times that will decay. A real one was just found in `tests/Backup/`.
- **DEAD**: a class, method, or cursor field nothing reads. `grep` for callers.
- FAKE-GREEN: a test proving a pipeline step against an in-memory double and therefore proving nothing about a real fleet.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm by READING the code. PROVE every finding by quoting the line and naming the concrete sequence that triggers it. If a suspected bug turns out NOT to exist when you read the call site, SAY SO — a false positive avoided is a real result.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex in those trees; `src/Laravel/**` may use regex. Session strings and credentials are SECRETS: never print a real value, never read a `.env` value. **Redis wire keys are FROZEN and must never be renamed**: stream `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, `tg:bus:strikes`, the reload channel — read them from `StreamSchema`, never hardcode. Do NOT run the full suite or `composer verify`; never start Redis, docker, or any background process; static audit only, one focused test only with `timeout -k 5 120 vendor/bin/phpunit <single-file>`. **NEVER hand-edit or propose editing a file carrying an `@generated` marker.** EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (silent update loss, double-write, or a recovery gap: `file:line`, exact mechanism, the concrete triggering sequence, minimal fix) / `HIGH` / `TIME BOMBS` / `DEAD` / `FAKE-GREEN` / `FALSE POSITIVES AVOIDED` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT at real volume. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start with the mandatory first step.

Recent commits read. Now dispatching 4 L2 audit subagents in parallel (one message), then I'll consolidate.

Found a strong lead. Verifying the routed-path exception path and the DL replay caller.

Two strong leads. Confirming both.

`llen` is type-dispatching — false positive avoided. Now verifying the DL replay operator surface.

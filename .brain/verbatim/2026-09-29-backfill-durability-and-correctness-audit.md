READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto package). You are an L2 audit subagent. You MUST NOT write or edit ANY file, must not run `git add/commit/push/checkout/stash`, must not run the full test suite or `composer verify`, must not start redis/docker/background processes. Other agents are editing this tree concurrently. Every command gets a real timeout, e.g. `timeout -k 5 30 <cmd>`.

YOUR SLICE (do not wander outside it): `src/Teleframe/Backfill/**` (BackfillWorker, FetchQueue, CursorStoreContract, EloquentCursorStore, MemoryCursorStore, DialogDiscovery), `src/Laravel/Console/BackfillCommand.php`, the backfill migrations under `src/Laravel/Migrations/`, the Laravel service-provider wiring for the backfill public bind keys, and the matching tests.

ALREADY FIXED / ALREADY-KNOWN CORRECT — do not re-report:
- The daemon drains the bus every rotation; IngestConsumer::ensureGroup() creates the consumer group; the strikes hash no longer grows per success; the stream is bounded by MAXLEN; the consumer name is per-instance; teleframe:routing exists; the daemon has a default session resolver via bindIf.
- KNOWN CORRECT: the backfill cursor is advanced only AFTER `$onBatch` returns, so a crash re-fetches a page rather than skipping it. Do not re-report the ordering — it is correct.
- The attempt ledger for BUS strikes is separate from backfill; don't conflate them.

THE QUESTIONS THAT MATTER (answer each with quoted code + concrete triggering sequence):
1. FETCH-QUEUE DURABILITY. Read `FetchQueue` precisely. Is the queue of peers-to-fetch durable across a restart, or is it in-memory only (constructed fresh per run)? If in-memory: name the exact consequence — how many peers does a host lose on an interrupted or restarted run, and does the run resume from the cursor or restart the peer list from scratch (and what does that cost — a re-walk of every peer, hitting Telegram's flood-wait limits)? Where does it live: a Redis list, a DB table, an array? If it is a Redis/DB structure, is it ever trimmed, and can it grow without bound across runs?
2. THROTTLE / FAIRNESS. When a peer is rate-limited (FLOOD_WAIT) or errors: is it moved to the BACK of the queue correctly, retried in place (so it blocks everything behind it), dropped, or starved? A peer that always errors — can it spin forever and either starve itself or monopolise the worker? Is there backoff, and is backoff exponential or a fixed sleep? Does a permanently-failing peer block progress for the good peers behind it? Quote the enqueue/requeue call site.
3. LEDGER BOUNDNESS. Is there an attempt/failure ledger for backfill (per peer, per account)? If so: is it bounded — a TTL, a cap, a delete-on-success? If unbounded it is a slow memory/row leak on a real fleet. If it is a Redis hash, is there a sweep (grep the store maintenance schedule) and is `tg:bus:strikes` the same structure or a different one?
4. CURSOR CORRECTNESS (beyond ordering, which is already known correct). Read both `EloquentCursorStore` and `MemoryCursorStore`. Do they agree? Is a value silently lost on a cast, a zero, a null-vs-absent conflation, an int overflow, a string-vs-int mismatch between the two implementations (so a host in tests behaves differently from a host in production)? Does the Eloquent store write atomically (an upsert that can't tear) or read-then-write? Can two workers on one account interleave cursors so one moves the watermark BACKWARDS (a lost-update on the cursor row itself)?
5. DIALOG DISCOVERY. Does `DialogDiscovery` respect Telegram's flood limits, and does it re-walk the whole dialog set on every run, or resume? Is there a cap that silently truncates the peer list at real volume (a host with 10k dialogs silently fetching 500)?
6. DEAD CODE: grep for callers of every public method of every class in the slice, and every column of the backfill cursors table. A cursor column, a method, or a config key nothing reads is a finding.
7. TIME BOMBS: any test fixture pinning ABSOLUTE dates/timestamps that will decay with the wall clock (a real one was just found in tests/Backup — relative ages are the correct pattern). Also look for hardcoded sleeps asserting backoff/timing.
8. FAKE-GREEN: a test that proves a backfill step against `MemoryCursorStore` or an in-memory queue and therefore proves nothing about a real Postgres/Redis-backed deployment. Name the double and say exactly what it cannot catch.

HARD CONSTRAINTS (absolute): `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there. `src/Laravel/**` may use regex. Session strings/credentials are SECRETS — never print a real value, never read a .env value. Redis wire keys are FROZEN and must NEVER be renamed: stream `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, `tg:bus:strikes`, the reload channel — read them from `StreamSchema` constants, never hardcode. NEVER hand-edit or propose editing a file carrying an `@generated` marker. You may run AT MOST ONE focused test file, with `timeout -k 5 120 vendor/bin/phpunit <single-file>`.

METHOD: prefer `graphify query "<question>"` for a scoped subgraph, then CONFIRM by reading the actual code. PROVE every finding by quoting `file:line` and naming the concrete sequence that triggers it. If a suspected bug turns out NOT to exist when you read the call site, SAY SO — a false positive avoided is a real result. Do not manufacture findings.

RETURN (terse, no praise): sections `CRITICAL` (lost work, a wedged fleet, silent truncation, or a recovery gap — file:line, exact mechanism, concrete triggering sequence, minimal fix), `HIGH`, `TIME BOMBS`, `DEAD`, `FAKE-GREEN`, `FALSE POSITIVES AVOIDED`. Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT at real volume. If you find nothing critical, say so plainly.

---
OPERATING DOCTRINE you inherit (absolute):
LAW 1: parallel-shaped work runs as nested parallel subagents; you MAY spawn your own L2+ children (depth ≤ 5) for independent sub-slices. Collision analysis before dispatch.
LAW 2: long-running work belongs in GitLab CI via `glab`, never a blocking terminal. (N/A here — read-only audit.)
LAW 3: every command carries a real timeout; exit 124 is a NAMED failure you report, never a silent retry.
LAW 5: never ask what you can find and print — read the code and decide yourself.
LAW 7: you are L2. You do EXACTLY the narrow thing asked. You must NOT re-plan, widen scope, or spawn further work unless told you may (you are told you may). You must NOT execute fixes — this is read-only.
Child level: if you dispatch, your children are L3 and owe exactly the narrow slice you name; they must not re-plan or widen.
LAW 8: if you spawn subagents, use codeg's `delegate_to_agent` only.

I'll start by locating and reading the slice.

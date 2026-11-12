L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. You own ONE decision cluster: **the Ingest/Bus data-integrity cluster**.

FIRST read the finding you must decide: `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, sections "LANE 2: Ingest+Bus (f3b4e2dd)" and "LANE: Concurrency & atomicity (a6046019)". Findings C1 (XPENDING slot / reclaim dead), H3 (UpdateIngestor updateOrInsert TOC-TOU on 9 sites), H2 (UpdateStored re-fires on redelivery), H10 (strike() 3-round-trip RMW), plus the wave-5 adapter findings (xadd MAXLEN dropped, xautoclaim `COUNT COUNT`, xgroup MKSTREAM lost, four phpredis TypeErrors) and the `ArrayRedis` double that hides all three.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB or open a network connection. READ-ONLY. Only read + bounded probes in /tmp. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure to report.

YOUR DELIVERABLE — an OPTIONS BRIEF, not an implementation:
For EACH finding in your cluster, produce:
1. **The options.** At least 2 real alternatives per finding, including the status quo, and each written as a one-line concrete change (file + what changes), not a vague direction.
2. **Feasibility VERIFIED against the actual code and framework version** — do not assume an API exists. This repo is `laravel/framework ^13.0` (13.31.0). If you propose `DB::afterCommit`, `ShouldHandleEventsAfterCommit`, `Cache::lock`, Redis Lua, or a Laravel `upsert()`, PROVE it exists in this version's vendor source and quote the file. An option built on an API that does not exist is worthless.
3. **What each option costs.** Lines touched, files touched, whether it needs a data migration, whether it needs a coordinated deploy (i.e. does old code break if this lands alone?), and what the failure mode is if it lands half-done.
4. **What each option makes WORSE.** Every option has a downside; name it. An options brief that only lists upsides is not a brief.
5. **Your recommendation, with the reasoning that makes it reversible.** If the recommendation is wrong, what early signal would reveal it? ("If update latency rises above X, the H2 fix is wrong.")
6. **The interaction map.** These findings interact: fixing reclaim (C1) without fixing the adapter's `COUNT COUNT` changes a no-op into an exception; fixing H2 (re-fire) depends on whether H10's strike counter is trustworthy; fixing H3 (TOC-TOU) may be unnecessary if H2 is fixed. State explicitly which fixes MUST land together and which are independent.

SPECIFIC QUESTIONS YOU MUST ANSWER WITH EVIDENCE:
- For B2 (standalone updates collide on key `(account_id,0,0)`): what SHOULD that key be? Enumerate the real Telegram update types that arrive standalone (no `seq`/`position` in the payload — e.g. `updateUserTyping`, `updateChatUser`, `updateUserStatus`) and state what a correct, collision-free, deterministic key looks like for each. Check `updates.difference`'s declared fields in `src/Schema/schema/sources/api_full.tl` (layer 227) — does it carry `seq`/`pts`/`date`? What is available for a standalone update? Consider: does a deterministic hash of the payload work, or does it need a monotonic sequence? What breaks if the same update legitimately arrives twice?
- For H2: the codebase says "a converged re-delivery is an UPDATE that `inserted` counts all the same" (`MirrorFactWriter.php:592-594`). Is there any signal that DISTINGUISHES "row was actually created" from "row was already there"? Check whether the schema's upsert can report it (Postgres `xmax = 0`, MySQL `ROW_COUNT()` semantics), and whether the engine currently supports more than one driver. If no portable signal exists, say so and price the alternatives (idempotent handlers, a dedup table, a delivery-id).
- For the adapter bugs: is the cheapest correct fix to hand-build the argv correctly, or to delegate to predis' command objects (`$client->executeCommand(new XADD(...))`)? Find whether `predis`'s command classes are constructible with the right argument objects and quote it. What is the risk of dropping phpredis support entirely (is it in composer.json require, suggest, or neither)?
- For `ArrayRedis`: what is the minimum change that makes it honest without requiring a live Redis in CI? Could it delegate to predis' command classes while keeping an in-memory transport? Quantify how many of the 15 recorded divergences that would fix.

RETURN: an options brief, one section per finding, in the 6-point format above, plus a one-page "recommended sequence" at the end. Where you are uncertain, say UNCERTAIN and name the specific thing you could not verify. Never invent an API.

I'll start by reading the finding ledger and orienting in the repo.

Now I'll read the core files myself while dispatching parallel read-only verification agents for the vendor facts.

Four verification lanes dispatched. While they run, I'll read the core files myself.

Now the ArrayRedis double and the UpdateIngestor key sites.

Excellent. Note one correction to my brief's assumption: `ShouldHandleEventsAfterCommit` lives at `Illuminate\Contracts\Events\`, not `Contracts\Database\Events\`. Let me collect the others.

I have all the evidence. Writing the brief.

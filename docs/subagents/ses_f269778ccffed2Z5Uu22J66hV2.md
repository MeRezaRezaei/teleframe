# Subagent report `ses_f269778ccffed2Z5Uu22J66hV2`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f13c47ffe4L3KXPk1I0R5Lk`
- title: Extraction round 2 (@general subagent)
- started: 2026-09-25T16:31:41Z
- messages: 60
- tokens in/out/reasoning: 94941/6555/27594

---

## THE NEXT GOAL

**Cycle 17 — make the full account history actually completable: durable per-peer backfill cursor + dead-letter ledger so `--full` survives restarts and reaches message id 1.**

Verbatim (quoted, never paraphrased), `docs/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md:63` (also `docs/verbatim.md:2215`, six consecutive re-sends on 2026-09-16 and again as the 2026-09-17 day entry):

> "it should be able to fetch the state of update and at first work it must make sure to have all updates from number on to the current inserted into database since the work is not only about what happens from now on but all the account history is needed so its only a matter of asking mtproto to make a full chunck for al updatse from number one until now i dont know if its posible or not but i do know **i need the full acount hsitory in my database to let me work with it**"

## SUCCESS CRITERIA (the verbatim's own terms)

- "all updates from number one until now inserted into database" — the crawl actually terminates at id 1 for every dialog, not just for accounts small enough to fit one uninterrupted process.
- "it should be able to fetch the state of update" first — `--state` stays and runs before the crawl.
- Re-running the command resumes, it does not restart: no page is fetched twice across invocations (the ingest key already makes re-fetch harmless for rows, but the *requests* are the scarce resource).
- Flood waits, crashes and restarts do not lose progress; a peer that exhausts its attempts lands in a **durable** dead-letter, not a per-invocation array.

## VERIFIED CODE GAP (not already done)

The half that exists is real — `5d094bd4 feat(backfill): full account history — dialog discovery + whole-update ingest` — but the **durability half does not exist anywhere**:

1. `src/Laravel/Console/BackfillCommand.php:153-154` — `/** @var array<string, int> $cursors peer => resume offset_id */ $cursors = [];` — the cursor map is a **local variable of one invocation**.
2. `src/Laravel/Console/BackfillCommand.php:177` — `$start = $cursors[$peer] ?? 0;` — every peer restarts at offset **0** on every run; `:191` writes the new cursor into the same local array.
3. `src/Laravel/Console/BackfillCommand.php:141` — `$queue = new FetchQueue;` — a **fresh** queue per run, so `FetchQueue::$attempts` / `$dead` (`src/Teleframe/Backfill/FetchQueue.php:22-25`, `:113-133`) are thrown away; the "5 attempts across runs" contract in `docs/bus.md:199` is **not** what the code does.
4. `src/Laravel/Console/BackfillCommand.php:52-58` — the signature has **no** offset/resume input; there is no way to hand a cursor back in even manually.
5. `docs/bus.md:203-207` states the gap in the project's own words: *"the offset cursor and queue state are NOT persisted — re-run resumes manually from the reported `offset_id`"*.
6. `ls src/Laravel/Migrations/` = 26 migrations, **zero** containing `backfill`/`cursor` (`rg -c backfill src/Laravel/Migrations/*.php` → no hits). No model, no table, no contract — compare the shipped precedent `src/Teleframe/Store/Backup/BackupRunIndexContract.php:19` with its Eloquent + Memory pair.
7. The command's own comment admits a flood wait is routine: `BackfillCommand.php:290` — *"Telegram throttles a big dialogs walk (live-observed FLOOD_WAIT_27 mid-enumeration)"* — so interruption is the normal case, not the edge case, and each interruption today discards the entire crawl.

Not covered by any index entry: `rg "backfill|full history" docs/verbatim-goals.md` returns only incidental mentions inside Cycle 10's "reality it faces" and the fix-wave test list — **no goal, no `[x]`, no `[ ]`**. The coverage ledger's decompositions (`§2c` C1–C8, `§2b` S1–S11, `§2d` H1–H7) contain no backfill chunk either.

## MISSION PLAN

1. **Gap writeup + design** in `docs/superpowers/specs/2026-09-16-backfill-durable-cursor-*.md` — rule the seam first: the ledger shape (`account_id`, `peer_key`, `offset_id`, `attempts`, `status`, `reason`, `last_offset_at`), the `retain-local`-style retention ruling, and the hard constraint that `src/Teleframe/` stays plain-PHP-constructible (standalone-smoke forbids `Illuminate` there) — so the store is an **injected contract** exactly like `BackupRunIndexContract`.
2. **`src/Teleframe/Backfill/CursorStoreContract.php`** + `MemoryCursorStore` (plain arrays, smoke-constructible) + `EloquentCursorStore` in `src/Laravel/Backfill/` against a new `2026_09_16_*_create_tf_backfill_cursors_table.php` — mirroring the Backup Eloquent/Memory pair that already passes both gates.
3. **Wire the command**: load `$cursors` from the store at `:154` instead of `[]`, write through at `:191`, seed `FetchQueue` attempts from stored `attempts` at `:141`, persist `dead`/`complete` transitions, and keep `--state` first. Add `--from-offset=` (or `--resume`) to the signature at `:52-58` so the doc's manual workaround becomes real.
4. **Fail loud, never silent**: an unwritable store must not silently degrade to a fresh crawl (that is today's silent data-loss shape) — loud `RuntimeException` or an explicit `--no-persist` opt-out.
5. **Tests + gates**: `tests/Backfill/CursorStoreTest.php`, extend `tests/Console/BackfillCommandTest.php` with a *two-invocation* resume test (run 1 budget-stops, run 2 must issue `getHistory` at the stored `offset_id`, never 0) and a cross-run dead-letter test (5 attempts across 2 runs ⇒ dead, not reset). Then `composer verify` + `php bin/standalone-smoke.php` green, `src/Teleframe/**` still `preg_*`-free, and `docs/bus.md:203-207` rewritten from "NOT persisted" to the shipped truth.

## NOTE ON WHAT I DID **NOT** PROPOSE

I checked and rejected, with reasons: the GitLab CI goal (Cycle 15, open but blocked on an invalid `glab` token / unconnected MCP — not autonomously implementable); browser E2E (Cycle 8/8a, user-owned by their own words); SEC-3 (owner-gated session revocation + history rewrite); Cycle 12 W2/W3 (`TemporalAppScheduler`, `AppAiBridge` — design-doc waves the ledger twice ruled "NOT new goals"); and FTP/rsync gateways (the user's own "the s3 is good" settles the preference).

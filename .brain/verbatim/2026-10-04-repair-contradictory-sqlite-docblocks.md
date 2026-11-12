You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`, tree CLEAN). You own ONE narrow goal: **repair two self-contradicting or inverted docblocks.** Nothing else. You may nest L2 subagents for narrow checks; they must not edit files you did not assign them.

## Defect 1 — a "correction" whose correction was never made

`src/Schema/Mirror/MirrorFactWriter.php` contains a passage asserting that two comments in the file say SQLite's SQLSTATE "is `HY000` for every error it ever raises", and that this statement is **FALSE**. But **those two comments were never changed.** `grep -n HY000 src/Schema/Mirror/MirrorFactWriter.php` still returns the original wording at lines **254** and **313** (among others at 1060, 1264, 1268, 1287, 1290, 1292).

So the file now contradicts itself: one passage says the claim is false, and further down the file still makes the claim. That is worse than a stale comment.

**Your job — establish the truth by execution, then act.** SQLite is the driver the suite runs on, so measure what SQLite actually reports rather than reasoning about it:
- Run the real connection and trigger a representative error (a `QueryException` from a constraint violation, a missing table, a syntax fault). Record the SQLSTATE each raises.
- `grep -n HY000` the file and read every site that mentions it, so you know the full extent of the contradiction.

Then choose:
- **If the two comments really are false as the new passage claims** → make the correction real: fix the wording at `:254` and `:313` so the file stops asserting what it elsewhere denies. Do not delete the newer passage.
- **If the newer passage is itself wrong** (i.e. SQLite really does report `HY000` broadly) → delete or rewrite the newer passage instead, and say why.

**Whichever way, the file must end up asserting one thing, not two.** A file that says "X is false" and then says X is worse than a comment nobody removed is the defect you are fixing.

## Defect 2 — an inverted claim in a sibling test

`tests/Mirror/BareDiscriminatorColumnTest.php:76-78` says: *"a test that waits for a `QueryException` would pass forever"*. That is **inverted** — a test waiting for an exception that never comes would **fail** forever, which is the opposite of the harm implied.

The same docblock's second claim needs checking too: that SQLite does **not** enforce `NOT NULL`. Measure it — try inserting `''` into an `INTEGER NOT NULL` column and into a `TEXT NOT NULL` column. The suspicion worth testing is that SQLite **does** enforce NOT NULL and that what is actually lax is **type** (an `''` or a loose value landing in an `INTEGER NOT NULL` column succeeds where MySQL would coerce or reject). Establish which, and write down what you measured.

This file is out of scope for the plan that found it; it is yours now because it carries a false claim.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Report exact counts from real output. Longer runs belong in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

## Constraints

Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never weaken an assertion or `markTestSkipped` to get green — you are fixing prose and comments, not behaviour, so no assertion should need to move. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. **A comment carrying an unmeasured number is a defect** — every number you write must come from a command you ran, and say which.

**Line-shift caution:** commits earlier today added large comment blocks inside `MirrorFactWriter.php`, so every pre-existing `file:line` citation into it may be off. Re-grep before you quote or edit one. If you edit a header or a large docblock, re-resolve every citation pointing into that file.

**Files you own:** `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Mirror/BareDiscriminatorColumnTest.php`.

**Do NOT touch:** `docs/decisions.md` (orchestrator's, untracked), `docs/agent-registry.md`, `docs/schema/mirror-relation-graph.md` (generated — `php bin/generate-relation-graph.php`, never hand-edit), `src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorCatalog.php`, `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`, `tests/Schema/Mirror/FabricatedMediaKeyTest.php`, `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` — other lanes own those RIGHT NOW.

## Commit

One commit, **explicit paths, never `git add -A`**. Subject `docs(mirror):`, blank line, body carrying what you measured and which of the two contradicting statements you made true.

## Return

1. What SQLite actually reports — SQLSTATE per error class you triggered, and the NOT NULL / type findings, with the commands.
2. Every `HY000` site in `MirrorFactWriter.php` and which you changed.
3. Which of the two contradictory statements you made true, and why that one.
4. The before/after wording at the two docblocks.
5. Exact gate counts.
6. The commit SHA.
7. Anything else false you found, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by establishing the facts by execution.

Now I'll dispatch two L2 measurement subagents in parallel — one per defect, both read-only with respect to the repo.

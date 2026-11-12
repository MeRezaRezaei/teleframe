You are a CHILD AGENT at level L1. You OWN exactly ONE goal: turn the operator's REST of the verbatim archive into an ordered, check-markable NEXT-GOALS index, subordinate to the main goal already extracted. You may nest subagents (L2/L3) to read the archive in parallel — strongly encouraged, the archive is large. You must NOT change any behaviour and must NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## What already exists — read these FIRST, do not duplicate them
- `.brain/verbatim/2026-10-10-structure-then-remove-generators.md` — the operator's LATEST verbatim. This is the MAIN goal.
- `.brain/missions/2026-10-10-structure-then-remove-generators.md` — the mission extracted from it.
- `.brain/plans/goals-index.md` — the MAIN goal chain, goals `G1`…`G10`, already written with acceptance commands. **Do not modify or renumber these.** They are the spine; your index sits UNDER them.
- `.brain/verbatim-coverage.md` — the coverage ledger for the archive (which sources were salvaged, which were empty). Read it so you know which files actually contain operator words.
- `.brain/verbatim-goals.md` — a 4818-line goals index from a DIFFERENT, READ-ONLY inspection worktree (2026-09-22). **It is not this worktree's index.** Mine it for already-formulated goals, but re-verify every one against the current tree before you list it.

## The archive
`.brain/verbatim/` — roughly 55 dated files from `2026-09-03-teleframe-origin.md` through `2026-10-10-notes.md`, plus several very large `-notes.md` files (one is ~3.3 MB). The large notes files are transcripts: they mix operator words with agent output. **Your first job on each file is to separate the operator's words from everything else.** A note file is not a goal list.

## Your deliverable — ONE new file: `.brain/plans/next-goals-index.md`
An ordered, check-markable index of the goals that come AFTER the main goal chain, drawn from the archive. For each goal:
- an ID continuing the sequence (`N1`, `N2`, …) — do NOT reuse `G*`;
- a one-line statement in the operator's own terms (quote the load-bearing phrase);
- which verbatim file and date it came from;
- an **acceptance predicate as a single runnable command**;
- a checkbox;
- a status marker: `open`, `already-done (evidence)`, or `superseded-by (G*)`.

## The rules that make this index honest rather than a wall of text
- **A goal that is already satisfied is a checkbox with evidence, not a deletion.** The operator's archive spans a month; much of it has been built. Say what is done and cite the evidence (a file, a test, a commit).
- **Do not invent goals.** If a file yields nothing that is still a live demand, record nothing for it — do not manufacture an item.
- **Prefer the operator's own words over your paraphrase**, and quote them.
- **Order by dependency and by the operator's stated priorities**, not by date. A goal blocked by an open `G*` goal must say so.
- **Each acceptance predicate must actually be runnable in this repo.** If you cannot write a real command for a goal, say so on the goal rather than inventing a fake predicate — a plausible-looking command that does not run is worse than none.
- Flag any goal that **conflicts with the main goal chain** (for example anything that would re-add a generator the main goal removes, or contradict D-034 / the `.brain/decisions.md` record). Conflicts must be surfaced, never silently resolved.
- If the archive contains a demand that is **already recorded in `.brain/decisions.md` as DECIDED**, reference the decision ID rather than re-deciding it.

## Hard constraints
- Write ONLY `.brain/plans/next-goals-index.md`. Touch nothing else — no source, no tests, no schema, no config, no edits to any existing `.brain/` file.
- READ-ONLY elsewhere. Do NOT run migrations, do NOT run `bin/generate-mirror-shape.php` in write mode, do NOT run `teleframe:regenerate`, `migrate:fresh`, `teleframe:backfill`, or `teleframe:daemon`. Do NOT contact Telegram.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes; never print one.
- NEVER `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. NEVER `git add -A`. A concurrent swarm shares this worktree; do not disturb its files.
- Bound EVERY command with `timeout -k 5 <secs>` — the archive files are huge, so `grep`/`head` over them must be bounded. On any provider/network/429/AI-lost error: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action: level, goal, files you must not touch.

## What to return
1. The index as a compact table: ID · goal (operator's words) · source file · acceptance command · status.
2. How many archive files you read, and how many yielded NO live goal (and why).
3. Every goal you marked already-done, with its evidence.
4. Every conflict you found with the main goal chain, stated plainly.
5. Anything you could not determine, stated plainly — never a fabricated number.

I'll start with the registry row, then read the existing `.brain` spine.

Registry row first, then the spine.

Registry row appended. Now the spine — the main goal chain, the mission, and the latest verbatim.

Now let me understand the structure of the big `-notes.md` transcript files.

Key finding: the big `-notes.md` files are dominated by **leaked agent dispatch prompts**, not operator words. Let me quantify that split before reading further.

The classifier works. Let me get the operator-word volume across the whole archive to size the fan-out.

~278 KB of operator words now isolated. Let me dump the residue and verify quality on a sample.

137 KB of operator words — small enough to read fully. Let me check quality and also confirm the curated files are already clean.

Good — real operator demands are visible, with some residual dispatch noise. Now let me read all the residue myself while dispatching parallel readers for the 32 curated files (which are already clean operator prose).

Now I'll fan out 4 L2 readers across the 32 curated files while I read the notes residue myself.

Five readers dispatched. While they work, I'll read the notes residue myself.

Rich material in the residue. Let me read the remaining large residue files.

Let me read the two remaining large residue files (09-24, 09-25) and check on the subagents.

Now let me collect the subagent readers.

Two readers still running. Meanwhile I'll verify the live candidates I found in the notes residue against the tree.

N3 is done (PK is peer-scoped). N1 (browser E2E) is confirmed absent. Let me verify the rest.

Confirmed: FK work landed, and G3 (`audit-fidelity` absent from CI) is genuinely open. Let me collect the last reader.

All five readers are in. Now let me verify the "open" claims myself before writing the index.

V1 (DataCore done-condition) and V3 (indexing) confirmed real gaps. V2 needs care — let me check exactly.

Let me run a final verification batch on the specific claims I'll write predicates for.

All claims verified. Now I'll write the index.

Two acceptance commands are defective as published — N9 needs `-r`, N11's output is ambiguous. Fixing both.

All acceptance commands now verified runnable. Final integrity check.

Spine confirmed untouched (mtime 21:50, from the prior lane; mine is 22:36).

## 1. The index

`.brain/plans/next-goals-index.md` — 12 goals, `N1`…`N12`.

| ID | Goal (operator's words) | Source | Acceptance | Status |
|---|---|---|---|---|
| N1 | *"the condition of done is all aspects of app uses the current core and generates up on it"* | 09-09 | generated-surface count | **open** — Requests/Validators/Events = 1 vs Models = 258 |
| N2 | *"making indexes is a key to performance here"* | 09-09 | `tables=276 index=19 unique=7` | **open** |
| N3 | *"a lot of forign keys are missing from phpmyadmin"* | 10-04 | FK migration inventory | **already-done** — 16 FK migrations |
| N4 | widen `tf_messages` PK to peer-scoped | 10-03 | `grep primary(['account_id','peer_type','peer_id'…` | **already-done** — `:211,239,252,265` |
| N5 | *"i need the full acount hsitory in my database"* | 09-16 | backfill files exist | **already-done** — cursor crawl, 4 tests |
| N6 | *"we dont need null fk … we have all of them in advance"* | 10-05 | `audit-fidelity.php` verdict line | **open, subsumed by G1/G2** |
| N7 | *"the rest of data is always … eloquant models"* | 10-05 | Eloquent traversal test on MySQL | **superseded-by G4** |
| N8 | *"our job is not desgining its copying"* | 10-05 | none — doctrine | **superseded-by G1–G3** (= D-034) |
| N9 | *"the current tables are all routes of end points of the app not reversed engired database"* | 09-16 | `Schema::create=276` | **already-done** |
| N10 | *"install version b of telegram … so i can see the accounts in action"* | 09-17 | tgweb patches exist | **open (login leg)** |
| N11 | *"install dusk and use chromium or sellenium … record the results of hot tests"* | 10-01 | `browser_dirs=0 dusk_composer=0` | **user-gated** |
| N12 | *"no real telegram session should not get into client"* | 09-24 | `scan-credentials.php` exit | **already-done**, SEC-3 remainder open/user-gated |

## 2. Archive read

**52 dated files + the coverage ledger.** 20 `-notes.md` transcripts, 32 curated files (five parallel readers).

**Yielded no live goal: 14 files.** Notables: `2026-09-18-gap-sweep-queries-depth-and-proxy-tunneling.md` contains **two entries that are both the single character `.`** — the filename promises content its body does not have. `2026-09-05-engine-extraction.md` is likewise mis-titled. `2026-09-21-harness-app-fact.md` is `NOT VERBATIM` by construction.

The 20 notes files were **3,937 quoted blocks of which ~3,300 are leaked agent dispatch prompts** ("You are a delegated sub-agent", "Child level L2"), not operator words. Only ~470 blocks / 137 KB are the operator's own prose.

## 3. Already-done, with evidence

N3, N4, N5, N9, N12 (rule), N8 (doctrine). Every claim names a file:line or commit **measured in this tree** — not taken from the ledger on trust. Two sub-claims a reader asserted I could not verify, so I did not list them.

## 4. Conflicts with the main chain

- **C1 (sharpest):** N1/N2 write into the generated trees that **G7 freezes**. Run before `G7` and a later `bin/regenerate` discards the work. → run after `G7`.
- **C2:** *"i dont want the auto generation any more"* (09-14) vs. `AGENTS.md`'s regeneration gate. `MigrationGenerator.php` is now **invoked by nothing** and still emits `primary('id')` — divergent from what ships. Stale live divergence, uncovered by any goal.
- **C3:** *"add some new env vars that lets you register my curent info as a seed"* vs. the vault design that moved every secret out of env. Inverted, never implemented — **do not "fix" it**.
- **C4:** the operator's *"exct sice"* 4 GiB chunk cap ships as 3.90625 GiB, with a written reason. Human ruling wanted.
- **C5:** operator wants standing live gates; `AGENTS.md` forbids them in CI. Currently reconciled by owner-gating.
- **C6 — a real gap nobody covers:** the operator asked for *"the verifyer as agent aftter each failed ci"*. `.gitlab-ci.yml:664` has job `agent-verify`. **Zero matches in `.github/workflows/`.** D-035 moved all CI to GitHub Actions and left this behind in the retired config.

## 5. Could not determine

1. How many operator words may hide inside the ~3,300 dispatch blocks — the filter is heuristic. **137 KB is what I read, not a claim of exhaustiveness.** No fabricated number.
2. Whether *"tested against real situation"* is still wanted as a standing gate (C5).
3. Whether the 09-20 order to strip personal info still stands — `gitlab.pubg-sell.ir` remains in 4 skill files, outside this worktree. I did not decide what counts as "personal info".
4. Whether *"one update should udpates the database not the four of them"* was built. `UpdateDedup` is per-account re-delivery dedup, not cross-account row collapse. Unknown — **I did not manufacture a goal from it.**
5. Whether *"nothing should be deleted until the app works"* was standing or one-off.
6. The drop count in §4 is a judgement, not a measurement.

Two acceptance commands were defective as first written (N9 needed `-r`; N11's output was ambiguous). Both were caught by running them and are fixed; all twelve now execute.

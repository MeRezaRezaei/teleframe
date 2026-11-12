AUDIT lane, teleframe repo at /home/me/Documents/projects/teleframe.

Context: HEAD is 8a6a2b28. The working tree has UNCOMMITTED residue from an interrupted lane — 15 modified files, +1375/-121. Modified files include composer.json, src/Laravel/Providers/TeleframeServiceProvider.php, src/Teleframe/Ingest/{MessageSearchIndexer,MirrorUpdateIngester,RoutingEventGateway,UpdateIngestor}.php, src/Teleframe/Passport/{PassportAnonymousLoginService,PassportLoginService}.php, and several tests under tests/Ingest/ and tests/MySql/. Untracked: a.txt, f.txt, schema/schema, docs/agent-registry.md, docs/schema/decomposition-footprint.md.

Goal: judge whether this residue is good work or garbage. READ-ONLY.

Steps, all bounded:
1. `timeout -k 5 30 git -C /home/me/Documents/projects/teleframe diff --stat`
2. `timeout -k 5 60 git -C /home/me/Documents/projects/teleframe diff` — read the WHOLE diff. Understand what the interrupted lane was building.
3. Syntax-check every modified PHP file: `for f in <the modified php files>; do timeout -k 5 10 php -l "$f"; done`
4. Inspect the untracked files: `timeout -k 5 30 head -30 a.txt`, same for f.txt, `timeout -k 5 30 ls -la schema/ docs/schema/ 2>&1`. Report whether a.txt/f.txt/schema/schema look like scratch junk that should be deleted, or real artifacts.
5. Run the tests covering the residue: `timeout -k 5 300 vendor/bin/phpunit tests/Ingest` and `timeout -k 5 300 vendor/bin/phpunit tests/MySql`.

Hard rules: read-only. Do NOT edit, do NOT delete, do NOT commit, do NOT revert. You are judging, not fixing. Zero regex rule: src/Teleframe/* and src/Core/* must never contain preg_* — check that in the diff too.

Return, and nothing else:
- VERDICT: KEEP or DISCARD, one line of why.
- What the interrupted lane was building, 2 sentences.
- Per-command results (exit code + last 3 lines).
- List of files that are junk scratch, if any.

I'll start with the bounded git commands.

The diff is substantial. Let me read it in full, starting with the src changes.

Quality work so far. Now the biggest source diff.

Substantial, well-reasoned work. Let me read the remaining source diffs while syntax-checking.

All 22 PHP files parse clean. Now the remaining source diff and the untracked file inspection.

`schema/schema` is a self-referential symlink. Let me verify a few things and start the tests.

Timed out at 300s (exit 124, no failures in 55 tests). Let me re-run with a larger bound and run the MySQL suite.

Both suites hang, not fail. Let me identify exactly which test stalls.

5 of 6 residue-modified test files pass. One hangs — and it IS residue-modified. Let me determine whether the residue caused it.

The "hang" is slow tests, not deadlock — that file passes in full under `--debug`. Let me confirm the remaining stall is pre-existing/environmental.

Let me establish a clean HEAD baseline (read-only, extracted to /tmp) to attribute the stall.

**Baseline (clean HEAD) stalls identically** — the stall is pre-existing, not residue-caused. Now the MySQL track and remaining files.

Baseline MySQL stalls identically too — both stalls pre-existing. Final check on the untracked source artifacts.

Audit complete. Both stalls are pre-existing (clean HEAD reproduces them identically), so the residue itself is not implicated.

---

## VERDICT: **KEEP**

Coherent, evidence-backed work that fixes three real defects, ships its own tests, and is provably not the cause of either suite stall — only loose end is one dropped key, not garbage.

## What the interrupted lane was building

It was closing three independently-verified defects: the frameless/direct ingest path's constant `(0,0)` key that made two different seq-less updates share a row and purge each other's ~14 child tables (now a content-derived, namespaced identity alongside a new `response:<method>:` identity for `ingestResponse()`); message search tokens that were not NFC-normalised, so canonically-equivalent text became silently unfindable (now normalized at a single `tokenizeWithReport()` choke point so writer and reader cannot drift); and raw-vs-base64 confusion in the Passport envelope integrity check, extracted into `PassportCredentialsVerifier` and wired into both login chains. It was mid-way through a fourth thread — surfacing `RoutingEventGateway`'s dispatch outcome as a readable array instead of a prose claim — which is where it stopped.

## Per-command results

| Command | Exit | Last 3 lines |
|---|---|---|
| `git diff --stat` | 0 | `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php \| 26 +-` … `15 files changed, 1375 insertions(+), 121 deletions(-)` |
| `git diff` (whole, read in 3 parts) | 0 | consumed in full |
| `php -l` × 15 modified + 7 untracked PHP | 0 (22×) | `No syntax errors detected in …` for every file |
| `head -30 a.txt` / `f.txt` | 0 | both are bare TL schema dumps; `f.txt` has the malformed8-digit id `account.authorizationForm#ad2e1cd8` |
| `ls -la schema/ docs/schema/` | 0 | `schema/schema -> /home/me/Documents/projects/teleframe/schema` — **symlink pointing at its own parent** |
| `phpunit tests/Ingest` (300s) | **124** | `.......................................................EXITCODE:124` — 55 tests, zero failures, killed by timeout |
| `phpunit tests/Ingest` (550s) | **124** | `........................................................EXITCODE:124` |
| `phpunit tests/MySql` (300s) | **124** | `...... 65 / 79 ( 82%)` / `......` — stall, zero failures |

**Stall attribution (the decisive part):** `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` — which the residue did **not** touch — also stalls. I extracted clean HEAD to `/tmp/opencode/baseline` via `git archive` (read-only) and reproduced both stalls there:

- baseline `EveryClassifiedEndpointIngestsTest` @500s → `.....` **124**
- baseline `tests/MySql` @300s → `65 / 77 ( 84%)` … **124** (vs residue's `65 / 79` — same stall point, 2 extra tests)

Both stalls are pre-existing slowness/environment, not residue damage. `TELEFRAME_MYSQL` and `TELEFRAME_PG` are unset, so `tests/MySql` is not a valid gate here anyway.

**Residue-modified test files, run individually — all pass:**

```
DeleteUpdateRemovesTheMessageTest                   OK (9 tests, 98 assertions)   exit 0
NestedIngestTest                                    OK (6 tests, 41 assertions)   exit 0
RoutingEventGatewayTest                             OK (14 tests, 68 assertions)  exit 0
SeqLessUpdateKeyCollisionTest                       OK (8 tests, 34 assertions)   exit 0
UpdateIngestorContractTest                          OK (6 tests, 54 assertions)   exit 0
MirrorAndBackfillAvoidTheUpdateKeyspaceTest         OK under --debug, incl. both new tests, exit 0
```

**Zero-regex rule: clean.** No `preg_*` in any added line under `src/Teleframe` or `src/Core`; a whole-tree grep of `src/Teleframe/**.php` returns nothing.

## Junk scratch files

- **`a.txt`** — 2471-line bare TL schema dump in repo root, duplicated content, no header, unreferenced.
- **`f.txt`** — 2410-line near-identical copy, differing only in length, same malformed 8-hex ids. Pure scratch.
- **`schema/schema`** — self-referential symlink to `/home/me/Documents/projects/teleframe/schema`. Dead artifact of a bad `ln -s`; resolves to a loop.

Delete those three. Everything else untracked is real: `ReindexSearchCommand.php` (148 ln, the caller `reindexAccount()` never had, without which pre-NFC tokens can never be rewritten), `PassportCredentialsVerifier.php` (362 ln), the `widen_bytes_columns` migration (498 ln), `docs/agent-registry.md` (the required L1 registration row), `docs/schema/decomposition-footprint.md`, and the 4 new test files.

## One real loose end (not a discard reason)

`src/Teleframe/Ingest/MirrorUpdateIngester.php` documents `emit: array{routed, dispatched, listeners_ran, scheduled, outcome}|null` in its return-shape docblock and computes `$emit` from the new `emitOutcome()` — but **the returned array never contains an `emit` key**; it ends at `'emit_scheduled' => $emitScheduled,`. `grep -n "'emit'"` returns nothing. The comment "the same value as `$emit['routed']` below" points at a key that does not exist. The richer array is threaded all the way in and then dropped, and the file carries a stray blank line before `];`. That is the visible seam the interrupt cut — a few lines, not a rewrite.

I made no edits, deletions, commits, or reverts; the repo is exactly as I found it.

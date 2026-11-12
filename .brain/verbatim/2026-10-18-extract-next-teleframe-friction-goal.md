You are EXTRACTOR 3 of 4 in a goal-extraction fan-out. Repository: /home/codeh/Documents/projects/teleframe (PHP, a Telegram MTProto package called Teleframe).

## Your job
Read the operator's FULL raw verbatim archive end-to-end, read the project reality, and extract THE SINGLE NEXT GOAL. Return either a concrete goal or exactly the words "no other goal".

## What to read (ALL of it — this is the whole point of your lane)
1. The full verbatim archive: `/home/codeh/Documents/projects/teleframe/.brain/verbatim/` — 65 files, ~11MB, dated 2026-09-03 through 2026-10-17. Read them end to end. The LAST one may say only "continue"; the meaning is in the WHOLE archive. Do not skim, do not sample, do not read only the newest.
2. The cumulative aggregate index: `.brain/verbatim.md`
3. The goals index (731KB): `.brain/verbatim-goals.md` — especially the last ~800 lines (goals 46.7x-46.80), which is the current state.
4. The master goal: `.brain/master-goal.md`
5. The coverage ledger: `.brain/verbatim-coverage.md` (tail)
6. Project reality: `git log --oneline -20`, `git status --short`, and the actual source tree under `src/`.

## Facts you must take as given (measured, not assumed)
- The last completed goal is **46.80** (L5 lane #5, `FakeUserScope` differential test). Goals 46.73-46.80 are the "L5" testing-doubles lane wave. Seven shipped defects have been found and fixed by these lanes.
- The working tree has **62 uncommitted changed files** — the entire L5 lane wave (46.73-46.80) is uncommitted right now.
- Two goals remain formally unchecked: `46.71` (slice `infection/ingest`) and `46.72` (117 hanging mutants in `src/Teleframe/Ingest`). Both were superseded by goal 46.73's re-anchoring.
- The newest operator directive is in `.brain/verbatim/2026-10-17-testing-discipline-not-test-speed.md`: "i think what you are aoming is solving some obvious problems in tests but the actual reason is far behind and its not knwoing how to make tests for apps in gneral and what you should do is solving the slinet porblem and then if needed wrte the full tests again or fix the curent ones but the firecraawl and other tools are here for you"

## Your lens: THE HIGHEST-POTENTIAL FRICTION HUNT
This is the LAW-6 pivot lane. Hunt the project's worst live friction and rank by **blast radius x likelihood x cheapness**, then propose the WORST one (not the first you found).

Candidate frictions to actually measure, not assume:
- The 62 uncommitted files: the entire last wave's work is uncommitted. Is that a real risk? Check `git status` in full and judge.
- Gates that cannot fire. Read `bin/*.php` gate scripts and the CI workflows in `.github/workflows/`. A gate that is permanently green because it can never fail is a shipped defect. AGENTS.md itself records one: `check-citations.py` is red with 4656 findings — check whether that is still true, and whether any CI gate is silently un-invoked (AGENTS.md admits "The regeneration idempotence gate below is not currently invoked by any workflow").
- Dead code paths: `grep -rn "@deprecated\|TODO\|FIXME\|XXX" src/` and check whether each is genuinely handled.
- Stale docs contradicting code: AGENTS.md makes hard claims about layout, file counts, command lists, key names. Verify several against the tree. AGENTS.md claims "17 commands" under `src/Laravel/Console/` and names specific bind keys (`teleclient.backfill.scope-resolver` etc.) — check each.
- Duplicated logic between `src/Teleframe/` and `src/Laravel/` or `src/Core/`.
- Untested critical paths: check `src/Teleframe/Control/` and `src/Core/MTProto/Transport/` for coverage.
- The credential gate: run `php bin/scan-credentials.php` and `php bin/standalone-smoke.php` (both are fast and safe) and report the real output.

## Hard rules
- Every claim MUST cite `file:line`, a commit hash, or pasted command output. An unevidenced claim is a fabrication and will be rejected.
- Actually RUN the fast gates and paste their real output. Do not guess their result.
- A goal must be concrete and executable: an objective, the concrete steps, and how it will be verified. "Continue the cycle" is NOT a goal. "Investigate X" is NOT a goal.
- If you genuinely find no next goal from this lens, return exactly: `no other goal` — and then one sentence naming what you checked that proves it.

## What to return
A short structured report:
- `GOAL:` — one sentence, or `no other goal`
- `WHY:` — the verbatim words or archive facts that imply this goal (quote them, with file:line)
- `EVIDENCE:` — the project reality with file:line citations or pasted command output proving the friction is real. Include the ranking table: friction x blast radius x likelihood x cheapness.
- `STEPS:` — 3-6 concrete executable steps
- `VERIFY:` — the exact commands that prove it done

Do NOT modify any file. Read and report only. Do NOT run the full test suite (it stalls 15+ minutes and is CI's job). Always use `timeout -k 5 <secs> <cmd>`.

I'll start by orienting myself in the repository and reading the verbatim archive.

Now let me read the operator's raw directive files (the non-`notes` files are the operator's own words) in full.

Now the newest October directives — the current operative state.

Now the master goal, coverage ledger tail, and the fast gates in parallel.

Now the measurements. Batch 1: uncommitted source changes, and the AGENTS.md claims.

Decisive measurement: does the uncommitted `failOnWarning` gate flip any area red?

I have what I need. Here is the report.

---

## `GOAL:`

**Land the entire uncommitted 46.73–46.80 wave on `main` as a commit series — one commit per shipped defect plus the lane that proves it — which restores `tests/Config` from its provably-RED state at `HEAD` to green, then re-measure `ci/shard-timings-raw.tsv` / `ci/shard-budgets.json` against the *committed* tree so no committed number describes a tree that was never committed, and add the one rule `AGENTS.md` is missing (it currently has zero occurrences of `git status`, `dirty`, or `uncommitted`).**

---

## `WHY:`

The operator has accused this exact failure mode four times, in the archive, before today:

- `.brain/verbatim/2026-09-13-framework-vision-and-skill-seeding.md:73` — *"why the most problemistick is why you act like creazy insted of engering perfoesisonl shit ?? you made all these mess and its core reason should be revlaled i dont care how"* … *"your goal system keeps returing false postive"*
- `.brain/verbatim/2026-09-13-framework-vision-and-skill-seeding.md:39` — *"why my repo at branch chore package is still like a laravle instaltion ?? i told you what has happend to and still this is your answer taht the goal is happend what the fuck is this not hing changed"*
- `.brain/verbatim/2026-09-15-mysql-truth-false-positive-fix-and-domain-curation.md:12` — *"hey the tables in the mysql is still the same shit and you are continusly false posite reaching goal what the fuck is worng with you"*
- `.brain/verbatim/2026-09-08-consolidation.md:38-39` — *"i should insist you must first clear the git push the thing and double ccheck every poce of the work"*

The load-bearing admission is `.brain/verbatim/2026-09-29-session-crashes.md:38-42`:

> *"The working tree is the only trustworthy record."*

That is **backwards for this project**, and today it is the defect: the working tree is the *only* place the fixes exist, so it is simultaneously the sole record and the sole point of loss. Rows 3 and 4 of that same table record two total agent-wipeout events (*"i have to restart codegg all subagnets must be cancaled and resummon you was doing corret that was my side"*).

And the newest directive makes it worse, not better: `.brain/verbatim/2026-10-17-testing-discipline-not-test-speed.md:7` — *"the actual reason is far behind and its not knwoing how to make tests for apps in gneral … solving the slinet porblem"*. **A false-positive goal system is the silent problem at the root.** Eight goals are currently check-marked `[x]` (`.brain/verbatim-goals.md:8460` for 46.73, `:9016` for 46.80) and **not one of them produced a commit.**

---

## `EVIDENCE:`

### 1. The timeline is decisive — every goal in the wave postdates the last commit

```
$ git log -1 --format="%H %ci %s"
7bc06e401dcab303318ee7b04ab576ed0ef9b227 2026-10-17 18:39:49 +0200 evidence: a three-way config drift...

$ stat -c '%y %n' src/Core/Entities/EntityParser.php ...
2026-10-18 09:37:00  src/Core/Entities/EntityParser.php          ← defects #1, #3, #4
2026-10-18 13:50:51  src/Teleframe/Message/FilesystemCache.php    ← defect #6
2026-10-18 14:10:25  tests/Support/FakeUserScopeDifferentialTest  ← goal 46.80, marked [x]

$ git status --porcelain | wc -l          → 62
$ git status --porcelain | grep -c "^??"  → 34
```

`git diff --stat` for production source only: `EntityParser.php +262`, `LiveEndpointPolicy.php ±41`, `teleframe.php +27`, `FilesystemCache.php ±33`, plus `phpunit.xml.dist +26` (defect #2, `failOnWarning`) and `composer.json` (the `mutants` scripts). **All seven shipped defects' fixes live only here.**

### 2. `HEAD` is measurably RED, and two committed evidence files say it is green

Proven by construction from two `git show` reads plus one live run — I did not mutate the tree:

```
$ git show HEAD:src/Laravel/config/teleframe.php   # sed -n '500,520p'
14:                'excludes' => [],
15:            ],                                    ← sets.default declares TWO keys

$ git show HEAD:tests/Config/ConfigKeyRegistry.php | grep -n premium\|peer_id\|peer_type
145:        'teleframe.backup.sets.default.premium',
153:        'teleframe.backup.sets.default.peer_id',
154:        'teleframe.backup.sets.default.peer_type',  ← the registry classifies FIVE
```

That is exactly the deterministic2-failure RED two independent sweep lanes measured, quoted verbatim in `.brain/evidence/2026-10-17-suite-wide-red-sweep.md:161-182` and confirmed at `.brain/evidence/2026-10-17-suite-wide-red-sweep.LANE-B.md:50-72`, and reproduced under two random orderings at `.brain/evidence/2026-10-17-suite-wide-red-sweep.md:410-423`.

In the working tree it is green, and the *only* difference is the uncommitted file:

```
$ vendor/bin/phpunit tests/Config --colors=never
OK (76 tests, 1653 assertions)      CONFIG_EXIT=0
```

Meanwhile the committed ledgers assert green for `main`:

```
ci/shard-timings-raw.tsv:14:  Config	4.848404268	0
ci/shard-budgets.json:  "Config": {"seconds":4.848,"measured_at":"2026-10-17","over_target":false}
```

Those were measured on the **working tree** on 2026-10-17 and committed as statements about the repo. `.brain/evidence/2026-10-17-suite-wide-red-sweep.md:557` already named the shape: *"the project's own evidence file is currently **stating a falsehood** that every later reader inherits."*

### 3. The contract has no rule for any of this

```
$ grep -n "git status\|dirty\|uncommitted" AGENTS.md
(no output)
```

### 4. Ranking — blast radius × likelihood × cheapness

| # | friction | B | L | C | **B×L×C** |
|---|---|---:|---:|---:|---:|
| **1** | **62 uncommitted files: 7 shipped defect fixes + the `failOnWarning` gate; `HEAD` provably RED; committed evidence files assert the opposite** | 5 | 5 | 5 | **125** |
| 2 | Mutation gate declares itself CI's, invoked by nothing (`bin/run-mutation-gate.sh:42-44` *"The ratchet is deliberately NOT in infection.json5… **The ratchet belongs to CI.**"*) — `grep -rniE "infection\|mutant" .github/workflows/` → **exit 1, 0 matches**; same for `.gitlab-ci.yml`; `composer verify` = `['@guard','@test','@stan','@smoke']` | 4 | 5 | 3 | 60 |
| 3 | 21 tests self-skip behind exit-0 areas; **the whole L5 Redis-differential lane ships unverified** — its own skip message: *"an unverified double is exactly what hid NEW-1"* (`…red-sweep.md:240-248`) | 4 | 5 | 2 | 40 |
| 4 | `tests/Schema` structurally unobservable locally — 226/543 (42%) unobserved even at 900 s (`…red-sweep.md:430-445`) | 4 | 5 | 1 | 20 |
| 5 | `AGENTS.md` stale: claims **17** commands, tree has **23** (`AGENTS.md:213`); claims the regen gate *"is not currently invoked by any workflow"* (`AGENTS.md:314`) while `.github/workflows/regen-gates.yml:148` declares `regen-idempotence:` | 2 | 5 | 5 | 50 |
| 6 | `tests/Support` exits 0 executing **zero** tests yet is a registered testsuite (`phpunit.xml.dist:130-132`) | 1 | 5 | 5 | 25 |

Row 1 wins on every axis simultaneously, and rows 5 and 6 are *its* root cause and its cheapest component — they are folded into the goal rather than ranked as rivals.

### 5. Gates I actually ran (real output, not assumed)

```
$ php bin/scan-credentials.php
credential-guard: ACCEPTED (baseline) history@tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:1230 … blob 1336458399af (value withheld)
credential-guard: PASS with 3 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
credential-guard: clean (6046 files scanned … 960 of 960 commits present, object set COMPLETE)
SCAN_EXIT=0

$ php bin/standalone-smoke.php
… ✓ RelayFactory::bridgeFor builds a lazy frame-dial bridge without resolving the vault
SMOKE_EXIT=0
```

**The `failOnWarning`/`failOnNotice`/`failOnDeprecation` flip is safe to land** — three areas measured green *with it on*, which is the gate the uncommitted `phpunit.xml.dist` introduces:

```
tests/Store    OK, 600 tests, 2876 assertions, 5 skipped   → EXIT 0
tests/Bus      OK, 155 tests,  509 assertions, 12 skipped  → EXIT 0
tests/Handler  OK, 223 tests,  455 assertions               → EXIT 0
```

### 6. What I did **not** prove

I did not execute `tests/Config` against `HEAD` (read-only mandate; `git stash`/`worktree` mutate). The HEAD-redness claim is proved **by construction** from the two `git show` reads plus the fact that `tests/Config/` has no uncommitted modifications and the sole differing input is `src/Laravel/config/teleframe.php` — and the failure text is independently quoted by two lanes. I also cannot say whether any *other* area is red at `HEAD`; the sweep measured the working tree, which differs from `HEAD` by 62 files.

---

## `STEPS:`

1. **Partition the 62 files into the commit series** and check nothing secret or generated is swept in — `git add` explicit paths, **never `git add -A`** (`.brain/verbatim/2026-09-29-session-crashes.md:42` records an unstaged change surviving inside a commit). Order: (a) the three `EntityParser` fixes — defects #1/#3/#4 — with `phpunit.xml.dist` defect #2 in its own commit so the gate flip is bisectable; (b) `FilesystemCache` #6 + `ArrayCache` #7; (c) `LiveEndpointPolicy` dead-`auth.getPassword` removal (the sweep's only product-shaped finding); (d) `teleframe.php` — **the commit that turns `tests/Config` green**; (e) the 21 new test files, one commit per L5 lane; (f) the mutation-gate wiring; (g) `.brain/`.
2. **Re-break each of the 7 defects against the committed tree and paste the red, then restore and paste the green** — a gate never observed failing is not a gate (`.brain/evidence/…` pattern used at `.brain/verbatim-goals.md:8888-8892`).
3. **After committing, re-measure `ci/shard-timings-raw.tsv` and `ci/shard-budgets.json` against the now-clean tree**, per area, with `timeout -k 5`, and correct the `Config` row the sweep's F5 already flagged (`2201.000000` is a hand-entered number from an **aborted exit-2 run** recorded as *"authoritative"*, `…red-sweep.md:338-358`).
4. **Fix the two false `AGENTS.md` claims** found in §4 rows 5 and 3: the command list is **23**, not 17; the regen gate **is** invoked.
5. **Add the missing contract rule**: `AGENTS.md` gains a "the working tree is not the record" clause stating that a goal is not complete until `git status --porcelain` for its files is empty and its evidence was re-measured against a pinned commit — the rule whose absence let8 goals check off with zero commits.
6. **Push `origin main`, then gate on the mirror**: `GITLAB_HOST=gitlab.pubg-sell.ir glab ci status` **before** `gh run list` — a failed `publish-public` means *no GitHub run exists at all*, and that absence is not a pass (`AGENTS.md`, "Where the upstream is").

---

## `VERIFY:`

```bash
# 1. the tree matches HEAD for the wave
timeout -k 5 60 git status --porcelain | wc -l            # expect 0 (or only named leftovers)
timeout -k 5 60 git log --oneline -8                       # one commit per defect + per lane

# 2. the area that was RED at HEAD is green, deterministically
timeout -k 5 120 vendor/bin/phpunit tests/Config --colors=never
timeout -k 5 120 vendor/bin/phpunit tests/Config --order-by=random --random-order-seed=1 --colors=nevertimeout -k 5 120 vendor/bin/phpunit tests/Config --order-by=random --random-order-seed=2 --colors=never
# all three: OK (76 tests), identical failure set (none)

# 3. every landed defect is still caught — re-break, paste red, restore, paste green
timeout -k 5 120 vendor/bin/phpunit tests/Core/EntityFenceCloseScanTest.php --colors=never
timeout -k 5 120 vendor/bin/phpunit tests/Core/EntityEmojiDocumentIdValidationTest.php --colors=never
timeout -k 5 120 vendor/bin/phpunit tests/Handler/CacheDifferentialTest.php --colors=never
timeout -k 5 120 vendor/bin/phpunit tests/Support/FakeUserScopeDifferentialTest.php --colors=never
timeout -k 5 120 vendor/bin/phpunit tests/Teleframe/Warm/LiveEndpointPolicyCatalogTest.php --colors=never

# 4. the fast whole-tree gates
timeout -k 5 300 php bin/scan-credentials.php     # exit 0
timeout -k 5 300 php bin/standalone-smoke.php     # exit 0
timeout -k 5 400 vendor/bin/phpstan analyse --level=5 --no-progress src/Core src/Teleframe # [OK] No errors

# 5. the claim the operator is owed
timeout -k 5 60 git show --stat HEAD~N..HEAD | grep -c "src/"    # production fixes are IN history
timeout -k 5 30 grep -n "17 commands\|not currently invoked" AGENTS.md   # expect no output
```

**Never** `composer verify` and never `vendor/bin/phpunit` with no path — per `AGENTS.md`, that stalls 15+ minutes and is CI's job.

<goal_continuation>
<progress_budget>
turns_remaining: 79
tokens_remaining: 9007199254580939
cost_remaining_usd: 50.00
elapsed_seconds: 276
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Continuing is the default and finishing is the exception. Do not end this turn to
address the operator: a reply, a summary, a verdict or a next step is not
completion and is not a reason to stop. Only two things end a turn — `[goal:complete]`
when the goal's own stop condition is met and verified, or `[goal:blocked]` when you
genuinely cannot proceed without the operator. Otherwise take the next concrete step
in this same turn, using tools, and let the loop call you again.
</goal_continuation>

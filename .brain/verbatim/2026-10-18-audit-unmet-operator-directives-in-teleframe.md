You are a READ-ONLY extraction lane for a verbatim-goal cycle in the git repository at /home/codeh/Documents/projects/teleframe (a PHP/Laravel + raw-MTProto Telegram package, `merezarezaei/teleframe`). Read /home/codeh/Documents/projects/teleframe/AGENTS.md first — it is the repo's operating contract.

# YOU ARE THE EXCEPTION TO THE USUAL READING RULE
Every other agent in this project gets only quoted excerpts. You get the WHOLE archive, because the next goal may live in an OLD verbatim while the newest one says only "continue". Read it end to end, in chunks. Do not sample.

# WHAT TO READ
1. `/home/codeh/Documents/projects/teleframe/.brain/verbatim.md` — the cumulative raw archive, 72733 lines / 8.3 MB, 2026-09-03 → 2026-10-17. Read it all.
2. `/home/codeh/Documents/projects/teleframe/.brain/verbatim/` — the same content split per day (65 files).
3. `/home/codeh/Documents/projects/teleframe/.brain/verbatim-goals.md` — the goals index, 9596 lines. `[x]` is DONE, `[ ]` is OPEN. Do NOT propose anything already `[x]`. Read the tail (46.7x–46.83) closely.
4. The PROJECT: `git log --oneline -40`, and the real source.

# YOUR LENS: THE OPERATOR'S STANDING METHOD DIRECTIVES
This operator is unusually explicit about HOW work must be done, not just what must be built. Your job is to find directives of that kind that the project has NOT honoured — and to distinguish "the directive was never carried out" from "it was carried out and the record is stale".

Directives of this kind that exist in the archive, for calibration (find the rest):
- "the thing i need you to do is learning from it and researching for it fixes can be done after that make sure you know all industry level details on how to do tests and your research is done and stored in brain" (2026-10-17) — research first, patches explicitly deferred to a later wave.
- "what you are aoming is solving some obvious problems in tests but the actual reason is far behind and its not knwoing how to make tests for apps in gneral" (2026-10-17) — testing DISCIPLINE, not test speed.
- "we failed to predict what is the telegram side of any app and we might mised a lot more" (2026-10-17) — the consumption surface is the unsolved part.
- "i need all works of any agent in this project gets maanged by you and you decide the progress and commit and push all of them to a state i can say work is clear" (2026-10-08).
- "your goal system keeps returing false postive" / "you are continusly false posite reaching goal" (2026-09) — four separate accusations that goals were check-marked without the work existing.
- "one sentance" — a form correction the operator repeated; short, single-sentence reports.

For each candidate you find, establish by MEASUREMENT what state it is actually in:
- Is the research artefact present and does it say what the operator asked for? Check `docs/standards/testing-method.md`, `docs/standards/testing-standards.md`, `docs/decisions/consumption-surface-unsolved.md`, `docs/decisions/telegram-side-gap-analysis.md`.
- Is there a mechanism that ENFORCES the directive, or only a document that states it? A directive with no gate is not honoured — it is merely remembered, and it will be forgotten.
- Would a future agent, reading only the repo, know the directive exists and what "done" means for it?

Rank by blast radius × likelihood × cheapness, WORST first.

# RULES
- READ ONLY. Do not modify, create, commit or delete any file. Do not run the full test suite (`composer verify` or bare `vendor/bin/phpunit` are FORBIDDEN and stall 15+ minutes). Every command must carry `timeout -k 5 <seconds>`.
- You CANNOT push to GitHub; `git fetch public main` (read-only) is fine.
- Every candidate must be a CONCRETE GOAL with a checkable success criterion — not a theme.
- Already closed on 2026-10-18, do NOT re-report: goals 46.81, 46.82 (the publish-mirror baseline window that silently darkened every CI gate for three days), 46.83 (the verbatim archive's two lost operator goal texts, the extractor's named DB failure, the archive purity gate). Also the shard partition and the friction gate's uncovered scripts.
- `verify-php` and `regen-gates` are RUNNING on GitHub right now. Check `gh run list --repo MeRezaRezaei/teleframe --limit 30` before claiming anything about CI.

If after genuinely reading the whole archive you find nothing unclosed, say exactly: **"no other goal"** — and say what you read and what you ruled out. That is a real answer, not a failure.

# RETURN
A ranked list. Each candidate: the verbatim quote, the measured project state, why it is not already done, its blast radius × likelihood × cheapness, and one concrete first step. Then your explicit verdict: a goal, or "no other goal".

I'll start by reading the operating contract and getting oriented in the repo.

Now I'll fan out six independent lanes over the full archive corpus — one step, in parallel.

While those six run, I'll measure the state of the artefacts the calibration directives point at.

All six lanes are collected. Final verification round on the top candidates.

## Verdict: **there are goals.** Not "no other goal."

All six archive lanes collected (14,282 lines of operator speech, every line read once across the wave; goals index read end to end, tail 46.68–46.83 closely). HEAD `5810d653`, tree clean. Mirror `publish-public` **success**; `fidelity-audit`/`db-tracks`/`security`/`host-install` **success**; `verify-php` + `regen-gates` still `in_progress` — so nothing below is a claim about their result.

---

### 1. The operator's "repeated things / stuck in time" directive — its one enforcement gate is RED and runs in no CI job

**Quote** — `.brain/verbatim/2026-10-17-consumption-surface-testing-speed.md:27` (= `2026-10-17-notes.md:422`):
> *"…tests taking much time doing repeated things is not tests that lets progress advancees since the first reason of tests was fast determination of any side effect of changes and now we stuck in time when ever we do tests so you must use firecerawl again and we are going to find out what is the standards in inductry we missed… so its time to use all the info for making standadrds for our work so we work inductry level and profesional base on our needs"*

**Honoured:** research + standards — `docs/standards/testing-method.md` (24,896 B, 91 sources) and `testing-standards.md` (14,740 B), both committed 2026-10-17. `testing-standards.md:217-234` §5 names the mechanism: *"Standards that are only written down decay back into the code… So `bin/check-test-wallclock-budget.php` should enforce… a budget that has never been measured **fails**, because an unmeasured budget is not a budget."*

**Measured now:**
```
$ timeout -k 5 120 php bin/check-test-wallclock-budget.php   → EXIT 1, 11 FAILs9× budget for "X" needs "kind" to be one of measured/assumed/operator-gated/no-suite (got 'floor')
  FAIL  "Support" declares kind=no-suite but tests/Support CONTAINS TESTS
$ grep -rn "wallclock|test-budget|shard-budgets" .github/workflows/ .gitlab-ci.yml   → no hits
```
`git log -S floor -- ci/shard-budgets.json` → the nine `"kind":"floor"` values came from `e6682744` (2026-10-18), the commit **after** the gate's own commit `2c10b747`. **The gate has never once been green.** CI runs only `php bin/friction-gate.php --list` (`verify-php.yml:518`) — coverage analysis, explicitly not the checks.

The two cheapest fixes §4 names are both undone: `src/Teleframe/Handler/InMemoryCache.php:129,132,140` still calls `time()` directly (no clock seam, unlike `BackfillWorker`/`NotificationSender`/`RateLimitPolicy` which all take `?callable $sleep`); `tests/Handler/InMemoryCacheTtlTest.php` carries 11 × `sleep(2)` = **22 s** of real sleep; `tests/Ingest/Concerns/RunsMigrations.php:210` still migrates per `setUp`.

**Why not done:** absent from `.brain/verbatim-goals.md` entirely — goals 46.68–46.83 index mutation coverage, never test wall-clock cost. **B×L×C: total / 1.0 measured / high.** **First step:** the red above *is* the reproduction — correct the nine `kind` values, re-run to green, then add the gate as a `verify-php` step and prove it fires by raising one budget and pasting the red.

---

### 2. "No committed number may describe a tree that was never committed" — the rule written yesterday has no gate, and `.brain/evidence/` already violates it

**Quote** — the rule is `AGENTS.md:255-258` (commit `07cf79c9`, 2026-10-18), carrying the operator's standing instruction `.brain/verbatim/2026-10-17-notes.md:3983`: *"i need all works of any agent in this project gets maanged by you and you decide the progress and commit and push all of them to a state i can say work is clear"*.

**Measured:** 138 distinct `` `path` `` citations across `.brain/evidence/*.md`; **7 do not resolve**:
- `tests/DuskTestCase.php`, `tests/Browser/PassportBrowserTest.php` — cited at `.brain/evidence/passport-hot-test-2026-10-01.md:110-113` under "**Files**", the live-Passport proof. `tests/Browser/` does not exist; `vendor/laravel/` has no `dusk`; `composer.json` has no dusk. The same file quotes the operator: *"install dusk and use chromium or sellenium"*.
- `src/Laravel/Providers/PassportServiceProvider.php` — never in history (`git log --all` empty).
- `tests/Backup/LiveVaultSmokeTest.php` — was on main (`26e0e4d7`, `7e9714f3`), deleted, still cited.
- `src/Core/TL/TLRegistry.php` — wrong path; real is `src/Core/MTProto/TL/TLRegistry.php`.

**Why not done:** `bin/check-claim-drift.php` **explicitly exempts** `.brain/evidence/` — *"audit evidence — these QUOTE the refuted claims in order to refute them; flagging them would flag the correction"*. That reason is correct for a refutation file and wrong for a live-proof file that only asserts. Same class as `AGENTS.md:139-144`'s `check-citations.py` note, inverted: there the gate cries wolf, here the scope is blind. **B×L×C: high / 1.0 / high.** **First step:** a verifier extracting every `` `tests|src|bin|docs` `` path from `.brain/evidence/*.md` and failing on a miss — paste the 7-line red, then re-point the two Passport citations or mark that run explicitly historical/non-reproducible.

---

### 3. `.brain/what-has-been-done.md` — the crash-recovery input — asserts a repository 627 commits gone

**Quote** — `.brain/verbatim/2026-09-21-notes.md:109`: *"the reaport should have a files in one hand with extracted and completed goals of a verbatim… the goals extracted therefore should be compared to how the reality of making things in real world has done and finds the gaps from what we planed to do and what actaully happend"*.

**Measured:** `.brain/what-has-been-done.md:7` states *"Current HEAD: `1b28bcc9` … `main` is **3 commits ahead of `origin/main`** … **358 commits total**."* At `5810d653`: `git rev-list --count HEAD` = **985**; `git rev-list --count 1b28bcc9..HEAD` = **627**; actual origin divergence is **0 0** (so the claim is false in the opposite direction). Its last *content* commit is `f3ab9489` (2026-10-10) — moved, not rewritten. `.brain/verbatim-report.md` is titled *"Final Management Report — read-only senior inspection cycle (2026-09-22)"* and reports a worktree that no longer exists; last written 2026-09-25.

**Why not done:** nothing measures their freshness; `.brain/verbatim-coverage.md` **was** carried forward (6 commits, `08d3a36e`), these two were not. **B×L×C: high / 1.0 / medium.** **First step:** stamp each with the commit it describes and add a staleness assertion to `check-claim-drift.php`.

---

### 4. "run the verifier agent after each failed CI … instead of relying on CI outputs"

**Quote:** *"there must be something wrong unless it must work so you might done something wrong in installing the laravel and so n i think run the verifyer as agent aftter each failed ci to investigate the live codes it see and makes a repost on them insted of relaying on ci out puts"*

**Measured:** `AGENTS.md:124` names `brain-verify` as a skill to *load*, not a CI-triggered agent; `.gitlab-ci.yml` declares exactly one job; no workflow has a verifier job. Today verification is self-verification by the writing lane — the thing `AGENTS.md:124` forbids. **B×L×C: medium-high / high / low (one job).**

---

### 5. "I am going to not even think about the path" — the sequencing-ask gate is unwritten and the dispatch layer re-injects the friction

**Quote:** *"hey one of the most anoying frictions i have with ai is it is asking apreaoches for doing things that it does not matter which one comes first for the final result… since its the ai that knows for eaching the goal of plan what is the correct approach not me… my decision is the agent must do it for me a humman time is more important than these things"*

**Measured:** `AGENTS.md:116` forbids asking about *derivable facts* — not about *approach/sequencing*, which is the actual complaint. Archive dispatch prose still reads *"Present the question and what you'll try in 2-3 sentences, get approval"* and *"Next: <Proposed immediate action>. Proceed? (yes/no/change)"*. **B×L×C: medium / high / trivial.**

---

### 6. "i prefer rabit mq to be used as queue and temporral for shcduls" vs shipped `sync`/`null`

`.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:298`. Shipped: `src/Laravel/config/teleframe.php:650` `'queue' => env('TELEFRAME_TSTORE_QUEUE', 'sync')`, `:720` `'schedules' => env('TELEFRAME_TSTORE_SCHEDULES', 'null')`. The ledger filed this "NOT a new goal" **twice** before an index audit overturned it (`2026-09-25-notes.md:7973`); `2026-09-27-notes.md:1878` still records it *"half met… nothing arms it."*

### 7. Dangling policy pointer in shipped source

`src/Teleframe/Warm/WarmLedger.php:151` and `.warm-ledger.json:2` both cite *"config/live-endpoint-policy.php"* — that file exists nowhere (`find` empty); the allowlist is `LiveEndpointPolicy::LIVE_SAFE`. `.warm-ledger.json` holds 2 entries with nothing populating it, so the operator's "never warm a commit twice" index is inert.

---

**Ruled out as already-closed:** 46.81/46.82/46.83 and the shard-partition + friction-gate scripts (per your instruction); the research/standards artefacts (present and committed); the MySQL-in-CI track (`db-tracks` green); the sanitised-mirror topology (`security` + `host-install` green, push URL `DISABLED://`); 46.72's 117 hanging Ingest mutants, the V1 host-install proof, and the two `BotClient` doubles (all already carried forward in the index — not re-reported).

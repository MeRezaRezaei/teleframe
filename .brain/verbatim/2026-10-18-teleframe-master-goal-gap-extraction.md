You are a READ-ONLY extraction lane for a verbatim-goal cycle in the git repository at /home/codeh/Documents/projects/teleframe (a PHP/Laravel + raw-MTProto Telegram package, `merezarezaei/teleframe`). Read /home/codeh/Documents/projects/teleframe/AGENTS.md first — it is the repo's operating contract.

# YOU ARE THE EXCEPTION TO THE USUAL READING RULE
Every other agent in this project gets only quoted excerpts. You get the WHOLE archive, because the next goal may live in an OLD verbatim while the newest one says only "continue". Read it end to end. It is large — work through it in chunks, do not sample.

# WHAT TO READ
1. `/home/codeh/Documents/projects/teleframe/.brain/verbatim.md` — the cumulative raw archive, 72733 lines / 8.3 MB, 2026-09-03 → 2026-10-17. Read it all, in chunks.
2. `/home/codeh/Documents/projects/teleframe/.brain/verbatim/` — the same content split per day (65 files). Useful for jumping by date.
3. `/home/codeh/Documents/projects/teleframe/.brain/verbatim-goals.md` — 9596 lines, the goals index. Every entry that is `[x]` is DONE and every `[ ]` is OPEN. Do NOT propose anything already `[x]`. Read the tail (goals 46.7x–46.83) closely, they are the current frontier.
4. `/home/codeh/Documents/projects/teleframe/.brain/verbatim-coverage.md` — the coverage ledger, §11 and §12 especially.
5. `/home/codeh/Documents/projects/teleframe/.brain/plans/` and `.brain/plans/logs/` — recent plans.
6. The PROJECT ITSELF: `git log --oneline -40`, `git status`, and read the actual source. **Extracting a goal without reading the project is fabrication.** The verbatim was written against the author's mental model, and the drift between what it ASSUMES and what EXISTS is where the goal lives.

# YOUR LENS: THE MASTER GOAL'S STOP CONDITION, CLAUSE (b)
The project's master goal (`/home/codeh/Documents/projects/teleframe/.brain/master-goal.md`, and the earliest vision at `.brain/verbatims/teleframe-vision.md`) promises a finished thing. The cycle's stop condition has two clauses:
  (a) three consecutive extraction rounds all return "no other goal", AND
  (b) "the verbatim compared against reality, double checked, working, verified end to end".

**Find what clause (b) is not satisfied by.** Concretely: what did the operator describe — the framework vision, the V1 requirements, the app-facing consumption surface, the Telegram-side modelling — that the TREE still does not deliver? For each finding, cite the verbatim line/section AND the project evidence (`file:line`, or a commit sha, or a grep that comes out empty).

Rank by blast radius × likelihood × cheapness, and put the WORST first. A milestone that is 90% built and blocked by one thing beats a small thing that is trivially cheap.

Things already known and already closed — do NOT re-report these:
- goal 46.81 (uncommitted wave), 46.82 (the publish-mirror baseline window that wedged every CI gate for three days), 46.83 (the verbatim archive: two lost operator goal texts, the extractor's named DB failure, the archive purity gate). All `[x]`.
- The shard partition and the friction gate's uncovered scripts were fixed on 2026-10-18.
- `verify-php` and `regen-gates` are RUNNING on GitHub right now. Do not report CI being red as a finding — check the actual state with `gh run list --repo MeRezaRezaei/teleframe --limit 30` first and report what is actually there.

# RULES
- READ ONLY. Do not modify, create, commit or delete any file. Do not run the full test suite (`composer verify` or bare `vendor/bin/phpunit` are FORBIDDEN and stall 15+ minutes). Every command you run must carry `timeout -k 5 <seconds>`.
- You CANNOT push to GitHub and must not try; `git fetch public main` (read-only) is fine.
- Every candidate must be a CONCRETE GOAL with a success criterion that could be checked, not a theme and not "keep improving".
- If, after genuinely reading the whole archive, you find nothing that is not already done, say exactly: **"no other goal"** — and say what you read and what you ruled out. That is a real and useful answer, not a failure.

# RETURN
A ranked list. For each candidate: the verbatim quote or `file:line` it comes from, the project evidence it is measured against, why it is NOT already done, its blast radius × likelihood × cheapness, and one concrete first step. Then your explicit verdict: a goal, or "no other goal".

I'll start by reading the operating contract, then work through the archive systematically.

Working tree is clean at `5810d653`. Now the master goal, vision, and goals index.

The vision file is one long line. Let me get it in full.

Now the V1 six capabilities and the source tree layout.

The two monster files (10-04: 2.4MB, 10-05: 3.3MB) are 68% of the archive. Let me understand their structure before reading.

Much of the bulk is repeated `[automatic recovery]` boilerplate. Let me quantify the substantive operator text.

Key discovery: the monster lines are operator-pasted implementation plans. Let me build a filtered corpus of distinct operator prose.

Now let me exclude the pasted-plan blobs so the residual is pure operator prose.

Now the highest-value read: the goals index — every OPEN `[ ]` entry, plus the current frontier tail.

Now let me check actual CI state (as required) and read the coverage ledger.

Let me read the load-bearing curated files directly, then fan out for the bulk.

The consumption-surface directive at `2026-10-17-consumption-surface-testing-speed.md:7` is load-bearing. Let me fan out the bulk archive reading while I verify the tree myself.

While the lanes run, let me verify the tree myself. First the host-install proof and the V1 six capabilities.

This is the strongest lead yet: `docs/decisions/consumption-surface-unsolved.md`, Status **OPEN**. Let me read the rest and verify each defect against the tree.

Let me verify the three defects precisely — `ReplayDedup` IS wired, so the picture is subtler than the doc says.

The fix ledger at `telegram-side-gap-analysis.md:239-249` records three defects OPEN. Let me verify whether any were fixed since.

This is the sharpest thread. Let me check precisely which friction gates CI actually executes.

I have the primary findings. Let me now collect the delegated reading lanes.

The2026-10-11 defect-hunt ledger has two CRITICALs. Let me verify them against the current tree — this could outrank everything.

Both C1 and C11 are fixed — ruled out. Let me collect the remaining lanes.

That lane converges with my own findings. But its #1 is the highest-stakes claim — let me verify it myself rather than trust it.

All four lanes collected. Let me independently verify the highest-stakes new claim — the FK gate being green over 34 unconstrained relations.

All four lanes collected. Final verification of my top candidate's cheapest first step:

All four lanes collected and every top claim independently verified. Here is the extraction.

---

# VERDICT: **there is a goal.** Clause (a) is definitively not met — I did not return "no other goal".

Tree pinned at `5810d653`, `git status --porcelain` empty. CI checked first as instructed: latest push 13:38 has `security`/`host-install`/`db-tracks`/`fidelity-audit` **success**, `verify-php` and `regen-gates` in progress. **No CI finding below.**

## 1. ⛔ The FK-integrity gate is GREEN over 34 unconstrained relation columns — 217 tables' real edges are never examined

**Verbatim** — `.brain/verbatim/2026-10-04-notes.md:198`: *"hey a lot of forign keys are missing from phpmyadmin i can see them forign keys are the only way we can make sure about data integrity you must make me a plan for filling my migrations with full forign keys structure mirror of telegram"*

**Project evidence — the blind spot is documented in shipped code, twice.**
- `src/Schema/Mirror/MirrorRelationPlan.php:33-35`: *"…`relationFor()` returns ONE relation per table and takes the FIRST foreign key it finds — which, after Phase 0, is the tenant FK to `telegram_accounts` on all 265 of them, so the `soft` branch is dead code on this tree and **217 tables' real intra-mirror edges are never examined**."*
- `docs/schema/null-fk-inventory.md:99`: **DEFECT 42** = 34 class-B sentinels + 8 soft links. `:343`: *"the key shapes are already identical on both sides, and **the only thing missing is the declaration**."*
- The gate that should catch it, `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` (last touched Oct 4 21:15) reports OK over this tree, because it consumes the same one-per-table enumerator.

**Not done** — no `- [x]` in `.brain/verbatim-goals.md` names FK coverage of unconstrained relations. The inventory doc calls itself *"this lane's deliverable"* and nothing has executed it since.

**Blast: maximal** (every ingested message/entity/filter row; 11 of the 34 point at `tf_users`). **Likelihood: certain** — committed doc + committed code. **Cheapness: very high** — one enumerator change turns green→red; then declarations only, no schema-shape change.

**First step** — teach `MirrorRelationPlan` a second enumerator emitting **one relation per (child, column)** instead of one per table, and point `EveryFkableRelationHasAConstraintTest` at it. That single change turns the green gate red with the 34 named sites as its message.

## 2. ⛔ Four of the ten friction gates run in NO CI job — including the requirement-violation gate

**Verbatim** — the doctrine the research itself concluded, `docs/decisions/telegram-side-gap-analysis.md:255-256`: *"A requirement nobody checks against code is documentation, not a contract."* And the operator's four-times accusation, quoted at `.brain/verbatim-goals.md:9150+`: *"your goal system keeps returing false postive"*.

**Evidence** — per-script grep across `.github/workflows/` + `.gitlab-ci.yml`:

| gate | in a workflow? |
|---|---|
| `check-claim-drift.php` | **NOT IN ANY WORKFLOW** |
| `check-identity-invariants.php` | **NOT IN ANY WORKFLOW** |
| `check-test-wallclock-budget.php` | **NOT IN ANY WORKFLOW** |
| `reap-orphan-tests.php` | **NOT IN ANY WORKFLOW** |

`verify-php.yml:516` says so in the repo's own words: *"`--list` executes no checks… Run `composer friction` locally for the checks themselves."* And the gate that exists to catch exactly this reports green: `bin/friction-gate.php --list` → `uncovered : 0  orphaned : 0`, exit 0 — recorded as a PASS at `.brain/verbatim-goals.md:9670`. Two layers of blindness: `frictionOrphanedClaims()` (`bin/friction-gate.php:951`) counts a composer alias as "wired" (`:39`), and orphaned is **report-only** (`:1343`).

**Blast: maximal** — NEW-1 silently discarded 499 of 500 bus messages behind a green build; nothing stops that returning. **Likelihood: 1.0.** **Cheapness: highest.**

**First step** — add a fourth discovery class `unwired` (catalogue entry whose only invocation is a composer alias no workflow runs) that **fails** the run, paste the red showing the four, then add the CI steps.

## 3. ⛔ Identical frameless messages overwrite each other and their ~14 child tables

**Verbatim** — `.brain/verbatim/2026-10-17-consumption-surface-testing-speed.md:7`: *"it will be lost due to state of user messages"*.

**Evidence** — `src/Teleframe/Ingest/UpdateIngestor.php:1424-1432`: `$frameId === null || '' ? self::contentIdentity($payload) : $frameId`, then `updateOrInsert($key, …)` + `deleteUpdateChildren($key)`. Two identical frameless messages derive one key; the second overwrites the first and purges its children. `contentIdentity()` at `:1135`.

**Not done** — `docs/decisions/telegram-side-gap-analysis.md:248`: `| D1 content identity collision | OPEN (weakened) | — |`, no commit. No goal names D1. The design answer is already written at `consumption-surface-unsolved.md:78-80`: *"Never key by content… If none exists, refuse."*

**Blast: high** (silent loss). **Likelihood: 1.0.** **Cheapness: medium.**

**First step** — red test: write the same frameless payload twice for one account, assert two distinct `(account_id, seq, position)` rows survive. Paste red; then make `frameKey()` refuse by name.

## 4. ⛔ The host-install gate proves install-and-boot, not that the six capabilities work

**Verbatim** — `.brain/verbatim/2026-10-15-v1-what-i-asked-for-version-one.md:7,11`; clause (b) at `.brain/master-goal.md:26-27`.

**Evidence** — `bin/prove-host-install.php` carries exactly two `out['V1.x']` sections (`grep -c "out\['V1\." → 2`). The repo's own audit `.brain/evidence/2026-10-17-host-install-coverage-audit.md:14-26`: *"**Every capability section stops at its first refusal**… **4 of the 5 are closable in the stock host with no credentials.**"* V1.1 Notify refuses `'no target chat'`; V1.2 refuses before any chunk plan; V1.6 `define()` returns a name and `transport()` refuses, so no trigger ever fires.

**Not done** — open in the ledger twice: `verbatim-goals.md:9090` (lane 1 of46.81) and `:9223` (46.82 re-lists it). Deferred, never actioned.

**Blast: this IS clause (b)** — the master goal cannot be honestly declared achieved while it holds. **Likelihood: 1.0.** **Cheapness: high** for V1.1/V1.2/V1.6; V1.3 needs a DB service.

**First step** — a V1.1 section that *enters* the capability: prove `Level::Error` → topic → `thread_id` resolves from the host against a recording transport double, asserting the mapping instead of the throw.

## 5. The mirror's two coverage gaps: 152/175 constructors and 8/823 methods

**Verbatim** — `2026-10-05-notes.md`: *"whatever comes to the system cant be a suprise of realational data but we have all of them in advance"*.

**Evidence** — the repo's own generated report `docs/schema/endpoint-coverage.md:16`: *"The `unmodelled` population below is the project's real backlog"* — **152 unmodelled** of 175 total, all reaching `tf_updates` only. Separately `MirrorResultPolicy::DEFAULT_METHODS` = **8** of 823 declared MTProto methods; `:46` — *"a method absent from the list is refused by construction."*

**Not done** — the file is itself the open work list; no `- [x]` measures either.

**Blast: maximal** (the mirror's stated purpose). **Cheapness: medium** — a catalogue-edit task, the doc names the fix per row.

**First step** — take the largest single family (the `updateBot*` block, 20+ rows), declare each ctor in its catalog entry, re-run `php bin/generate-endpoint-coverage.php`, paste the count falling from 152 with `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php` still green at 175.

## 6. Invalidation signals arrive and are thrown away

**Verbatim** — `2026-10-05-notes.md`: *"it must be able to start ingesting new updatse plus requesting for live missing things it cant ingest because of fk insted of null fk"*.

**Evidence** — `TL_telegram_v227.tl` carries `updateUser user_id:long`, `updateChannel channel_id:long`, `updateChat`, `updateUserStatus` — an id and nothing else, i.e. "go re-fetch". All four are classified `unmodelled`. The only Telegram calls under the write path are `MtprotoChunkFetcher.php:33,51` (`updates.getState` / `getDifference`). `FetchQueue` is reachable only from `BackfillCommand.php:709` — an operator CLI. The missing parent is not repaired: `MirrorFactWriter.php:724` turns the FK violation into a clue string and drops the row.

**Blast: maximal** — precondition for #1 and #5. **Cheapness: cheap** — four constructors, one integer each.

**First step** — `tests/Ingest/InvalidationSignalTriggersRefetchTest.php`: feed `updateChannel channel_id:42` through the public ingest seam with a recording client; assert exactly one peer fetch is issued. Red today.

## 7. `docs/handlers.md:142` tells a host to set a config key that does not exist (D3)

**Evidence** — `grep -rn dedup_ttl src/ docs/ tests/` → 3 hits, all prose: `ReplayDedup.php:18` docblock, `docs/handlers.md:142`, and the ledger itself. `grep -n "handler" src/Laravel/config/teleframe.php` → no `handler` section.

**Why it survived** — `tests/Config/ConfigKeyRegistry.php` was built for *precisely this*: *"a config key that is declared, documented and read by nothing is a promise the code does not keep"*, and its docblock records the same bug fixed for `docs/backup.md`. But both its rot guards (`DeclaredKeyCoverageTest`, `DeadKeyRegressionTest`) only see keys that exist **on disk** — a key that exists only in a doc is invisible to both.

**Ledger** — `telegram-side-gap-analysis.md:246`: `| D3 | OPEN | — |`, no commit. **Cheapness: highest. Blast: low-medium.**

**First step** — either declare it and read it in `ReplayDedup`, or delete both mentions; then extend the registry with a doc→config direction so the next one cannot join.

## 8. S3 backup listing walks the entire bucket (Goal G, named 5 cycles ago)

**Evidence** — `grep -rn listByPrefix src/ tests/ bin/` → **exit 1, empty**. `S3GatewayContract.php:31` `public function list(): array`; `AwsSdkS3Gateway.php:94-99` builds `ListObjectsV2` with no `'Prefix'`.

**Not done** — `.brain/verbatim-goals.md:3741`, under *"Not started, named so it is not lost"*: *"**Prefix-scoped `S3GatewayContract::list()`** — measured at **55.6 ms per call with 50k objects in the bucket**, which is the SHIPPED configuration since the backup tier shares the hot cache's binding."* Goal E/F/I/J landed at `:3715`; G and H were not.

**Blast: high** (degrades `teleframe:backup history|verify|prune` alike). **Cheapness: very high** — one optional param, conditionally passed.

**First step** — `list(?string $prefix = null)` on the contract, `'Prefix' => $prefix` in the gateway when non-null, and the red test: `findMessagesByName()` must return the same result with unrelated-prefix objects present.

## 9. The "standing contract" the research was supposed to produce does not exist

`docs/decisions/consumption-surface-unsolved.md:104-105` names `.brain/evidence/2026-10-17-telegram-pain-research.md` and *"as the standing contract, `docs/reference/telegram-side-contract.md`"*. Both `ls` → **No such file or directory** (exit 2). `docs/reference/` holds only `telegram-passport-official.md`. The research itself landed in 10 committed evidence files indexed at `telegram-side-gap-analysis.md:208-219`, but the re-readable contract — the mechanism that makes the next omission findable by comparison rather than by the operator in production — was never written, and `check-claim-drift.php` (finding #2) is not in CI, so nothing flags the dangling pointer.

**First step** — write `docs/reference/telegram-side-contract.md` from `telegram-side-gap-analysis.md:163-181` (the ten guarantees), each carrying its citation and current status, then fix the two pointers.

## 10. Seven of nine schema analyses are unreachable from any index

`fidelity-audit`, `endpoint-coverage`, `null-fk-inventory`, `capability-method-matrix`, `mtproto-data-shape-map`, `ingest-stage-1-record`, `model-build-order` → **0** hits each in `docs/index.md`, `llms.txt`, `README.md`. Only `mirror-relation-graph` is reachable — and it is the one file the shipped code calls an **artefact** (`MirrorRelationPlan.php:31`). An agent told to use the repo's analysis is routed to the file that is wrong. Cheapest item on the list: add the 7 paths plus one test that every `docs/schema/` file appears in at least one of the three.

---

## What I read, and what I ruled out

**Read:** `AGENTS.md`, `master-goal.md`, `verbatims/teleframe-vision.md` (full, via `fold`), all 65 files in `.brain/verbatim/` — the cumulative archive reduced by extracting every distinct operator `>` line and collapsing pasted-plan blobs (8.3 MB → 2.1 MB of prose, read in full), `verbatim-goals.md` (all 9,683 lines; all 35 open boxes; goals 46.50–46.83), `verbatim-coverage.md` §11–§12, all four `2026-10-15-v1-full-friction-close-*` plan logs, both `docs/decisions/` files in full, `docs/schema/null-fk-inventory.md`, `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, `2026-10-17-host-install-coverage-audit.md`, the six V1 capability audits, `src/`, `.github/workflows/`, `.gitlab-ci.yml`, `composer.json`, and `gh run list`.

**Ruled out by measurement, not assumption:**
- **`UpdateDedup` unwired (D2)** — explicitly closed **"not a goal"** at `verbatim-goals.md:3502`.
- **Defect-hunt ledger C1 + C11 (both CRITICAL)** — **fixed**: `pendingTotal()` no longer uses `array_key_last` (`IngestConsumer.php:978` says so in its docblock); `ShouldDispatchAfterCommit` now on `UpdateStored`.
- **NEW-1 and D6** — FIXED, commits `482a5007` / `cff36653`, gated by `0fc5499a`.
- **D4** — WITHDRAWN, premise refuted.
- **The whole `teleframe-vision.md`** — every measurable clause ships: `findTF`/`HasTelegram`/`HasUserTelegram`, keyboard builder + `MenuRouter`, `MessageCompiler` → `bootstrap/cache/telegram-templates`, `Stage/`, `BotMap`, `App/`'s three login modes, `EchoEliminator`.
- **All six V1 capabilities exist and are provider-wired and tested** (V1.1 86, V1.2 78, V1.3 78, V1.4 82, V1.5 84, V1.6 81); wave 2 landed as `87ae69c2`. What is missing is proof they *work* from a host (#4), not the code.
- **ftp/rsync** — the operator's own *"the s3 is good"* (`verbatim-goals.md:1068`).
- **Goals 46.81 / 46.82 / 46.83** — excluded per instruction. Mutation/testing-discipline46.50–46.80 — closed. CI redness — excluded.
- **Embedded tgweb not committed** — correct: it bakes the operator's own API credentials into `dist/`; disclosing it would be a security regression.

**Also noted, not ranked, because they are operator-gated by the operator's own words:** browser E2E `/tg` (*"you cant validate it without me"*), the live Passport run (needs the owner's bot, `verbatim-goals.md:3743`), SEC-3 session revocation, and the 103-dialog backfill crawl.

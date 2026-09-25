# Inspection ledger — senior read-only test (2026-09-22)

- Static goal (plugin): anti-stop cycle driver — set 2026-09-22, never re-set.
- Dynamic goal (index): docs/verbatim-goals.md — Cycle I: full read-only senior
  inspection + test report stored in the project.
- Worktree: /home/me/Documents/projects/teleframe-inspect (branch
  inspection/2026-09-22-senior-test, HEAD 6de04a7e).
- Main tree (DO NOT TOUCH, read-only only):
  /home/me/Documents/projects/teleframe — other agent mid-cycle (dirty).
- Non-interrupt baseline: main-tree `git status --short` captured 2026-09-22
  before any work (first bash call of session). Will re-capture at the end for
  the untouched-proof.

## Waves

- Wave 1 (2026-09-22, 6 parallel inspectors):
  gates | hardrules | sec | arch | tests | wip
  Status file: .ledger/wave1-status.txt
- Wave 2: senior-tester synthesis -> docs/test-reports/2026-09-22-senior-inspection.md
- Wave 3: goal-verify (report vs reality, main tree untouched proof)

## Orchestrator inline actions (recorded "unless it has to" exceptions)

1. Worktree create + branch (env prep, 2026-09-22).
2. Vendor symlink (env prep).
3. Verbatim + goals-index files (Phase 0 — orchestrator duty per skill).
4. WIP snapshot capture from main tree (consistent read-only snapshot, atomic
   mechanical prep, secrets excluded: storage/ and .env* not copied).
## Wave 1 fan-in (all 6 COMPLETE, 2026-09-22)

- gates: composer verify PASS (1364 tests, phpstan OK), smoke PASS 45/45, Pg
  PASS (11 tests), regen idempotence PASS (run-2 byte-identical, manifest
  hash 0b5d3c1aa3d0). **CRITICAL: php -l FAIL — 11 files invalid PHP
  (`public mixed ${X,`) in src/Schema/Generated/Data/Methods/**, committed at
  HEAD, reproduced byte-identically by regenerate = generator bug, invisible
  to gates (phpstan excludePaths Generated/**, phpunit never loads them).
- hardrules: CLEAN — zero-regex ok, no committed .env/credentials,
  generated artifacts stamped, Redis keys + bind keys byte-exact, layer
  gap intact. Minor: methods-botapi.json lacks top-level layer key.
- sec: HIGH — /apiws vault terminal unauthenticated (VaultMtprotoAnswerer
  :195-202); MED — relay RSA size unenforced, ACTIVE global state, raw TCP
  secret-less open proxy leg, redeem TOCTOU, TLS no peer verify, WS frame
  length unbounded. Crypto primitives spec-correct.
- arch: 8 contract-drift findings, 0 missing/dead/PSR-4. MED: controllers
  in Dashboard/ not Services/ (AGENTS.md stale), EntityParser name
  collision; LOW: 7 undocumented commands + 13 undocumented modules.
- tests: ~200 methods in tests/{Store,Vault,Mirror,New} NOT in any phpunit
  suite (never run in CI, critical); VaultCommandTest fails when run
  directly; RelayPipeline zero direct tests; WIP tests orphaned.
- wip: patch applies cleanly; 2 HIGH (tf_accounts migration not in
  APP_OWNED_MIGRATIONS → regenerate --ship purges it; TelegramWebControllerTest
  needs gitignored tgweb/dist → CI red) + 4 MEDIUM.

Main-tree untouched-proof baseline: .ledger/baseline-status.txt +
baseline-diff.txt (captured 14:39). Verify byte-identity at end.

Nowledge Mem note: no nowledge MCP tools in this environment; ledger files in
this worktree (.ledger/) are the durable memory store for this cycle.

## Cycle II — FIX cycle (2026-09-22)

- Dynamic goal: docs/verbatim-goals.md Cycle II — fix all 43 findings.
- Worktree: /home/me/Documents/projects/teleframe-inspect (OWNED — fixes
  happen here; main tree stays READ-ONLY).
- Wave 1 ownership map (disjoint files, 7 parallel fix agents):
  FA schema-pipeline: W-01 W-04 W-43 | FB relay-auth: W-02 W-08 W-10 W-11 |
  FC transport: W-24 W-25 W-26 | FD test-infra (+nesting): W-03 W-05 W-06
  W-18 W-19 W-20 W-21 W-22 W-23 W-33 W-34 W-35 W-36 | FE account-state:
  W-09 W-12 W-17 | FF docs-config: W-16 W-27 W-28 W-29 W-30 W-31 W-32 W-42 |
  FG wip-patches: W-07 W-13 W-14 W-15 W-37 W-38 W-39 W-40 W-41.
  Status file: .ledger/wave2-status.txt
- Wave 2: fix-status appendix + full gate re-run (verification).
- Orchestrator "unless it has to": goal re-assert + verbatim/index appends
  (recorded above).

## Upstream-rate-limit note (2026-09-22, per user directive)

429 / 500 / admission errors during subagent dispatch are UPSTREAM provider
problems, NOT an instruction to throttle. The orchestrator ALWAYS dispatches
at full power (every independent agent in one parallel burst) and
re-dispatches failures immediately. First full-power burst of fix agents:
2 empty-result (treated as not-done), 5 errored (500/429/admission) →
re-dispatching all 7.

## 2026-09-24 RE-OPEN — full-verbatim-set coverage (user directive: "you suposed to follow all of my verbatims not only the last one")

- Prior session closed the static goal at a stop condition checked against ONLY the recent requests (#4/#5) in docs/verbatim.md. The user corrected: the cycle must follow ALL verbatims — the full set = docs/verbatim.md + 17 historical files under docs/verbatim/*.md (2416 lines total), never only the last one.
- Actions: static infinite goal RE-ASSERTED (set_goal, mode normal, no budget fields); new verbatim directive stored in docs/verbatim.md ("follow ALL verbatims" section); full-set extraction wave dispatched (5 parallel read-only subagents, one per date-slice):
  - slice1 2026-09-03/04/05 (task 7727705f)
  - slice2 2026-09-06/07/08 (task 42cb8f7a)
  - slice3 2026-09-09/12/13 (task 7b8ac02d)
  - slice4 2026-09-14/15/16 (task fa51a250)
  - slice5 2026-09-17..22 + requests #1-#5 (task b2fe5112)
- Each returns: covered-promises, uncovered-actionable candidates, false-completes, no-other-goal verdict, verification. Fan-in pending. Stop condition may NOT be claimed until the FULL set yields 3 consecutive empty extractions AND the double check covers every file.

## 2026-09-24 FULL-SET EXTRACTION FAN-IN — 5 slices, 1 real missed goal

- Slice 1 (09-03/04/05, task 7727705f): NO-OTHER-GOAL — package-split superseded by single-package consolidation; plan/spec artifacts exist (docs/superpowers/plans/2026-09-04-package-split.md); process entries only.
- Slice 2 (09-06/07/08, task 42cb8f7a): NO-OTHER-GOAL — merge/naming/schema-update skill/nutgram research all shipped (AGENTS.md single package, schema-update SKILL.md, unification spec cites graphify).
- Slice 3 (09-09/12/13, task 7b8ac02d): **ONE ACTIONABLE UNCOVERED GOAL** — 09-09 data-core metamodel ("all aspects of app uses the current core and generates upon it"; requests/validators/events auto-shaped; OO not YAML; PHP/Laravel). Never extracted, never implemented (no spec, grep 0 hits for validator-gen in src/). -> Cycle 9 appended to index.
- Slice 4 (09-14/15/16, task fa51a250): NO-OTHER-GOAL — 10 promises covered (NF5 mirror + curated migrations shipped BUT untracked in index -> index-coverage note; Redis-two = Cycle 4; backfill shipped).
- Slice 5 (09-17..22, task b2fe5112): NO-OTHER-GOAL — 6 covered by Cycles 2/4/5/6/8b; TStore shipped OUTSIDE index (plan 2026-09-20-telegram-store.md S1-S11 ✓, commit 506f5bc7) -> index-coverage note.
- FALSE-COMPLETES: none anywhere (all [x] carry tests/commits/evidence; Cycle 8/8a honestly open).
- Index updated: Cycle 9 appended + 2 index-coverage notes (NF5 mirror, TStore) so they are never re-extracted.
- Cycle 9 wave dispatched: gap analysis (task 1b517f52 -> docs/superpowers/specs/2026-09-09-data-core-gap-analysis.md) + OO design (task 93476e94 -> docs/superpowers/plans/2026-09-09-data-core-metamodel-design.md).
- STOP CONDITION STATUS: NOT met — this full-set run found a goal (streak 0/3 on the full set). The verbatim's own "ask me after" gate is next after the gap writeup.

## 2026-09-24 CRASH-RESUME — Cycle 9 re-dispatched at full width

- Session crashed 2026-09-24 ~15:49 mid Cycle-9 fan-in: gap analysis (task 1b517f52,
  child session 355) was CANCELLED before writing its spec; OO design (task 93476e94,
  child session 356) reported "completed" but its file never landed and its result was
  evicted with the crash (both task ids now unknown/evicted, session 356's delegation
  result not recoverable, no data-core* file exists anywhere in the repo — verified
  by find/grep 2026-09-24).
- Resume per skill Phase 8: static infinite goal RE-ASSERTED (set_goal, mode normal,
  no budget fields); verbatim + goals index + ledger re-read; STOP CONDITION still NOT
  met (streak 0/3); no user feedback pending (check_user_feedback clean).
- Wave CR-1 dispatched SAME message, full width, both tasks fresh (internal
  interruption → re-dispatch, never serialize):
  - gap analysis (task 106495d8-bff3-499f-8fe2-a19745ad595a)
    -> docs/superpowers/specs/2026-09-09-data-core-gap-analysis.md
  - OO design (task 2ae68fe2-117a-41d2-ba25-bdc9c10cdd7a)
    -> docs/superpowers/plans/2026-09-09-data-core-metamodel-design.md
  Both must PROVE the file on disk (ls -la + byte size) before COMPLETE — a "completed"
  marker without the file is the exact optimistic-failure the crash exposed.
- Next: fan-in CR-1 → honor the verbatim's own "ask me after" gate after the gap
  writeup lands (brief report: gaps + your-move choices, WAIT for the user).

## 2026-09-24 CR-1 FAN-IN — both deliverables on disk, verified by orchestrator

- Gap analysis (task 106495d8, child 378): COMPLETE —
  docs/superpowers/specs/2026-09-09-data-core-gap-analysis.md, 19,575 bytes,
  7 sections, 9 gaps (G1-G9), 10 open questions for user, first slice =
  4th emitter pass (ValidatorEmitter) on SchemaRegenerator.php:95-97
  consuming the 799 RPC method shapes → StageFormRequest::rulesFor()/
  StageValidator. Skeptical verification: agents rejected the prompt's
  inventory and re-read the pipeline (manifest counts, 24 ship migrations,
  218 mirror models, orphaned MigrationGenerator, sibling semantic-gate
  project mirrored vocabulary). ls output quoted by agent AND re-checked by
  orchestrator: -rw-r--r-- 19575 bytes, present.
- OO design (task 2ae68fe2, child 381): COMPLETE —
  docs/superpowers/plans/2026-09-09-data-core-metamodel-design.md, 24,908
  bytes, 8 sections, DataCore metamodel in MeRezaRezaei\Teleframe\DataCore\
  (src/Teleframe/DataCore/): Declaration layer (DataDeclaration/Field/
  Constraint + concrete Required|Integer|Enum|StringValue|DefaultValue|
  Range|Indexed|Relation), Obligation layer (Obligation abstract +
  Validation|Persistence|Event|Request obligations + pure
  ObligationFactory), Indication layer (Validator|Request|Event indications
  + IndicationFactory), DeclarationRegistry runtime map; regenerator 3→N
  passes (append Validator|Request|EventGenerator → Generated/Validators|
  Requests|Events, manifest counts grow, golden pin re-committed per wave);
  worked example = UpdateRoutingRule (tg_update_routing, act_on|store_only,
  unique triple) deriving all four obligations + generated Validator/Request
  (StageFormRequest one-rules web+stage)/RoutingRuleChanged event
  (UpdateStored-shaped DTO); first slice = metamodel + 3 emitters +
  RoutingRuleDeclaration + TlMirrorDeclarationFactory + tests, gates
  regen run1==run2 + diff -r + composer verify + smoke. Orchestrator
  re-checked: -rw-r--r-- 24908 bytes, present; git status shows exactly
  these 2 new files in docs/ (no other writes).
- COLLISION/cleanliness: agents read shared refs only; zero src writes;
  zero git operations; no regen/test runs (analysis+design only). The two
  parallel writers never wrote the same file.
- RULING (sequencing of Cycle 9): the entry's OBJECTIVE text + the verbatim
  plain reading ("figure out the gaps and later on write them somewehre and
  ask me after") establish the interaction gate AFTER the gap writeup and
  BEFORE deep implementation; the mission-plan step order (implement-then-
  ask) was agent-interpretation drift. Criterion (3) (first slice in code)
  is sequenced AFTER the user answers the ask gate. The ask gate fires NOW.
- STOP CONDITION: still NOT met (streak 0/3 on the full set). Next: brief
  management report (gaps + your-move) → WAIT for user decision.

## 2026-09-24 CYCLE 9 STEP 3 — USER ANSWERED THE ASK GATE: "GO WIDER"

- User decision (decision card): Cycle 9 → "Go wider" (Validators + generated
  *Request FormRequests + Obligation skeleton in one wave, per the design plan's
  §5 first-slice scope = metamodel + 3 emitters + routing-rule proof); Cycle
  8/8a browser E2E → "for now its not important" (PARKED, still open in index).
- Implementation wave (6 parallel agents, ONE message, disjoint ownership,
  collision map pre-built from plan §1-§5 file layout):
  - 675658ab A1 Declaration layer + Declarations (Field, DataDeclaration,
    Constraint×8 + Unique, DeclarationRegistry, RoutingRuleDeclaration,
    TlMirrorDeclarationFactory) — src/Teleframe/DataCore/Declaration|Declarations/
  - 51e2cd23 A2 Obligation layer (Obligation×4 + ObligationFactory) —
    src/Teleframe/DataCore/Obligation/
  - 02d139d6 A3 Indication layer (Indication×3 + IndicationFactory) —
    src/Teleframe/DataCore/Indication/
  - cd0edceb A4 emitters ×3 (Validator|Request|EventGenerator) —
    src/Schema/Generator/{3 new files}
  - 1df5e959 A5 regenerator cluster (SchemaRegenerator pass-list rewrite,
    Manifest counts, golden test bands, new DataCoreReGenerationTest; pin
    re-pin DEFERRED to gate wave — value unknown until regen runs)
  - f8bd95f8 A6 DataCore tests (Constraint|DeclarationRegistry|
    ObligationFactoryTest) — tests/DataCore/
- Boundary decisions (collision + cleanliness): config/teleframe.php is DIRTY
  (relay work) → emission dial HARDCODED this slice (business declarations
  always + curated-methods surface), config key deferred; all agents write to
  the plan-pinned API, not the sibling files; per-leaf verification = php -l
  own files only; no regen/phpunit/phpstan until fan-in (Wave B gate).
- Next: fan-in Wave B → gate-runner agent runs plan §5 acceptance (php -l,
  bin/regenerate run1==run2 + diff -r, phpunit tests/Schema tests/DataCore,
  composer verify, standalone-smoke) + golden manifest re-pin → commit slice.

## 2026-09-24 USER DIRECTIVE — LONG GATES GO TO GITHUB CI VIA gh (verbatim-recorded)

- User: "you mmust put these long tests and such like these things into github
  ci using gh command add this fact into verbatims to let you act correct
  insted of long waits" → appended to docs/verbatim.md as a dated directive.
- CI action taken: .github/workflows/run-tests.yml gained `workflow_dispatch`
  + a `regen-idempotence` job (two temp regen runs byte-identical + committed
  Generated/ no-drift check + focused tests/Schema tests/DataCore phpunit).
  composer verify + smoke already run by the existing matrix on main/PR.
- Loop behavior change: long gates now = git commit slice on a feature branch
  → push → `gh workflow run` → async polling; orchestrator never blocks in
  long synchronous waits for gates.
- Wave-interruption event: 4 of 6 Cycle-9 agents were canceled mid-run by a
  parent cancellation (session interruption); A2+A3 had already landed in
  full; A1/A4/A5/A6 resumed via resume_delegation (same task ids, prior
  context intact). Disk survey at interruption: A1 partial (4/10 constraints),
  A4/A5/A6 empty; post-resume survey: emitters + tests/DataCore landed and
  php -l green, A1 + A5 still writing.

## 2026-09-24 CYCLE 9 SLICE GATE — WAVE B (verification + CI dispatch)

- Bootstrap regen runs (bin/regenerate, async): 3 files emitted per run
  (business-only surface — curated-methods.json holds METHOD names vs the
  registry's TYPE declarations → curated TL dial matched nothing; that gap is
  plan §6 Wave-2 territory, recorded). Layout bug caught: emitters returned
  'Validators/X.php' while the pipeline wrote into Generated/Validators →
  doubled dirs (Validators/Validators/X.php); fixed by making emitters return
  bucket-relative paths (matches DtoGenerator 'Types/X.php' convention).
- Manifest 'sources' regression: SchemaRegenerator:141 wrote the bucket-loop's
  last map (Events => path=>content) into manifest['sources'] because the
  loop reassigned $files (variable shadowing). Fixed: $schemeFiles captured
  before the loop; sources back to ['TL_mtproto_v1.tl', 'TL_secret.tl',
  'TL_telegram_v227.tl'].
- phpunit tests/Schema tests/DataCore round 1: 6 failures → 3 root causes:
  1) DefaultValue dual-track contract (plan §1 'sometimes' marker in
     laravelRules() vs §4 generated map dropping it): my inline impl returned
     [] taking the shortcut; reverted to ['sometimes'] + the EMITTER drops it
     (ValidatorGenerator::constraintRules skips the raw 'sometimes' before
     var_export — first attempt compared the var_exported literal and never
     matched). Also fixed DefaultValue::check() → true ("a default never
     rejects"). 2) Range::laravelRules() emitted 'numeric' — plan comment
     leads with 'between:'; dropped 'numeric' (guard stays in check()).
     3) ObligationFactoryTest::obligationRows returned NUMERIC rows →
     array_column($rows,'kind') = [] always; made rows associative.
  4) Golden pin: I had pinned the manifest 'hash' FIELD (Manifest::hash =
     sha256 of compact ksort'd manifest minus 'hash') but the test pins
     sha256 of the manifest FILE BYTES → re-pinned to file-bytes hash.
- Regent determinism confirmed: two consecutive regen runs + the golden
  test's own temp-double-run all reproduce the committed manifest
  byte-for-byte. Generated UpdateRoutingRuleValidator matches plan §4 oracle
  exactly (priority => ['integer','between:0,255'], mode =>
  ['required','in:act_on,store_only'], ...).
- COMMITTED manifest pin moved 9f1d33… → fcb5007d75641e… (wave gate value).
- Commit b28d0ac4 on branch cycle-9-data-core (44 files, +3131/−15): slice =
  DataCore src+tests, 3 emitters, regenerated Generated/{Validators,Requests,
  Events} + manifest, golden tests, docs/verbatim.md directive, CI workflow,
  plan+spec deliverables, ledger. Pushed to origin/cycle-9-data-core.
- CI: gh workflow run run-tests.yml --ref cycle-9-data-core → run
  36012440489 (workflow_dispatch) — verdict pending (async watch).

## 2026-09-24 RELEASE-SCOPE VERBATIM ARRIVAL — archive + reindex (user handoff)

- User handed the 2026-09-24 release-scope verbatim (5 deliverable areas:
  notification/logger core, telegram-as-backup-store, any MTProto activity
  user+bot, telegram passport login, bot/user app framework with facade).
  Stored WHOLE (spelling-only) per verbatim-goal-anchoring skill: appended
  block to docs/verbatim.md + dated snapshot
  docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md.
- Reindex: completed the 09-24 rows in the verbatim index table — also
  snapshot the two earlier 09-24 directives that lacked dated files
  (2026-09-24-follow-all-verbatims.md, 2026-09-24-ci-gates-via-gh.md);
  coverage ledger §6 (N1-N3, total 287 entries / 18 message-days).
- Extraction deferred to the next boundary (Cycle-9 completion): the new
  bot/app framework builds ON the data-core foundation; full-set read of ALL
  verbatims (incl. N3) at that boundary, then the extraction subagent.
- Goal plugin: static infinite goal present (startup gate ✓), resumed.
- CI state (cycle-9-data-core): phpstan fix 49f940e6 dispatched → run
  36014865828 (Backup RestorerTest flake re-check) still watched async;
  regen-idempotence + PG + phpunit already green, only the 1 flaky Backup
  test differs between legs (pre-existing, mainline file, passed minutes
  earlier on the same leg).
- **CI GREEN 2026-09-24: run 36014865828 (head 49f940e6) = success on ALL
  jobs** — the RestorerTest flake did NOT reproduce → confirmed one-off
  runner flake, not code. Cycle-9 acceptance gate CLOSED; check mark +
  CR-2 COMPLETE evidence written to docs/verbatim-goals.md Cycle 9 entry
  (all 4 criteria satisfied; ASK-gate satisfied by the user's continued
  steering, not by a no-op wait).
- **Watch-pattern correction (user directive 2026-09-24, "the ci must not
  stop you"):** the gh-run-watch PTY blocked the loop — KILLED. CI is
  fire-and-forget from now on: record run id → continue → one-shot
  `gh run view --json status,conclusion` at the next natural boundary.
  No more PTY/tmux watchers for anything (in-harness continuous-watching
  rule).
- Next-goal extraction subagent dispatched (codeg task bc03a5e6-e3bc-4560-9f24-4f06d26af899):
  full raw archive read (docs/verbatim.md + all 20 dated files) + goals
  index (Cycles 1-9 + index-coverage notes) + reality facts (Cycle-9 done,
  N3 release-scope verbatim present, TStore covers backup-store area 2)
  → expected next mission: notification/logger core (N3 area 1).

## 2026-09-25 DIRECTIVE E — archive completeness and failure repair

- Independent audit (the two earlier audit task records were evicted/unknown):
  25 dated files exist, all 25 have concrete index rows, and the newest file
  contains the complete eight-directive raw set. The generic `docs/verbatim/*.md`
  reference is documentation, not a file reference.
- Concrete documentation failures found and repaired: stale Cycle 13 checkbox;
  stale coverage counts ending at 2026-09-24; stale "17/18 dated files" wording;
  Directive E still marked pending; final report missing the post-closure audit.
- Remaining unchecked goals are browser-visible E2E entries explicitly classified
  as user-owned in `docs/verbatim-report.md`; they were not silently marked done.
- Fresh gates: `composer verify` 1977/30616, 0 failures, PHPStan clean; standalone
  smoke exit 0; PostgreSQL 11/144; changed PHP lint clean; `git diff --check` clean.
  The PG run emitted only the known database-collation-version warning.
- No source or test repair was required: the current relay/vault WIP passed all
  executed gates. No reset, stash, or unrelated-file overwrite was performed.

## 2026-09-25 — Security remediation wave (SEC-1/2 landed, SEC-3 user-gated)

- Independent final-extraction agent `ses_f2740b6` re-read the 2026-09-24 N4
  security directive ("no real telegram session should not get into client")
  and found the repo had broken its own rule: the user's pasted SQLSTATE error
  in `docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md`
  (lines 83 and 94) carried a real 1080-char session string twice, same value
  (sha256 prefix e11de7e8d857). This is the one finding that outranks the
  earlier "no other goal" verdict from agent `ses_f2740ac`.
- SEC-1: both occurrences replaced with
  `[REDACTED-TELEGRAM-SESSION-CREDENTIAL sha256:e11de7e8d857]`; byte delta
  -2044 = exactly 2 x (1080 - 58), proving nothing else in the verbatim moved;
  provenance note added to the file header. Working tree: 0 occurrences.
- Blast radius: 23,350-object scan found the value in exactly 2 blobs (both
  committed versions of that one file), reachable from main, origin/main,
  origin/cycle-9-data-core, origin/cycle-10-notify,
  origin/inspection/2026-09-22-senior-test and the two local
  archive/2026-09-21/* refs (commits c5727f00, 1d9f33f2). Not redacted there:
  history rewrite is destructive and the remote is shared.
- SEC-2: new `bin/scan-credentials.php` (plain PHP, no deps) fails on base64
  runs >= 200 chars and on committed .env files, reports only path/line/length/
  sha256 prefix (never the value), and is wired as the first step of
  `composer verify` plus a new `credential-guard` job in a new `guard` stage in
  `.gitlab-ci.yml`; AGENTS.md Gates/hard rule updated. Six behaviours verified
  on a throwaway repo; repo scan clean over 4483 tracked files.
- SEC-3 left `[ ]` and marked BLOCKED: session revocation (owner-only) and
  history purge (needs explicit approval for a shared remote). GitHub repo is
  PRIVATE (isPrivate: true), so this is not a public leak.
- Cycle 14 (media-hash reference publish) landed in W1: `MediaReference`,
  `TelegramStoreChannel::sendReference`, and `StoreService::publishByReference`
  now republish an indexed Telegram document by `file_reference` with zero
  upload-part calls; the service fails loudly for an unindexed message and
  never falls back to re-upload. Added three focused Store tests, a
  `MediaReference` smoke check, and its `PlainPhpLoadTest` lockstep assertion.
  Evidence: focused + standalone **38 tests / 107 assertions OK**; standalone
  smoke exit 0; `composer verify` **1994 tests / 30683 assertions / 10 skipped,
  PHPStan level 5 no errors, smoke exit 0**; PG **11 tests / 144 assertions OK**;
  PHP lint clean; credential guard clean over 4483 tracked files; `git diff
  --check` clean. The PG run emitted only the known collation-version warning.
- Stale docs repaired in the same pass: coverage N3 "areas 2-5 remaining" ->
  all five areas landed (with real commit citations, area 5 wave 2-3 recorded
  as in-plan follow-ups and verified absent, not fabricated as delivered);
  N2 GitHub-Actions row marked superseded by the GitLab switch; N4 row gained
  the SEC-1/2/3 remediation record.

# Extraction round 2 — Lens A (operator-intent sweep)

## Candidate mission: refuse frameless updates in `UpdateIngestor` (the LOSS defect)

### VERBATIM SLICE:

Operator's words, in two places, naming the same pain:

- `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:70-77` —
  *"in fact it's a core package that is going to let me make programs of telegram using
  it it supposed to have this concern to handle the telegram part for me and just give me
  a facade in codes to call for what i want from it."*
- `.brain/verbatim/2026-10-17-notes.md:386` —
  *"i have a problem with this app i cant get rid of and its how one developer suposed
  to use the teleframe in its app for example think he wants to make a telegram bot it
  will be lost due to state of user messages and the handler might handle it again or
  is it going to be api call since we made a lot of tools that was the hard part now
  the easeir part is unsolved and first i need you to ocnfirm my words"*
- `.brain/verbatim/2026-10-17-notes.md:392` —
  *"my pain is how to make a code that solves telegram side of any app and lets dev
  focus on the actaul app so any of these are the programing design we should have
  answer for"*
- `.brain/verbatim/2026-10-17-consumption-surface-testing-speed.md:1` (operator's
  directive that the research be stored and the fixing follow) —
  *"store these porblems in docs then its not the first time i am facing such these
  problems it means we failed to predict what is the telegram side of any app and we
  might mised a lot more … this must be real research use skills for it and act like
  porfessional industry level work"*
- `.brain/verbatim/2026-10-17-notes.md:770` —
  *"ok store in brain and lets get on fixing"*

The research phase of that directive is complete and stored:
`docs/decisions/telegram-side-gap-analysis.md` (175 requirements + 17 lessons) and
`docs/decisions/consumption-surface-unsolved.md` (three confirmed defects). The
**fixing** phase is not. This mission is the first of those three: the LOSS defect.

### OBJECTIVE:

Make `UpdateIngestor` refuse to ingest an update that carries no producer frame
identity, instead of keying the row on the payload's own content. Two identical
messages currently share one key and the second overwrites the first (along with its
~14 child tables). Refusing forces every caller onto the committed-row path
(`CommittedRowSink::handleCommitted()`, which mints `producer:<accountId>:<fromPts>:<ordinal>`),
which is the only identity that distinguishes two identical messages. Loud refusal,
not silent overwrite, so the defect cannot recur invisibly.

### SUCCESS CRITERIA:

- `UpdateIngestor::writeUpdate()` no longer calls `contentIdentity()` as a fallback:
  when `$frameId` is null/empty AND no ambient frame is open (`self::$frame` is null),
  it throws `\InvalidArgumentException` naming the missing frame, matching the
  `AppDefinition::refuseUnrepresentableName()` posture for unrepresentable input.
- `contentIdentity()` is removed (or left as a dead private method deleted); the
  three identity kinds collapse to two: producer frame, and method+response (for
  `ingestResponse`).
- `ingestResponse()` still mints its own identity from method+response (it already
  does), so responses keep working without a frame.
- `Teleframe::ingest()` (the manual facade, `src/Teleframe/Teleframe.php:71`) either
  mints a frame per call or refuses; a refusing facade must throw loudly, never
  silently drop.
- `IngestConsumer` and `RedisStreamSink` are unaffected: they already supply a frame
  (`$frame` at `RedisStreamSink.php:173`).
- A red→green test: two identical `updateNewMessage` payloads ingested without a
  frame must NOT collapse to one row — the first call refuses (or, if the facade
  mints a frame, two distinct rows survive). The existing
  `ProducerFrameIdempotencyTest` (two different frames, same bytes → two rows) stays
  green; a new test asserts the refusal path.
- `composer verify` targeted gates green: `tests/Ingest` + `tests/Bus` + `phpstan`
  level 5 on `src/Teleframe/Ingest`.

### WHY NOT ALREADY COVERED:

Checked the goals index (`.brain/verbatim-goals.md`, 12 118 lines) for the three
defects named in `docs/decisions/consumption-surface-unsolved.md`:

- `grep -n "contentIdentity" .brain/verbatim-goals.md` → 0 hits (D1 never extracted).
- `grep -n "UpdateDedup" .brain/verbatim-goals.md` → 1 hit, explicitly ruled OUT as a
  goal (line 3513: "confirmed dead, and correctly so; not a goal" — deletion, not a
  goal).
- `grep -n "IncomingMessage\|hydrated object\|one-call surface" .brain/verbatim-goals.md`
  → 0 hits (D3 never extracted).
- `grep -n "consumption" .brain/verbatim-goals.md` → only a shard-timing note
  (line 8429), no goal.

The later cycles (38, 39) extracted adjacent but distinct goals (forwardKey mass-drop
for `TfUpdate`/`TfMessage`, `messageService` raise on ingest, search-index truncation)
and each is check-marked done. None of them touches the frameless identity path in
`writeUpdate`. The `contentIdentity()` fallback is still live at
`UpdateIngestor.php:1427-1430`.

### FILES:

- `src/Teleframe/Ingest/UpdateIngestor.php` (primary: `ingest()`, `ingestBatch()`,
  `writeUpdate()` frameless branch, `contentIdentity()`)
- `src/Teleframe/Teleframe.php:71` (`ingest` facade)
- `src/Teleframe/Bus/RedisStreamSink.php:173` (already supplies a frame; verify only)
- `src/Teleframe/Bus/IngestConsumer.php` (already supplies a frame; verify only)
- `tests/Ingest/UpdateIngestorTest.php`, `tests/Ingest/ProducerFrameIdempotencyTest.php`
  (update expectations; add refusal test)
- `tests/Bus/IngestConsumerTest.php` (verify still green)

### VERIFY:

```bash
timeout -k 5 300 vendor/bin/phpunit tests/Ingest/UpdateIngestorTest.php tests/Ingest/ProducerFrameIdempotencyTest.php
timeout -k 5 300 vendor/bin/phpunit tests/Bus/IngestConsumerTest.php
timeout -k 5 120 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Ingest
```

### SCOPE NOTE:

- D2 (wiring `UpdateDedup`) is deliberately excluded: the index already records it
  as "confirmed dead, correctly so; not a goal" (line 3513). `MirrorFactWriter::placeRow()`
  now converges at the row via `updateOrInsert`, so a payload-hash dedup in front
  would be a weaker second mechanism that could drop legitimate edits.
- D3 (one-call surface / `IncomingMessage` hydrated object) is excluded as a
  separate, larger mission: it touches `Handler\Update`, the dispatcher, and every
  host handler signature. It should be its own extraction once D1 lands, because
  D1 removes the silent-overwrite that makes "is this new?" meaningless.
- `ingestBatch()` with no frame: with this change, each member that is an `update*`
  ctor refuses. Callers that batch bare updates must pass a frame per batch or
  accept the refusal. This is intended — a batch sharing one frame is the documented
  contract (`ingestBatch` docblock).

## Sweep evidence (lens A)

### Dated files read (all 69 in `.brain/verbatim/`)

Listed via `ls` sorted; sizes/line counts recorded in the session working notes.
Small files read in full (≤ ~100 lines or explicitly curated verbatims):
`2026-09-03-teleframe-origin.md`, `2026-09-05-engine-extraction.md`,
`2026-09-08-consolidation.md`, `2026-09-12-telegram-relational-migrations-and-package-structure.md`,
`2026-09-13-framework-vision-and-skill-seeding.md`,
`2026-09-15-mysql-truth-false-positive-fix-and-domain-curation.md`,
`2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md`,
`2026-09-17-update-state-backfill-full-history.md`,
`2026-09-18-gap-sweep-queries-depth-and-proxy-tunneling.md`,
`2026-09-19-os-stop-resume.md`, `2026-09-21-harness-app-fact.md`,
`2026-09-22-company-account-hot-reload-listen-react.md`,
`2026-09-22-senior-inspection-requirement.md`,
`2026-09-23-fix-wave-completion-merge-and-rescan.md`,
`2026-09-24-ci-gates-via-gh.md`, `2026-09-24-follow-all-verbatims.md`,
`2026-09-24-notification-logger-backup-and-bot-framework.md`,
`2026-09-24-security-directive-no-session-in-client.md`,
`2026-09-24-separation-of-concerns-package-vs-laravel.md`,
`2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md`,
`2026-09-28-notes.md`, `2026-09-29-session-crashes.md`,
`2026-10-01-full-shape-method-map-models-ingest.md`,
`2026-10-01-nf5-integrity-first-and-v1-v2-boundary.md`,
`2026-10-02-ingest-flow-vision-and-live-account.md`,
`2026-10-02-nf5-mirror-correctness-is-the-core.md`,
`2026-10-05-copy-telegram-not-design-the-database.md`,
`2026-10-10-structure-then-remove-generators.md`,
`2026-10-12-two-repo-git-flow.md`,
`2026-10-15-v1-what-i-asked-for-version-one.md`,
`2026-10-17-consumption-surface-testing-speed.md`,
`2026-10-17-testing-discipline-not-test-speed.md`,
`2026-10-17-testing-industry-research.md`,
`2026-10-18-version-one-set-as-goal.md`,
`2026-10-20-telegram-multi-session-architecture.md`,
`2026-10-21-proxy-support.md`,
`2026-10-22-public-history-leak.md`.

Large notes files (2026-09-04, 2026-09-06, 2026-09-07, 2026-09-09, 2026-09-14,
2026-09-20, 2026-09-21-notes, 2026-09-22-notes, 2026-09-23-notes, 2026-09-24-notes,
2026-09-25-notes, 2026-09-26-notes, 2026-09-27-notes, 2026-09-29-notes, 2026-09-30-notes,
2026-10-01-notes, 2026-10-02-notes, 2026-10-03-notes, 2026-10-04-notes, 2026-10-05-notes,
2026-10-06-notes, 2026-10-07-notes, 2026-10-08-notes, 2026-10-09-notes, 2026-10-10-notes,
2026-10-11-notes, 2026-10-12-notes, 2026-10-13-notes, 2026-10-14-notes, 2026-10-15-notes,
2026-10-16-notes, 2026-10-17-notes) were grepped (not full-read) for imperative
keywords: `i need`, `we must`, `make it`, `fix`, `do not`, `research`, `store it`,
`set goal`, `lets get`. The only directives found that are not already goals and are
agent-executable are the consumption-surface fixing phase (D1/D2/D3) and the testing
standards fixing phase. D2 is ruled out (index line 3513); the testing-standards fixing
phase is largely absorbed by the L5 differential lanes already landed (46.73-46.75) and
the mutation work (Cycle 17 / follow-up). D1 is the concrete, unimplemented, agent-executable
remainder.

### Directives ruled out

- Schema mutation slices ("Make every Schema mutation slice measurable") — in flight in
  a parallel lane (explicitly ruled out by task).
- SEC-3 (purge receipted blobs from pushed history) — owner-gated, destructive.
- Browser E2E for `/tg` — owner-gated ("you cant validate it without me it needs
  interaction").
- Revoking a live Telegram session — owner-gated.
- Anything already `[x]` in the index.
- Requests for the operator to answer a question — never a mission.
- `UpdateDedup` wiring — ruled out in index (line 3513).
- `MessageSearchIndexer::reindexAccount()` entry point — ruled out four consecutive
  rounds (index).
- `tf_messages_service` raise on ingest — fixed (Cycle 39, Goal J, `9d4a5c46`).
- Forward-key mass-drop (`TfUpdate`/`TfMessage`) — fixed (Cycle 39, Goal I, `43cd235d`).
- Search-index truncation — fixed (Cycle 38, Goal C, `68241205`).
- S3 manifest sealing — fixed (Cycle 39, Goal F, `61bad71d`).

### Greps run against the index

- `grep -n "contentIdentity" .brain/verbatim-goals.md` → 0
- `grep -n "UpdateDedup" .brain/verbatim-goals.md` → 1 (line 3513, ruled out)
- `grep -n "IncomingMessage\|hydrated object\|one-call surface" .brain/verbatim-goals.md` → 0
- `grep -n "consumption" .brain/verbatim-goals.md` → 1 (line 8429, shard-timing note only)
- `grep -n "forwardKey" .brain/verbatim-goals.md` → 0 (Cycle 38 doc text, fixed in 39)
- `grep -n "\- \[ \]" .brain/verbatim-goals.md` → remaining items are process/owner-gated/
  in-flight (enumerated above)
- `.brain/verbatim.md` (81 352 lines) grepped for `main-agent note` → last entry
  2026-10-20; no newer directives beyond the dated files.
- `master-goal.md` read: active goal is "Fix mutation testing hollow runs" — orthogonal.
- `verbatim-coverage.md` read: coverage ledger complete through 2026-10-21.
EOF
echo written
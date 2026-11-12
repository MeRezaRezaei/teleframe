You are taking over Task 2.2 of the NF5 mirror-correctness plan in repo /home/me/Documents/projects/teleframe. A PRIOR implementer worked this task for 87 minutes and its agent was then killed (`child_rejected`), leaving UNCOMMITTED work in the tree. You own it now.

READ FIRST — the requirements, with exact values:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-brief.md

## THE RESIDUE IS GOOD AND GREEN — but it is NOT FINISHED. Do not restart. Do not trust it.

HEAD is `b768b050`. Nothing was committed by the dead lane. The working tree holds 27 modified files + 1 new file (`src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php`). I verified all of it myself:

**VERIFIED WORKING (do not redo):**
- RED GATE `tests/Store/MessagePeerScopedPrimaryKeyTest.php` = **OK (7 tests, 156 assertions)** — it was `Tests:7 Assertions:12 Errors:1 Failures:2` before. The deliverable is met.
- `tests/Console tests/Ingest tests/Schema` = **616 tests / 20169 assertions / 0 errors**, 1 pre-existing skip.
- `tests/Pg` = OK (11 tests, 146 assertions).
- `php -l` clean on every dirty file.
- DDL widened on `tf_messages` + all children; models gained the shared `ResolvesMessagePeerScope` trait; write keys and the search index aligned; peer-scoped deletes and cache-forgets implemented; the two Task 2.1 pin tests updated as the deferral discharged; the shipped catalog now carries `"scoped_by"` on the messages entry.
- Dial pins are both 34 with 34 migration files on disk — CORRECT, because no migration was added; existing ones were edited in place.

**NOT VERIFIED — the reason you exist:**
1. **No test proves the WRITER derives `peer_type` from a real wire payload for a `message`.** The RED gate writes rows with an EXPLICIT `peer_type`, so it proves the key SHAPE, not the DERIVATION. If the writer cannot fill `peer_type` for a real payload, every message row silently lands with `peer_type=0` — which is exactly the `0/0` corruption this repo already fixed once on 2026-10-02. Task 1.2 made `unmappedClues` FATAL in the ingest gate, so this must be proven, not assumed. Write the test that drives a real wire-shaped message payload through the writer and asserts the peer columns land with the right VALUES.
2. **The scope question is unsettled and you must settle it against the TL, not against anyone's relay.** The shipped catalog declares `["peer_type","peer_id"]`. I relayed `peer_id`-only, based on a Task 2.1 reviewer's reading that `message.peer_id:Peer` is a bare `long` on the wire (`src/Schema/schema/sources/TL_telegram_v227.tl:121-122`) so `peer_type` would have no payload source. The dead lane chose otherwise. Meanwhile `tests/Schema/MirrorScopedKeyDeclarationTest.php:294` asserts a TEMP fixture catalog carrying `['peer_id']`. Read the TL yourself, read what the writer actually produces for a `message`, and decide with evidence. If `peer_type` genuinely has no source, a `scoped_by` containing it is a fabrication of the same class Task 2.1 was ordered to stop. Whatever you conclude, the shipped catalog, the fixture, and the comment that explains them must AGREE — and the comment must carry the measurement.
3. **Phase C may be incomplete.** The priority table's other groups — `tf_dialog_filters_{pinned,include,exclude}_peers` (the TL field is `Vector<InputPeer>`, a SET keyed today by slot ordinal, so a reorder silently reassigns peers), `tf_todo_lists`/`tf_todo_items`, `tf_admin_log_events` (scope ABSENT from the TL — leave it out of `MirrorResultPolicy::DEFAULT_METHODS` and record why), `tf_bot_infos` + children, `tf_forum_topics` (whose `peer` is the topic AUTHOR, not the forum) — plus the `position` column widening (it is `TINYINT` in `MirrorTableResolver.php:391` and `integer` in the DDL; a message with more than 127 entities overflows). Establish what is actually done, by measurement, and finish what is not. The new `tests/Schema/MirrorScopedKeyCorrectnessTest.php` with reorder-survives cases was specified and may not exist — check.
4. The dead lane's last words were "Let me check what the other 70+ errors are first". The "70+ errors" were most likely the PG/regen suites run WITHOUT their opt-in env — `tests/Pg` passes for me unaided. Confirm that rather than assuming it, then chase whatever is genuinely broken.

## Rules

- **TDD, RED first.** The RED gate already exists and is already green; that is your starting point, not your finish line.
- **Never weaken an assertion and never fix a test to match the code.** If a test encodes a defect, correct the FIXTURE and say why in the docblock; leave the assertion strength intact or raise it. The prior lane did exactly this correctly on the gate's fixture — it found the expected array was written in magnitude order (-500, -100123, -100999) which no ascending sort produces, and corrected the fixture while keeping all three expectations. Follow that precedent.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex. Use `str_contains`, `in_array`, `str_ends_with`, `substr`.
- **`ShippedStoreSchema` leaves SQLite's `PRAGMA foreign_keys` OFF.** Any test depending on FK enforcement or on a NOT-NULL-without-default column MUST assert the pragma is on.
- **Comment density with a CORRECT measurement is a REQUIREMENT.** A comment carrying a wrong number is a defect — it is the failure class that let this project's gate print "Integrity OK" while rows vanished.
- **The dial ratchet is a ratchet, not a freeze.** If you add a migration, move BOTH pins together (`CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php`, `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php:135`) with the reason in EACH test's own comment. Never delete a pin to make a count pass.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Never print a session value, `access_hash`, or DB password.
- Stage explicit paths; NEVER `git add -A`. Commit as new commits — the residue is uncommitted, so your first commit legitimately includes it.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate` / `teleframe:daemon`.** Operator-only, never automated.
- Do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` — Task 3.1 owns it and a HIGH-severity defect there is already carried into that task.

## Report

APPEND to the existing report file (read it first — it holds the dead lane's measurements, which are still useful):
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md
Add a clear "Takeover" section stating: what you verified in the residue, what you changed, your evidence on the `peer_type` scope question WITH the TL citation, exactly which priority-table groups are done vs outstanding, and every deviation with its reason.

YOU MUST NOT DISPATCH ANY SUBAGENT.

RETURN ONLY: status (DONE / DONE_WITH_CONCERNS / NEEDS_CONTEXT / BLOCKED), commit shas, one-line test summary, your ruling on the peer_type scope with the TL line that settles it, which priority-table groups are done vs outstanding, and concerns. Under 20 lines.

I'll start by reading the brief and the report file.

No report file exists yet. Let me investigate the TL and the residue in parallel.

Now let me establish the baseline. Running the specified suites.

Found it — the "70+ errors" were **77 phpstan errors**, not the PG suites. Let me classify them.

Now I have the TL evidence. Let me start with the RED test for gap #1 — the derivation proof.

Now I'll write the derivation test (gap #1). RED first.

The test found a real defect plus a bug in my own loop. Fixing both.

Now the real production defect — `$payload['peer_id']` with no null guard:

Derivation proven (8 tests, 28 assertions). Now fixing the 77 phpstan errors — the dead lane's known failure.

Now the two dead methods I removed had a docblock making a **false claim** about the trait. Let me correct the trait's own docblock to match reality, then fix the remaining phpstan errors.

77 → 64. The bound is still too narrow (invariance). Let me iterate fast on a single file.

Invariance makes every "bound" approach impossible. The correct shape is a void mutator with the call site keeping its own concrete relation. Let me verify the wildcard bound works first.

Wildcard bound works. Full phpstan:

Now let me correct the trait's docblock, which currently describes the bound incorrectly:

Now fixing the orphaned docblock defect in `RelationIntegrityTest` (the residue stacked two docblocks, orphaning `foreignKeys()`'s):

phpstan **77 → 0**. Verifying the test suites still hold:

Now Step 3 — the reorder-survives test for the peer-SET tables. First, measuring what the writer actually produces there.

Now the Step 3 test. Let me check the schema helper available for the peer-SET migration.

The brief's stated "reorder" case actually passes a slot key. Let me verify what genuinely distinguishes the two keys before writing the test.

Confirmed. The real defect is **removal+shift**, not reordering. Writing the test:

Three bugs in my own test. Fixing — the TL reading must be corrected, not weakened.

Now the `channels.getForumTopics` correction — the TL says `peer:InputPeer`, not `channel:InputChannel`:

Found it — a substring false positive: `saved_peer_id:flags.28` contains `peer_id:flags.`. Correcting the assertion, not weakening it:

Now group 4's requirement: `channels.getAdminLog` must be absent from `DEFAULT_METHODS`.

Group 4's "record why" is missing. Adding the exclusion note and pinning it:

My probe disproved my own claim: a peer key alone fixes the **duplicate** but not the **stale** row. Correcting the test to prove the real contrast:

Now the full verification sweep before committing:

All gates green. Now the report:

Now committing — staging explicit paths, no `git add -A`:

**DONE_WITH_CONCERNS**

**Commit:** `234b1c8b` (single commit; the residue is uncommitted so it legitimately rides along). Working tree clean.

**Tests:** full suite 4002/44075 assertions, 0 failures, exit 0 · phpstan **77 → 0** · tests/Pg OK (11,146) · credential guard exit 0 · standalone-smoke pass. New: derivation test (8,28) + Phase C test (11,82); gate still (7,156).

**peer_type ruling — my earlier relay was WRONG; the shipped `scoped_by:["peer_type","peer_id"]` is CORRECT.** `api_full.tl:124` declares `message#7600b9d3 … id:int … peer_id:Peer`, and `Peer` is a 3-way union at `api_full.tl:73-75` (`peerUser`/`peerChat`/`peerChannel`). The constructor name *is* the discriminator. The prior reading took the field *name* `peer_id` for its type. Fixture at `MirrorScopedKeyDeclarationTest:294` is a temp catalog declaring its own `['peer_id']` and tests `MirrorCtorSplitter` inheritance — not a disagreement; left intact.

**Phase C:** messages group **done** (residue) · `position` widening **done** · admin_log **done** (absence recorded in the constant's docblock + newly pinned). **Outstanding:** dialog_filters peers (derivable, needs resolver change **+ a purge**), bot_infos (derivable via flagged `user_id`), todo_lists / forum_topics (**scope absent from the type** — widening would write `0/0`).

**Concerns:**
- Groups 1/2/4/5 unwidened — measured and pinned, not forgotten.
- Measured, both keys, `[A]→[A,B]→[B]`: slot key stores `[-1002,-1002]`, peer key `[-1002,-1001]`. A peer key stops the **duplicate** but **not** the stale row (`updateOrInsert` never deletes). Re-keying is necessary and **not sufficient**. This corrected my own first draft.
- The brief's Step 3 case ("two rows survive a reordering") **passes** a slot key — too weak; the removal case is the one that distinguishes them.
- Task-2.1 pin on group 1 is a deferral pin, not a red test, so it cannot take the suite down; it goes red on the fix.
- `src/Laravel/SchemaArtifacts.php:34` points `TL_RELATIVE` at a nonexistent file (`api_full.tl`) — pre-existing, untouched, worth a look.

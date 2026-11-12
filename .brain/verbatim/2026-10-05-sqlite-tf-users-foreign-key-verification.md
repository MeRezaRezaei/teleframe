You are lane `FKSQL-F2`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: prove the `tf_users` family (19 single-parent relations) is constrained, GREEN, on **SQLite only**, with a bite proof that cannot disturb other lanes.

## ⛔ READ THIS FIRST — IT IS WHY THE LAST WAVE FAILED
The previous wave ran the **full MySQL dial rebuild (269 tables, hundreds of ALTERs) in TEN concurrent lanes against one MySQL server.** They thrashed it into stalls of 1282s/814s/691s, and every lane sat polling a log that never arrived. The operator stopped it. **That approach is banned.**

**YOUR HARD RULES:**
1. **SQLITE ONLY. Do not run anything against MySQL. Do not set `TELEFRAME_MYSQL=1`. Do not touch MySQL at all.** MySQL acceptance for this family is going to GitLab CI, owned by one runner. It is not your job.
2. **NEVER POLL A LOG WAITING FOR A RUN TO FINISH.** No `sleep` loops, no `tail -f`, no repeated `pgrep` waiting. **Run a command in the FOREGROUND with a bounded `timeout` and read its output once.** If it exceeds the timeout, that is exit 124 — a NAMED FAILURE you report in your final message, then move on to the next check. Looping on a slow run is a defect, not patience.
3. **Your bite proof MUST NOT mutate the shared migrations directory.** Six sibling lanes are running right now. If you move `2026_10_04_000820_*.php` out of `src/Laravel/Migrations/`, every sibling's gate reads a dial missing a migration it does not own and goes red for the WRONG reason. Instead: **copy the whole migrations directory to a `/tmp` scratch dir, delete YOUR file from the COPY, and run the gate against the copy.** Prove the mechanism, touch nothing shared.

## L1 CONTRACT
You owe exactly this family. Do NOT touch another family's migration or test, do NOT move the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` — the integrator holds those), do NOT regenerate the relation graph, do NOT `git commit`, do NOT edit `tests/MySql/**`. You MAY nest L2 subagents.

## YOUR ARTIFACTS (already on disk — verify, do not rewrite)
- `src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php`
- `tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php`

## THE FOUR RULES THIS WORK IS JUDGED BY
1. **No hand-written join column list** — every constraint routes through the migration's own derived helper. `grep -n 'foreign(' ` your migration must find calls only inside that helper. **Verify this — report the count and where they are.**
2. **No primary key was widened or narrowed** to make a constraint fit. If a relation could only be constrained with a key change, it must be left out with a recorded mechanical reason.
3. **Every negative assertion ships with a control half** — the same operation where the constraint is absent, required to behave differently.
4. **Discover, do not transcribe** — the relation list comes from the gate, not from a plan table.

## STEPS
1. `php -l` both files.
2. **GREEN**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php 2>&1 | tail -25`
3. **BITE PROOF ON A COPY** (see rule 3): copy the dial to `/tmp/fkf2-dial`, remove YOUR migration from the copy, run the gate against the copy, confirm it goes RED naming your absent constraints, then confirm green with the file back. Report BOTH directions verbatim.
4. **ANTI-ROT DELTA**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep -c "→ tf_users"` — how many `→ tf_users` relations the gate still reports. Report the number, not an expectation.
5. **YOUR RELATION COUNT**: measure it yourself (`... | grep "→ tf_users"`) and report it. If it is not 19, **say so** — a hand-fixed figure proves the sweep was incomplete, never that the table was right.

## HARD CONSTRAINTS
- Every command carries a real timeout, sized to its real duration. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.** If a test encodes a defect, fix the FIXTURE and keep or raise the assertion.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase — lanes share this worktree.
- Never read `.env`, never print a session value or a real `access_hash`. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- An external error (429, dropped stream, timeout) is NOT a stop — retry the same call about every 10 seconds, then report it if it persists.

## REPORT BACK
`php -l` · `foreign(` call count and location · GREEN output · bite proof both directions (on the COPY) · anti-rot delta · your measured relation count vs 19 · `git status --short` for your two files.

I'll start by orienting myself: registering as lane FKSQL-F2, then verifying my artifacts exist before running anything.

Registering my lane, then verifying the dial state.

Both files lint clean; dial reads 52 with my file present. Now Rule 1 verification — the `foreign(` call audit.

Rule 1 clean: **one** `foreign(` call at line 252, inside `userLink()`; the other two hits are docblock prose. Rule 2 clean: zero index/primary alterations. Let me read the migration's decision logic.

Migration is clean: discovery via `MirrorRelationPlan::fromConnection(...)->singleParent()` filtered by name prefix, one `foreign(` helper, `REFUSED = []` with reasoning, zero key alterations. Now the GREEN run and the anti-rot delta.

GREEN: **OK (8 tests, 102 assertions)** in 71s. Now the anti-rot delta and my measured relation count.

Anti-rot gate: 6 remaining relations, all `tf_dialog_filters_*` — a different family. Measuring my family's delta exactly as specified.

Anti-rot delta: **0** `→ tf_users` relations remain; the 6 residual belong to `tf_dialog_filters` (another family — not my contract, not touching). Now measuring my own relation count independently.

The test asserts against a constant (`MEASURED_RELATIONS = 19`) — self-fulfilling. I need an independent measurement. Let me see how the test builds its schema.

The test derives its own `familyRelations()` from DDL, independent of the migration. Let me read that harness so my measurement reuses the same independent path.

The test has a built-in `migrations(true)` withholding path. Let me read the harness and the existing withholding test, then plan the /tmp copy proof.

Rule 3 is structurally satisfied (PROOF 4 control / PROOF 5 bite, same fixture, one variable). Now the /tmp copy bite proof — I need the harness API to point at a copy.

Now an independent measurement script in /tmp using the test's own discovery rule (not the constant, not the migration).

Now the independent measurement script — it boots the shipped dial and applies the test's discovery rule from scratch.

Independent measurement: **19 discovered, 19 constrained, 0 absent** — measured by re-implementing the rule, not read from the constant. Now the copy-based bite proof.

Shared dial verified intact at 52. Now RED direction against the copy.

RED on the copy: **19 discovered, 0 constrained, 19 absent — all named.** Now let me run the *gate's own code* against the copy via reflection, so the RED comes from the test's real discovery logic, not just my harness.

The gate's own code goes RED on all 19 when my file is absent. Now the reverse direction — restore into the copy.

Bite proof is bidirectional. Now the negative-assertion control halves (Rule 3) and the shared-tree integrity check.

Lane FKSQL-F2 complete. All four rules verified. **No exit 124. Nothing shared was mutated.**

## `php -l`
Both clean, exit 0:
- `src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php` → *No syntax errors detected*
- `tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php` → *No syntax errors detected*

## Rule 1 — no hand-written join column list
`grep -n 'foreign('` returns **3 hits, exactly 1 of which is a call**:
- **line 252** — the single `$table->foreign($relation['columns'], …)` call, inside `userLink()` (declared line 250)
- lines 39 and 48 — docblock prose

Every constraint routes through that one helper. Legs come from `$relation['columns']`, which is derived by `familyRelations()` from `MirrorRelationPlan::fromConnection($connection)->singleParent()` filtered by name prefix — a discovery, not a list. **No relation inventory is transcribed anywhere.** Zero `preg_*` in either file.

## Rule 2 — no primary key widened or narrowed
Zero `primary`/`unique`/`->index`/`dropColumn`/`dropIndex` statements (grep hits are docblock prose only). Every leg is the parent's **existing** `(account_id, id)` primary key. `REFUSED = []` — no relation needed a key change, so none was excluded.

## Rule 3 — control halves
```
✔ The discovered family relations are the measured ones
✔ Every family relation declares its user parent foreign key
✔ Every refusal names a real family relation and carries its reason
✔ The orphan is admitted without this migration   ← CONTROL
✔ The orphan is refused                            ← BITE (same row, same fixture)
✔ A real child row lands and deleting the parent cascades
✔ Every family constraint name fits the engine identifier budget
✔ Every constrained leg matches its parents signedness
```
The control withholds exactly one file (asserted: `count(migrations()) - count(withheld) === 1`), keeps `PRAGMA foreign_keys` read back as **1** on both halves, so the two differ by one variable only. No `markTestSkipped`/`markTestIncomplete` anywhere (count 0); no assertion weakened, no test deleted.

## Rule 4 — discover, not transcribe
I did **not** trust the test's `MEASURED_RELATIONS = 19` constant. I re-implemented the rule from scratch in `/tmp` against the executed schema:
```
DISCOVERED COUNT = 19
CONSTRAINED COUNT = 19
ABSENT COUNT = 0
```
Family = 20 tables (root + 19 `tf_users_*`); all 19 relations are `→ tf_users` with legs `(account_id, id)`. **19 confirmed by measurement — it happens to equal the expectation, but it was measured, not read off.**

## GREEN
```
PHPUnit 12.5.35 · PHP 8.3.33
........                                                            8 / 8 (100%)
Time: 01:11.104, Memory: 54.50 MB
OK (8 tests, 102 assertions)
```

## Bite proof — both directions, on a `/tmp` COPY
Shared dir was **never** touched. I copied the dial to `/tmp/fkf2-dial` (52 files), removed my file **from the copy only**, and drove the **gate's own private `familyRelations()` by reflection** — so the RED comes from the test's real logic, not a re-implementation. (The gate resolves its dial through `migrationPaths()`, hard-wired to the shared dir; pointing phpunit at a copy would have required editing shared source and turning siblings red for the wrong reason.)

**Direction 1 — my migration ABSENT (copy = 51 files):**
```
PRAGMA foreign_keys before=0 after=1
MY MIGRATION IN THIS DIAL: NO
DISCOVERED (gate's own count) = 19
ABSENT (gate would go RED on) = 19
VERDICT: RED — 19 relation(s) carry no constraint:
  - tf_users_access_hash(account_id,id) -> tf_users
  - tf_users_lang_code(account_id,id) -> tf_users
  … (all 19 named: access_hash, bot_active_users, bot_info_version,
     bot_inline_placeholder, bot_verification_icon, color, emoji_status,
     first_name, lang_code, last_name, phone, photo, profile_color,
     restriction_reason, send_paid_messages_stars, status, stories_max_id,
     username, usernames)
```
**Direction 2 — my file restored (copy = 52 files):**
```
MY MIGRATION IN THIS DIAL: YES
DISCOVERED (gate's own count) = 19
ABSENT (gate would go RED on) = 0
VERDICT: GREEN — every discovered relation declares its parent key.
```
Mechanism proven both ways. Scratch deleted; **shared dial reads 52, same as before.**

## Anti-rot delta
```
grep -c "→ tf_users"  →  0
```
The gate still reports **6** relations, all `tf_dialog_filters_* → tf_dialog_filters` — a different family (F-lane's, and `tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php` exists). Not mine, not touched.

## `git status --short` (my two files)
```
?? src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php
?? tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php
```
Both untracked, uncommitted, as required. Dial pins `MySqlDialPortabilityTest.php` / `ShipDialGoldenTest.php` clean; no relation-graph churn; no `tests/MySql/**` edits; no MySQL command was ever run and `TELEFRAME_MYSQL` was never set.

**Caveat for the integrator:** the MySQL half of this family is unproven by design — this lane was SQLite-only. A sibling owns MySQL acceptance via one CI runner. MySQL-side risk I did *not* test: the `_usr_parent_fk` suffix on `tf_users_send_paid_messages_stars_usr_parent_fk` (46 chars) sits 18 under MySQL's 64 cap per the migration's own measurement, so it should pass, but that is reasoned, not observed.

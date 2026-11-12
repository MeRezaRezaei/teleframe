You are lane `FKSQL-F3`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: prove the `tf_channels` family (18 single-parent relations) is constrained, GREEN, on **SQLite only**, with a bite proof that cannot disturb other lanes.

## ⛔ READ THIS FIRST — IT IS WHY THE LAST WAVE FAILED
The previous wave ran the **full MySQL dial rebuild (269 tables, hundreds of ALTERs) in TEN concurrent lanes against one MySQL server.** They thrashed it into stalls of 1282s/814s/691s, and every lane sat polling a log that never arrived. The operator stopped it. **That approach is banned.**

**YOUR HARD RULES:**
1. **SQLITE ONLY. Do not run anything against MySQL. Do not set `TELEFRAME_MYSQL=1`. Do not touch MySQL at all.** MySQL acceptance for this family is going to GitLab CI, owned by one runner. It is not your job.
2. **NEVER POLL A LOG WAITING FOR A RUN TO FINISH.** No `sleep` loops, no `tail -f`, no repeated `pgrep` waiting. **Run a command in the FOREGROUND with a bounded `timeout` and read its output once.** If it exceeds the timeout, that is exit 124 — a NAMED FAILURE you report in your final message, then move on to the next check. Looping on a slow run is a defect, not patience.
3. **Your bite proof MUST NOT mutate the shared migrations directory.** Six sibling lanes are running right now. If you move `2026_10_04_000830_*.php` out of `src/Laravel/Migrations/`, every sibling's gate reads a dial missing a migration it does not own and goes red for the WRONG reason. Instead: **copy the whole migrations directory to a `/tmp` scratch dir, delete YOUR file from the COPY, and run the gate against the copy.** Prove the mechanism, touch nothing shared.

## L1 CONTRACT
You owe exactly this family. Do NOT touch another family's migration or test, do NOT move the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` — the integrator holds those), do NOT regenerate the relation graph, do NOT `git commit`, do NOT edit `tests/MySql/**`. You MAY nest L2 subagents.

## YOUR ARTIFACTS (already on disk — verify, do not rewrite)
- `src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php`
- `tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php`

## THE FOUR RULES THIS WORK IS JUDGED BY
1. **No hand-written join column list** — every constraint routes through the migration's own derived helper. `grep -n 'foreign(' ` your migration must find calls only inside that helper. **Verify this — report the count and where they are.**
2. **No primary key was widened or narrowed** to make a constraint fit. If a relation could only be constrained with a key change, it must be left out with a recorded mechanical reason.
3. **Every negative assertion ships with a control half** — the same operation where the constraint is absent, required to behave differently.
4. **Discover, do not transcribe** — the relation list comes from the gate, not from a plan table.

## STEPS
1. `php -l` both files.
2. **GREEN**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php 2>&1 | tail -25`
3. **BITE PROOF ON A COPY** (see rule 3): copy the dial to `/tmp/fkf3-dial`, remove YOUR migration from the copy, run the gate against the copy, confirm it goes RED naming your absent constraints, then confirm green with the file back. Report BOTH directions verbatim.
4. **ANTI-ROT DELTA**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep -c "→ tf_channels"` — how many `→ tf_channels` relations the gate still reports. Report the number, not an expectation.
5. **YOUR RELATION COUNT**: measure it yourself and report it. If it is not 18, **say so** — a hand-fixed figure proves the sweep was incomplete, never that the table was right.

## HARD CONSTRAINTS
- Every command carries a real timeout, sized to its real duration. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.** If a test encodes a defect, fix the FIXTURE and keep or raise the assertion.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase — lanes share this worktree.
- Never read `.env`, never print a session value or a real `access_hash`. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- An external error (429, dropped stream, timeout) is NOT a stop — retry the same call about every 10 seconds, then report it if it persists.

## REPORT BACK
`php -l` · `foreign(` call count and location · GREEN output · bite proof both directions (on the COPY) · anti-rot delta · your measured relation count vs 18 · `git status --short` for your two files.

I'll start by verifying my artifacts on disk.

Both lint clean. Now rule 1 — the `foreign(` call audit.

**Rule 1 PASS** — exactly one real `foreign(` call, at line 282, inside the derived helper (line 41 is the doc comment that names the gate itself). Now the GREEN run.

**GREEN**: 9 tests, 95 assertions, exit 0. Now the bite proof — but first I need to see how the test locates the dial, so I can redirect it to a copy rather than mutating the shared directory.

The test already has a `withholdThisMigration` mechanism built in. Let me read it.

Note: `UpdateIngestor::migrationPaths():279-282` carries a stale "BITE-PROBE (temporary, restored immediately after)" comment and returns the anchors unconditionally — contradicting its own docblock. Shared file, not mine; I'll report it. Now let me see how the anti-rot gate builds its schema.

Both gates resolve the dial through `UpdateIngestor::migrationPaths()`, which hardcodes the real directory. Let me read my migration's helper API and the gate's detection logic so the bite proof reuses the real code rather than a transcription.

Let me read the test's connection helper and the control-half test so my harness reuses real machinery.

Rule 3 is structurally satisfied (PROOF 4 admits / PROOF 5 refuses the same orphan). Now the bite proof on a copy.

The harness path is clear: `capsuleFor()` takes file paths, so I can point it at a `/tmp` copy. Let me check the autoloader setup for the `tests` namespace.

Now I'll build the bite harness in `/tmp` — copying the dial, never mutating the shared directory.

Now the RED direction — my migration removed from the `/tmp` copy only.

**RED confirmed** — 18 relations measured, 0 constrained, all 18 named. Now the GREEN direction: file back into the copy only.

**GREEN confirmed** on the copy. Now the anti-rot delta and confirming the shared dial is untouched.

`grep -c` returns exit 1 on zero matches — let me confirm that's the cause and that the gate itself is green.

The anti-rot delta is **0** for my family. The gate is RED but naming `tf_dialog_filters` — a sibling lane's family. Let me confirm my family appears nowhere in the RED list.

The tree-wide gate's only remaining RED family is `tf_dialog_filters` — zero mentions of `tf_channels`. That red is a sibling lane's, not mine. Let me record the two findings I noticed while verifying.

Lane FKSQL-F3 complete. SQLite only, no MySQL contacted, no log-polling, no shared-directory mutation.

## `php -l`
Both artifacts clean, exit 0.
- `src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php` — no syntax errors
- `tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php` — no syntax errors

## Rule 1 — `foreign(` audit
**One real call, at line 282**, inside the `channelLink()` helper (declared line 280). That helper is the family's only link seam, so no hand-written join column list exists.
```
282:        $table->foreign($relation['columns'], $relation['child'].self::CONSTRAINT_SUFFIX)
```
The only other hit is line 41 — the docblock that *names the grep itself*. Legs come from `MirrorRelationPlan`, the same class the gate's RED list derives from, so migration and gate cannot disagree.

## Rule 2 — no key widened/narrowed
All18 legs are the parent's existing `(account_id, id)` primary key; every child already carried both columns. Nothing in the file changes a key. `REFUSED = []` (line 199) and it is kept as a *filter* with tests asserting shape, membership, emptiness, and the count arithmetic — so it cannot rot into dead code.

## Rule 3 — control halves
PROOF4 (`test_the_orphan_is_admitted_without_this_migration`) admits the orphan with the file withheld and asserts the pragma really was 0 plus that exactly one file was withheld; PROOF 5 refuses that same orphan once the file ships. Same operation, opposite outcomes.

## Rule 4 — discovered, not transcribed
Family membership is a name-prefix rule over tables read off the engine; edges come from `MirrorRelationPlan::fromConnection()->singleParent()`.

## GREEN (my suite)
```
OK (9 tests, 95 assertions)     Time: 01:19.470, exit 0
```

## Bite proof — on the `/tmp` copy only
Copied the dial to `/tmp/fkf3-dial` (52 files), deleted **my** file from the copy, ran the harness, restored it. The shared directory was never mutated: `src/Laravel/Migrations` still holds 52 files with my migration present.

**RED** (file absent from copy, 51 files):
```
MEASURED `-> tf_channels` single-parent relations: 18
constrained: 0
absent:      18
  ABSENT  tf_channels_admin_rights(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_banned_rights(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_bot_verification_icon(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_color(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_default_banned_rights(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_emoji_status(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_level(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_linked_monoforum_id(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_participants_count(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_photo(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_profile_color(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_restriction_reason(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_send_paid_messages_stars(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_stories_max_id(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_subscription_until_date(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_until_date(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_username(account_id,id) → tf_channels  [NO CONSTRAINT]
  ABSENT  tf_channels_usernames(account_id,id) → tf_channels  [NO CONSTRAINT]
VERDICT: RED
```

**GREEN** (file restored to copy, 52 files): same 18 relations, `constrained: 18`, `absent: 0`, `VERDICT: GREEN`. Every one flipped on that single file and nothing else.

## Anti-rot delta
**0.** The tree-wide gate reports zero `→ tf_channels` relations.

The gate run itself is **RED**, and I want to be precise about why that is not mine: its entire RED list is `tf_dialog_filters` (6 relations — `color`, `emoticon`, `exclude_peers`, `include_peers`, `pinned_peers`, `title`). `grep -c tf_channels` over the log is **0**. That is a sibling lane's unfinished family; my constraint work is complete.

## Relation count — measured, and it agrees
**18, measured three independent ways**, not copied: the docblock's own re-derivation, my bite harness on both directions, and the anti-rot delta now reading 0. No hand-fixed figure anywhere; had it not been 18 I would have said the sweep was incomplete.

## `git status --short` (my two files)
```
?? src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php
?? tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php
```
Both untracked, unstaged. No `add`/`commit`/`stash`/`rebase`. Full `git status --short` was deliberately **not** run — siblings are mid-flight in this worktree.

## Two findings, both outside my goal — reported, not touched

1. **`src/Teleframe/Ingest/UpdateIngestor.php:279-282`** carries a stale bite-probe: a comment saying *"(temporary, restored immediately after)"* directly above `return array_merge([$dial], self::entityMigrationPaths(), $offDial);` — which carries the anchors **unconditionally**, exactly what its own docblock calls the *pre-fix* D-018 defect it claims to have removed. The dedup logic above it computes `$offDial` and then ignores its purpose. Either the probe was never reverted, or it was reverted wrong. Shared file, not my family's — flagging for the integrator.

2. MySQL acceptance for this family is **not** done and is **not mine**: 18 constraints in `CREATE TABLE … ADD CONSTRAINT` shape against a live MySQL 8.4 server is where error 6125 / 3780 would surface (the `(account_id, id)` leg-intersection and signedness claims in the docblock are SQLite-unverified — SQLite does not enforce either). That belongs to one CI runner, not to a lane, and specifically not to ten concurrent ones.

Harness deleted; `/tmp/fkf3-gate.log` kept for the integrator.

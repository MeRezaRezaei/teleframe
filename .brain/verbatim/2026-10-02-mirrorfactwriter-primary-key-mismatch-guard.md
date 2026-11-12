Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY.

YOUR JOB: fix a SILENT DATA-CORRUPTION CLASS, not one table. One table was already fixed (tf_messages_reply_markup_rows_buttons); this fixes the pattern so the next occurrence cannot happen quietly.

THE CLASS. src/Schema/Mirror/MirrorFactWriter.php:325-326 calls
  $db->table($table)->updateOrInsert($key, $row);
where $key is built from the catalog/resolver identity, and primaryKeyColumns()
(:335-350) reads the table's LIVE primary key. Nothing checks that the two agree.
When the shipped DDL primary key under-declares a table's real identity, the
writer is told a SHORT key, issues updateOrInsert, and OVERWRITES a row instead of
inserting. No migrate-time signal, no startup signal, no SQLSTATE. That is exactly
what tf_messages_reply_markup_rows_buttons did: its PK was
(account_id, id, position) for a four-coordinate identity, so every button after
the first in a keyboard replaced the previous button's text/data/url. Telegram emits
that shape for an ordinary one-button-per-row keyboard.

YOUR TASK: make the mismatch FAIL LOUDLY at the earliest point it can be detected,
without changing behaviour for tables that are correct.

Requirements:
1. Add a guard that compares the key columns the writer intends to use against the live PK columns, and raises a NAMED, actionable error when the intended key is NOT a subset of the live PK. Name it in the repo's existing style — read the file and a sibling exception/RuntimeException for the convention. The message must say which table, which columns were expected, which the table actually has, and that the shipped DDL primary key is wrong.
2. The guard must NOT fire for tables that are already correct, and must not fire when primaryKeyColumns() returns null (cannot introspect) — that path deliberately lets the insert raise the real error.
3. Read the file fully first. Find where $key is built and where primaryKeyColumns() is called, and put the guard where it costs nothing on the happy path. If a per-table memo/cache already exists for the PK (:301 `$keys[$table] = ...`), reuse it rather than adding a second introspection.
4. Do NOT change the upsert semantics, do NOT reorder anything, do NOT "fix" any table. One guard, one error.

ALSO ADD A TEST: tests/Schema/ or tests/Ingest/ — find where MirrorFactWriter is already tested and add a case there or beside it, following the existing conventions. The test must prove the guard FIRES on an under-declared PK and does NOT fire on a correct one. Prove it is not decorative: temporarily break the guard, show the test fails, restore it, and show the file is byte-identical afterwards (diff against your own backup).

HARD CONSTRAINTS
- src/Teleframe/** is STRICTLY ZERO-REGEX: no preg_* anywhere you write.
- Edit ONLY src/Schema/Mirror/MirrorFactWriter.php and your one test file. A sibling lane owns a migration and tests/Schema/RelationIntegrityTest.php — do NOT touch those two.
- No database, no .env reads, no Telegram contact, no commits, no pushes.
- Every command bounded with timeout -k 5 <secs>.

Verify:
- php -l clean on both files
- `timeout -k 5 600 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — paste the REAL tail
- `timeout -k 5 400 vendor/bin/phpunit --filter MirrorFactWriter` plus whatever filter your new test falls under — paste the REAL tail
- `timeout -k 5 400 vendor/bin/phpunit tests/Ingest` — paste the REAL tail, to prove you broke no ingest behaviour
- git status --short shows only your two files plus any sibling work; stage or clean nothing of theirs

Return: 1) the two paths 2) where you placed the guard and why there 3) the exact error message shape 4) REAL phpstan + test tails 5) the proof your new test is not decorative 6) any defect (file:line) not fixed

Evidence before assertions.

I'll start by reading the target file fully.

Need ground truth on the already-fixed table before designing the guard.

Let me check the sibling lane's in-flight work and any plan doc for this cycle.

Let me read the two recent commits — they may define the sibling's approach and any shared seam.

The parent's premise needs verifying: in the current code `$key` is derived *from* `primaryKeyColumns()`, so let me check for a second identity source before designing.

The parent's premise may be inaccurate — in the current code `$key` is derived *from* `primaryKeyColumns()`, so a comparison there would be vacuous. Let me find the actual specified design before implementing.

The parent's premise needs checking against reality before I write the guard. Let me get the actual catalog + resolved identity for the buttons table.

The buttons table isn't in the catalog at all — important. Let me verify what identity source the writer actually has.

The parent task's premise needs empirical verification: it claims `$key` comes from "catalog/resolver identity", but `placeRow` builds it *from* `primaryKeyColumns()`. Let me get ground truth on what identity the resolver actually produces for the buttons table.

Ground truth established. Two findings that change the design, so let me confirm the test conventions before writing.

Two things must be verified before I write code: whether `$key` is genuinely independent of `primaryKeyColumns()`, and whether a sibling lane is already owning the detectable seam.

Critical finding to verify empirically: `$key` in `placeRow` is derived *from* `primaryKeyColumns()`, which would make the requested subset check tautological. Let me confirm and get the real intended key.

The reply-markup tables resolve as transitive children, not roots. Let me walk the real tree.

Decisive finding. Let me verify it rigorously before writing anything.

Decisive finding, and it contradicts the task's premise. Let me verify the two claims that decide the design.

My earlier `rg -rn` was silently replacing matches with "n". Redoing the search correctly.

Two hard facts now contradict the task premise. Let me confirm the consequence empirically before writing the guard.

Baseline green (231 pass). Now the decisive empirical check: what the writer actually does with the widened PK.

Critical finding emerging. Let me verify it empirically against the real shipped schema.

Now the decisive experiment: does the shipped schema + writer actually place two buttons from a one-button-per-row keyboard?

Empirically proven, and it contradicts the task premise. Let me measure the real blast radius across every shipped table before designing.

Empirically proven, and it overturns the task premise. One table is affected, and the guard seam is not where the task said. Let me verify the exact current behaviour once more, then implement.

Empirically proven. Now implementing the guard at the real seam.

Now the class docblock, so the file's own contract states the guard.

The guard fires on the broken table. Now the test, following the existing `PlaceRowTest` conventions.

Now I'll write the test, driving the real writer over the real shipped migration.

Now the non-decorative proof: break the guard, show the test fails, restore, show byte-identity.

The guard is proven load-bearing. Restoring and proving byte-identity.

Now the full verification gates.

Two real issues. Let me investigate both — one is mine, one looks like the sibling's.

Two problems. Let me diagnose mine first — the guard broke a legitimate derived-key table.

Two separate failures. Let me determine which are mine.

The MySqlDialPortability failure is pre-existing at HEAD (sibling lane's file, not mine). Restoring my work.

The derived-key regression is mine. Let me diagnose the exact seam.

Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY.

YOUR JOB: give the reply-markup buttons row a real foreign key, and close the relation-coverage gap that a previous lane flagged as deliberately deferred.

BACKGROUND, measured. tf_messages_reply_markup_rows_buttons has no FK to its parent
tf_messages_reply_markup_rows. Its primary key was just corrected to
(account_id, id, position, parent_position) in
src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php, and
TfMessageReplyMarkupRows::buttons() now joins parent_position -> position plus the id
leg, precisely because position alone is not unique within a message.

THE GAP: tests/Schema/RelationIntegrityTest.php asserts model relations resolve to the
FK pairs declared in src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php.
tf_messages_reply_markup_rows_buttons is NOT among them, so the new relation has no
integrity coverage.

YOUR TASK, two deliverables:

1. Add the FK, in the EXISTING curated foreign-key migration
   2026_09_14_299999_create_tf_foreign_keys.php. Do NOT create a new migration file:
   ShipDialGoldenTest::test_shipped_subset_count caps the curated dial at 32 files, and
   that ratchet moves only for a new durable TRUTH TABLE — this is a relation between
   two existing tables, so it belongs in the existing file. Match that file's exact
   style: how it declares FKs, its cascade choice, its comments, and its down() convention.
   The FK must be (account_id, id, parent_position) -> tf_messages_reply_markup_rows
   (account_id, id, position). Reason about the onDelete cascade from what the sibling
   FKs do and from how MirrorFactWriter upserts child rows, and say which you chose and why.

2. Add the matching entry to tests/Schema/RelationIntegrityTest.php so the new
   TfMessageReplyMarkupRows::buttons() relation is covered by the same assertion the
   other relations are. Read the test first and follow its shape exactly.

CHECK FIRST whether the FK is already declared somewhere — grep the FK migration and
any other for the buttons table before adding. If it exists, do not duplicate it; say so
and do only the test.

HARD CONSTRAINTS
- src/Teleframe/** is STRICTLY ZERO-REGEX: no preg_* anywhere you write.
- Edit ONLY src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php and
  tests/Schema/RelationIntegrityTest.php. A sibling lane owns
  src/Schema/Mirror/MirrorFactWriter.php and its own new test — do NOT touch those.
- Do NOT edit any model. Do NOT add a new migration file.
- No database, no .env reads, no Telegram contact, no commits, no pushes.
- Every command bounded with timeout -k 5 <secs>.

Verify:
- php -l clean on both files
- `timeout -k 5 600 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — paste the REAL tail
- `timeout -k 5 400 vendor/bin/phpunit --filter "RelationIntegrityTest|ShipDialGoldenTest"` — paste the REAL tail, and state explicitly that the dial count is still within its ceiling
- git status --short shows only your two files plus any sibling work; stage or clean nothing of theirs

Return: 1) the two paths 2) the exact FK you declared, with the cascade you chose and why 3) the test entry you added and what it now proves 4) REAL phpstan + test tails 5) anything not done and why 6) any defect (file:line) not fixed

Evidence before assertions.

I'll start by reading the two files I own plus the migration and test I need to understand.

The task brief says `tests/Schema/RelationIntegrityTest.php` but the file actually lives at `tests/Mirror/RelationIntegrityTest.php`. Reading the real files.

Now the critical ordering question — a CASCADE FK rejects a child insert whose parent doesn't exist yet, and MirrorFactWriter upserts. Checking write order and SafeDelete.

Everything checks out. Key findings before I write:
- FK migration declares exactly 3 FKs; **buttons FK does not exist** — no duplication.
- Dial is at **exactly 32 files**, ceiling is 32 → no new migration file.
- Test file is at `tests/Mirror/RelationIntegrityTest.php`, not `tests/Schema/`.
- Laravel's default FK name here is **74 chars** (>64 MySQL truncation) → needs an explicit name, precedent `tf_reply_markup_buttons_pkey` in 200010.

Writing the FK first:

Now the test entry:

Now the relation-resolution block inside `test_model_relations_resolve_to_the_fk_pairs`:

Adding the behavioral half (orphan rejection + cascade), mirroring the existing entities/media tests:

19 tests green. Now proving the new tests actually ran and the dial count, plus phpstan:

Now a regression sweep, since the new FK changes the migrated schema for every test that runs the full dial:

The named-arg was appended, not used as the name. Reading the guard test and Laravel's actual API:

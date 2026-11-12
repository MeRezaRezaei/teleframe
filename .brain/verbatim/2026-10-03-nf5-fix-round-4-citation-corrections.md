You are an IMPLEMENTER for FIX ROUND 4/5 on Task 2.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `00a89934`, working tree CLEAN, phpstan level 5 clean, `tests/Console tests/Ingest tests/Schema` = 636 tests / 20295 assertions / 0 errors.

Round 3 closed both its findings, but introduced a NEW Important — and it is self-inflicted. This is a small, precise, comment-only round.

## NEW-1 (Important) — the round-3 edit broke three `file:line` citations by shifting the file it cites

Round 3 corrected the migration header `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`, adding **+7 net lines** (13 insertions / 6 deletions). That moved the table's `->primary([...])` declaration from **`:123` to `:130`**. Three citations still say `:123`, which now lands on a comment line reading `plans \`SEARCH tf_message_search USING COVERING INDEX\``:

- `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:30` — **newly authored by the round-3 diff**, so it was stale on arrival.
- `src/Teleframe/Ingest/SafeDelete.php:52` — was correct at `65825ece`, broken by the shift.
- `src/Teleframe/Mirror/Models/TfMessageSearch.php:69` — was correct at `65825ece`, broken by the shift.

All three must read `:130`.

**Self-referential hazard to avoid:** `:121` begins a plan-measurement comment block, so a naive grep for the old line number will hit both the wrong citations and a legitimately different block. Distinguish "cites the `->primary()` declaration" from "cites the plan-measurement comment". Verify what is actually at each line before editing it.

**The generalisable rule, which is why this round exists:** editing a file's header invalidates every `file:line` citation that points INTO that file. So after you fix these three, **re-resolve every remaining `file:line` citation that points into `2026_09_29_000300_create_tf_message_search_table.php`** across the repo — not just the three named — and report what you found. Two earlier sweeps of this class missed occurrences because they searched for the CONTENT of a stale claim and never re-resolved POINTERS into the file being edited. Do not repeat that.

Also apply the same discipline to the OTHER file round 3 edited (`MessageSearchQuery.php`): if its net line count changed, re-resolve citations pointing into it.

## Minor — the new migration header overstates what `MessageSearchQuery` does

The header text now says "`MessageSearchQuery` constrains NO peer — a search is account-wide". That is true of the `tf_message_search` SUBQUERY (`MessageSearchQuery.php:150-153`), but `search()` takes `?int $peerId, ?int $peerType` and DOES apply them — to `tf_messages` (`:176-179`).

The claim is about the index path only. Add a clause so a future reader does not "fix" the peer legs into the PK on the strength of a statement that was never true of the whole method. This is the same failure class as everything else this round is fixing: prose asserting something broader than the code does.

## NOT in scope — a deferral that STANDS, recorded so you do not "fix" it

`docs/schema/model-build-order.md:208` and `:537-541` claim `tf_message_search` has 3 columns and "no PK declared". That was **false at capture date** — verified: the table had a PK at `:92` from its original commit `0a61f41b`, and did have 3 columns then. It is a frozen, self-described dated analysis artifact, and correcting it would misrepresent its capture. Leave it. It is carried on the task's residual list instead.

## Constraints

- **COMMENT-ONLY again.** No runtime behaviour may change. Verify before committing: every changed line must be a comment line (no `Schema::`, `->index(`, `->primary(`, `DB::`, `$table->`).
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. You should need none.
- **Comment density with a CORRECT measurement is a REQUIREMENT.**
- Dial ratchet: both pins 34, 34 migration files. No DDL change, no migration added.
- Never print a session value, `access_hash`, or DB password.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit as a NEW commit on top of `00a89934` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.

## Tests you must run and report

- `timeout -k 10 300 vendor/bin/phpunit tests/Schema/ShipDialGoldenTest.php tests/Schema/MySqlDialPortabilityTest.php`
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 636 tests / 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

APPEND a "Round 4 fix" section to the SAME report: per item, what changed with file:line, and the FULL list of re-resolved citations you found and what each one now points at.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, how many citations you re-resolved, and confirmation the diff is comment-lines-only. Under 12 lines.

I'll start by verifying the actual line numbers before editing.

Now the header clause. Both the class docblock (49-52) and the inline body (115-119) carry the same overstatement — I'll fix both **keeping line counts identical** so `:130` stays valid.

Comment-only confirmed. Running the gates.

The report copied round 3's density numbers. That's precisely the "prose asserting more than the code does" failure — measuring instead.

**Status: DONE.** Commit `2fb2d3da` (parent `00a89934`, tree clean).

Tests: `ShipDialGolden+MySqlDialPortability` 12/12 OK · `tests/Console tests/Ingest tests/Schema` **636 tests / 20295 assertions / 0 errors** (baseline intact) · phpstan L5 `[OK] No errors`.

Citations re-resolved: **6 examined, 3 fixed** — all 3 pointers into the migration (`:123`→`:130`) were stale; the other 3 references into it carry no line number (a filename string in a test assertion is line-independent). Same sweep on `MessageSearchQuery.php` (+1 net line) found 2 dated-archive citations, both left deliberately (they describe states predating the inverted index). No fourth live pointer exists.

Diff is comment-lines-only: every added line matches `^\+\s*(//|\*|/\*)`, no `Schema::`/`->index(`/`->primary(`/`DB::`/`$table->`, no `preg_`, and all four files' line counts unchanged so the new `:130` anchors did not shift again.

Header clause added at both prose sites (docblock `:49-52`, inline body `:117-119`) — the peer claim is now scoped to the index path and states that `search()` does apply `?peerId`/`?peerType` to `tf_messages`.

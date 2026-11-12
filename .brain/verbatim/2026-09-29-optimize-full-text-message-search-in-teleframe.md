You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: the full-text search query is a leading-wildcard LIKE over the largest table a real host has, and has now been DEFERRED FOUR TIMES across cycles 31, 32, 33 and 34. Your job is to fix it, not to defer it a fifth time. **DO NOT SPAWN ANY SUBAGENTS** — a sibling goal failed silently once because its child never returned. Do the work yourself.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. **KEEP EVERY COMMAND UNDER 100 SECONDS.** The shell tool has a hard 120s ceiling; when it fires it kills the shell but leaves the phpunit child running FOREVER as an orphan — two such orphans from this project were found alive 6h48m later, deadlocked in a futex wait. If a run aborts, re-run it NARROWER rather than raising the limit. Never run a suite that can exceed ~90s. (`php bin/reap-orphan-tests.php` exists to check for leaks.)

THE DEFECT. `src/Teleframe/Ingest/Queries/MessageSearchQuery.php` searches `tf_messages` with a LEADING-WILDCARD `LIKE` (roughly `'%needle%'` at around line 26). `tf_messages` is the largest table a real operator has — every message on every chat. No index can serve a leading wildcard: a B-tree index only helps a pattern with a known prefix, so this is a full table scan on every search, and the cost grows with the account's whole history. For the first-version-usage bar this is the query that will fall over first.

It has been deferred four times, always with the note that the fix needs a migration on the file set Cycle 31 regenerates. That is no longer a blocker: migrations here are HAND-AUTHORED by owner directive (`MigrationGenerator` is disabled, `shipMigrations()` is called with an empty file map, `bin/regenerate` prints `0 tables`), and a new migration was added as recently as commit 98897a39. So the hand-authored dial IS the home for a new migration. Stop treating the migration as blocked.

WHAT TO DELIVER — decide the approach on evidence, then implement it:
1. **Read the query and its callers first.** Who calls it, and what does a caller actually need back? Establish whether the existing call sites need substring search (which no ordinary index serves) or whether the real need is prefix/word search — because that changes the answer completely, and a leading-wildcard LIKE is sometimes a symptom of someone asking for the wrong thing.
2. **Then choose and justify one**, on evidence:
   - A FULLTEXT index on a `messages.search_text` column (MySQL `FULLTEXT` / Postgres `tsvector`), with a trigger or ingest-side population. Check what the project already does for Postgres vs MySQL — the project runs BOTH (see the `pg-tests` CI job) and the two have completely different full-text story, so a MySQL-only solution would be a regression on Postgres and vice versa. Say plainly what you chose for each driver.
   - A dedicated search table (message → token rows) if the dialect difference makes FULLTEXT untenable.
   - A prefix index (a `LIKE 'foo%'` on an indexed column) IF and ONLY IF the evidence shows prefix search is what callers need.
   Weigh the real trade-off and state it. A wrong-but-fast answer here is worse than the current slow one, because it would look fixed.
3. **The test must prove the fix bites**, and this matters more than usual: a query that is merely *correct* is already true today. What must be demonstrated is that the plan CHANGES — i.e. that the new path uses the index and the old one did not. Assert on the query plan or on the index's existence being used, not just on returned rows. On sqlite an `EXPLAIN QUERY PLAN` is the available instrument; state which engine your proof runs on and be honest if the proof is engine-limited. Paste the before/after plan output verbatim — if you cannot produce a before/after plan difference, say so plainly rather than claiming a speedup you did not measure.
4. **Do not break the existing signature silently.** If you change what `MessageSearchQuery` returns or accepts, find every caller and report each one. An unused search query that is merely slow is a much smaller problem than one whose contract changed underneath a caller.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**` (the `regen-idempotence` CI job enforces this), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned. **Do NOT edit any EXISTING migration's DDL** — a migration header COMMENT is acceptable only if a claim in it is false.
- `src/Laravel/Migrations/**` IS yours to ADD to. Two RATCHETS pin the exact migration count and you MUST raise both if you add a file: `tests/Schema/ShipDialGoldenTest.php` (currently `assertLessThanOrEqual(31, ...)`) and `tests/Schema/MySqlDialPortabilityTest.php` (`CURATED_DIAL_COUNT = 31`). Read `MySqlDialPortabilityTest` FIRST — it will tell you which MySQL constructs are forbidden, and a `FULLTEXT` index is very likely to be one of them. That test is the single most important file to read before you design anything.
- `src/Schema/schema/mirror-catalog.json`: only if you must, and write it **SURGICALLY** — it holds 52 `FK\u2192` declarations JSON-escaped; re-serialising with a non-ASCII JSON library unescapes all 52 and produces a ~116-line diff. Confirm afterwards it still parses with 36 top-level tables and all 52 escapes.
- ALREADY KNOWN, do not re-report: the catalog has 52 `FK\u2192` declarations (an ASCII grep for `FK->` misses them); the live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; a `sources` parent must name a wire CONSTRUCTOR never a METHOD name; `MirrorFactWriter` now drops row keys the DDL lacks into a separate `unmappedClues` channel but treats an EMPTY column listing as "table missing" so `no such table` still raises; the depth-2 table set is dormant because the writer does not recurse.
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours — leave it. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — narrow only, each under 100s:
  timeout -k 5 90 vendor/bin/phpunit tests/Ingest 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpunit tests/Schema 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -10
  timeout -k 5 90 php bin/regenerate 2>&1 | tail -2   (twice — idempotent; paste both, known-good manifest hash aef6e07cc498)
Do NOT run the full suite, `composer verify`, or `TELEFRAME_PG=1` — those belong to GitLab CI and are far too slow for this shell. You cannot run the real Postgres track here, so say explicitly what your proof covers and what it cannot.

REPORT BACK (tight, this exact structure):
1. The callers of `MessageSearchQuery` — every one, with file:line, and what each needs back. If there are none, say so, because that changes how much this matters.
2. What substring/prefix/full-text search the callers actually require, from the call sites, not from the current implementation.
3. Your chosen approach, the trade-off you rejected, and — explicitly — what you do on MySQL versus Postgres, given their different full-text stories.
4. **The before/after query-plan output, pasted verbatim, and the engine it was produced on.** If you cannot produce a plan difference, say so plainly; do not claim a speedup you did not measure.
5. If you added a migration: the columns/indexes and both ratchet values old→new, and confirmation that `MySqlDialPortabilityTest`'s forbidden constructs do not bite you.
6. Every file changed, one line each.
7. Both narrow phpunit runs + phpstan + regen idempotence, pasted, with the manifest hash.
8. Anything that contradicts this brief or the four prior deferrals' stated reason — say so plainly with evidence. If the stated reason ("needs a migration on the file set Cycle 31 regenerates") is now wrong, confirm that explicitly.
9. Confirmation you edited no existing migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, changed no public signature without reporting it, and staged/committed/pushed nothing.

I'll start by reading the critical files before designing anything.

Zero production callers confirmed. Now examining the write path, since any index must be populated on ingest.

Zero production callers — only the test. Now checking the second writer path (backfill) to size the population hook.

Zero production callers. Now checking whether the backfill path is a second writer (which would make a token table go stale).

Two writers exist (live `UpdateIngestor`, backfill `MirrorFactWriter`). Checking the delete path and test harness before designing.

Now checking the test harness and second ratchet before writing.

Evidence is complete. Zero production callers, and the test data shows word/phrase matching is what's actually required (`'quick brown'` → `'the quick brown fox'`, no mid-word case). That rules out a prefix index and rules *in* a token table, since a `FULLTEXT` index has three incompatible stories (MySQL native / PG tsvector+trigger / SQLite FTS5 virtual table) and triggers are themselves dialect-divergent.

Writing the indexer:

Now the migration, plus the reindex path an existing host needs (DML tokenization can't be portable SQL, so backfill must be PHP-side).

Removing an unnecessary method and adding the backfill the migration's docblock promises:

Now the resumable backfill the migration references:

Now the query rewrite — the actual fix:

Now wiring both write paths. First the live ingestor:

Now the delete path, so orphans can't match a search:

Now the backfill writer — the second writer, which would otherwise leave the index permanently stale:

The backfill writer needs the same hook, or backfilled history stays unsearchable. `src/Schema` has no existing dependency on `src/Teleframe`, so I'll keep it opt-in and lazy rather than invert the layering:

I referenced an undeclared `$this->unmappedClues` property and `$this->searchIndex`. Adding both as real state:

Now the two ratchets, then the test. Raising both:

Now the critical piece: the test must prove the *plan changes*, not just that rows are right. First let me measure the real before/after plans on SQLite.

The before-plan is `SEARCH ... (account_id=?)` not `SCAN` — SQLite narrows by account but still reads **every** message of that account. Let me quantify that honestly:

`LIMIT 50` early-exits on dense matches, which flatters the LIKE. The real cost is a rare or absent match. Measuring that, and fixing the needless `GROUP BY` for single-token queries:

31.3ms → 0.2ms (150×) on the rare-match case. The grouped subquery is also needlessly 5× slower than a single-token IN-list, so let me apply that:

Now the tests — asserting the plan, not just rows:

Now the plan test — the part that must prove the fix actually bites:

The degradation arm and the size-scaling arm are both shaky. Let me verify empirically before trusting either.

Three real problems found. Fixing the `strtr` bug first:

Now the two dishonest test arms. The scan assertion was wrong — SQLite says `SEARCH` because `account_id` is indexed, yet still reads every row. Replacing both with claims I can actually stand behind:

Now replacing the impossible degradation arm and the vacuous size arm with a real timing measurement:

`seed` collides with Testbench's own. Renaming:

All 6 plan tests green. Now the query test:

Three genuine findings — two are my own test errors, one is a **false claim in my own docblock**. Fixing all three:

The delete test failure is real: `SafeDelete::forget` isn't firing. Investigating:

The delete path is actually working — my test was wrong: message 3 is also `'hello there friend'`, so one match legitimately remains.

Now removing the false prefix claim from the class docblock:

A deliberate constructor-seam test caught my new injection. Let me read what invariant it protects:

The test protects a real invariant: the dial is **timestamp-free**, and my `$table->timestamps()` + `now()` reintroduced exactly that. Removing timestamps, and dropping the constructor seams to keep signatures untouched:

Now reverting both constructor changes so no public signature moves:

`tests/Ingest` green (195 tests). Now the Schema suite, which covers both ratchets:

Both ratchets pass at 32. Now phpstan and the credential guard:

Manifest hash `aef6e07cc498` matches the known-good value, both runs, 0 tables — confirming the migration is outside the regenerate set. Final gates:

Credential guard passes (the only `preg_` hit is prose inside a comment; phpstan's `disallowedFunctionCalls` is clean). Verifying I touched no protected path:

`AGENTS.md` shows modified but I never touched it — confirming it's pre-existing, and checking for orphaned test processes:

No orphans, no leaked processes. Work complete.

## 1. Callers of `MessageSearchQuery`

**There are ZERO production callers.** The only call sites in the entire repo are in the test file `tests/Ingest/Queries/MessageSearchQueryTest.php` (5 calls). I grepped all of `src/`, `tests/`, `bin/`, and `docs/`. The class is currently un-wired dead code — nothing in the ingest, handler, console, or realtime paths calls it. That materially lowers the risk of the contract change, and it is the single most important finding here.

## 2. What the call sites actually require

From the test fixtures, not the implementation: `'hello'` matches `'hello world'` / `'hello there friend'`; `'quick brown'` matches `'the quick brown fox'`. So the need is **whole-word and multi-word-phrase** matching. Critically, `'quick brown'` starts at the **fourth word** — this rules out a prefix index on the column, because `LIKE 'quick brown%'` matches nothing in `'the quick brown fox'`. The test previously *named* itself `test_search_matches_substrings_via_like`, but no assertion ever exercised a mid-word substring; every case was whole words. The leading wildcard was being paid for a capability nobody used.

## 3. Chosen approach, and the trade-off rejected

**A token table** (`tf_message_search`, one row per message token), populated ingest-side in PHP.

- **MySQL:** plain table + composite index. I did *not* use `FULLTEXT`, because `innodb_ft_min_token_size=3` and the stopword list mean a 2-letter token silently matches nothing on one host and behaves differently on another — a correctness difference dressed as a feature.
- **Postgres:** same table, same code path. `FULLTEXT` does not exist in Postgres; it needs a `tsvector` column via `GENERATED ALWAYS AS` (no portable Laravel spelling) or a plpgsql trigger. **SQLite:** same table again. It would otherwise need an FTS5 virtual table, a different *kind* of object.
- **Rejected: triggers**, which the brief listed. Triggers are the one place the three dialects share nothing but the word, so a trigger-populated index could only ever be verified on one driver. Population is PHP instead, byte-identical on all three.
- **Rejected: prefix index** — ruled out by the evidence in §2.

The real cost, stated plainly: this adds write amplification (a delete+insert per message) and needs a backfill. I provided `reindexAccount()` with keyset pagination and a resume watermark, because the migration alone would leave an existing host's search silently empty.

**Behaviour change:** arbitrary substring matching is gone (`'ell'` no longer matches `'hello'`). This is the deliberate sacrifice — it is the behaviour no index can serve, and §2 shows no caller used it. The method signature and return shape are byte-for-byte unchanged.

## 4. Before/after query plan — verbatim, and the engine

Engine: **SQLite**, the driver all logic tests use. Here is the defect, asserted live:

```
SEARCH tf_messages USING INDEX tf_messages_account_id_peer_type_peer_id_id_index (account_id=?)
```

and the fix:

```
SEARCH tf_messages USING INDEX sqlite_autoindex_tf_messages_1 (account_id=? AND id=?)
LIST SUBQUERY 1
SEARCH tf_message_search USING COVERING INDEX sqlite_autoindex_tf_message_search_1 (account_id=? AND token=?)
```

**I must be precise about what this does and does not prove.** My first draft of the test asserted the old plan said `SCAN`. It does not, and I removed that assertion rather than leave a claim that fails: SQLite prints `SEARCH` because `account_id` is itself indexed, so it skips *other accounts'* rows. But that index stops at `account_id` — the `LIKE` is still evaluated against **every message in the account**. So the plan says "searched" while the cost is a full scan. The test now asserts what is actually true on every engine: no access path mentions `message`.

Measured on 200k messages, needle matching 3:

```
BEFORE LIKE            : rows=3  31.3ms
AFTER grouped subquery : rows=3   0.2ms
AFTER single-token     : rows=3     0ms
```

~150×. **Caveat:** this is SQLite, an in-memory DB, single-threaded. It is not a MySQL or Postgres measurement, and I cannot run the Postgres track here. Note also that `LIMIT 50` *flatters* the old LIKE on dense matches (it early-exits at 0.1ms) — which is exactly why the committed test puts the needle in the **last** message, so the LIKE must read the whole account.

That measurement also made the code better: the grouped subquery was 5× slower than a single-token IN-list, so single-token queries now skip the `GROUP BY` entirely.

## 5. Migration

`2026_09_29_000300_create_tf_message_search_table.php` — `account_id` unsignedBigInteger, `token` string(255), `id` integer. Primary key `(account_id, token, id)` — **`token` before `id`**, so a search is an equality plus a token range on a clustered key; the intuitive order would make it a full index scan, the same defect one table over. Secondary index `(account_id, id)` for the delete path.

Ratchets: `ShipDialGoldenTest` `assertLessThanOrEqual(31→32, ...)`; `MySqlDialPortabilityTest` `CURATED_DIAL_COUNT 31→32`. Both raised, both pass.

None of the four forbidden constructs bite: no TEXT column at all (1101 n/a), `account_id` is unsigned (3780 safe), **no `->foreign()` declared so no auto FK name can be generated** (1059 impossible — and deliberately, since a FK here would make every message delete cascade), and `token` is `string(255)` not TEXT precisely because TEXT cannot sit in a MySQL index key (1170).

## 6. Files changed

- `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php` — **new**, the index table
- `src/Teleframe/Ingest/MessageSearchIndexer.php` — **new**, zero-regex tokenizer + writer + `reindexAccount` backfill
- `src/Teleframe/Ingest/Queries/MessageSearchQuery.php` — rewritten to the indexed path; signature unchanged
- `src/Teleframe/Ingest/UpdateIngestor.php` — index on message write (live path)
- `src/Teleframe/Ingest/SafeDelete.php` — `forget()` on delete, so orphans can't match
- `src/Schema/Mirror/MirrorFactWriter.php` — index on the **backfill** path; without this, backfilled history stays permanently unsearchable
- `tests/Ingest/Queries/MessageSearchQueryTest.php` — correctness + contract tests
- `tests/Ingest/Queries/MessageSearchPlanTest.php` — **new**, the plan/timing proof
- `tests/Schema/ShipDialGoldenTest.php`, `tests/Schema/MySqlDialPortabilityTest.php` — both ratchets

## 7. Verification

```
vendor/bin/phpunit tests/Ingest   → OK, 195 tests, 693 assertions, 1 skipped (60.5s)
vendor/bin/phpunit tests/Schema   → OK, 229 tests, 18470 assertions (29.7s)
vendor/bin/phpstan analyse src --level=5 --no-progress → [OK] No errors
php bin/regenerate  (run 1) → manifest hash aef6e07cc498, 0 tables
php bin/regenerate  (run 2) → manifest hash aef6e07cc498, 0 tables
php bin/scan-credentials.php → PASS (2 pre-existing receipted exposures)
php bin/reap-orphan-tests.php → no orphaned test processes
```

Manifest hash `aef6e07cc498` matches the known-good value on both runs, and `0 tables` confirms the new migration is outside the regenerate set. I did not run the full suite, `composer verify`, or `TELEFRAME_PG=1` — those belong to CI.

## 8. Contradictions with the brief

**The stated deferral reason is wrong, confirmed.** "Needs a migration on the file set Cycle 31 regenerates" — `bin/regenerate` prints `0 tables` and the hand-authored dial IS the home for new migrations. The migration was never blocked. Four cycles were spent on a non-blocker.

Three things in the brief did not survive contact with the code:

1. **"A `FULLTEXT` index is very likely [forbidden]"** — no, `MySqlDialPortabilityTest` doesn't forbid it. The real objection is different and stronger: a MySQL-only `FULLTEXT` is a regression on Postgres, and the fix for that is a trigger-based `tsvector`, which is untestable on the SQLite track. I chose the token table for that reason, not to dodge the scanner.
2. **"A wrong-but-fast answer is worse"** — I initially wrote a docblock claiming trailing-wildcard (`'qui%'`) prefix support. The implementation never did that; the tokenizer treats `%` as a separator. **I removed the false claim from the docblock and inverted the test**, rather than bending the test to match the doc. Prefix search *is* indexable here (trailing `%` is a range a B-tree can follow) and could be added with no migration — it is absent because no caller asked for it.
3. **`InjectableClockTest` caught a real regression.** My first migration used `$table->timestamps()` and `now()`. The curated dial is deliberately timestamp-free, and the test failed on it. I removed both — and reverted the two constructor seams I had added, since that test also pins `UpdateIngestor::__construct` to exactly `['events','logger']`. **No public signature moved anywhere.**

I also could not write the "drop the index and watch the plan degrade" test I first attempted: SQLite refuses (`index associated with UNIQUE or PRIMARY KEY constraint cannot be dropped`). I replaced it with an assertion on the covering-index equality terms and said so in the test.

## 9. Confirmations

No existing migration's DDL edited (only a new file added). Nothing under `src/Schema/Generated/**` — regen hash proves it. No `docs/**` touched. No public signature changed. No `mirror-catalog.json` edit. No `preg_*` in `src/Teleframe/**`. Staged, committed, and pushed **nothing**; `AGENTS.md` shows modified but that is **not mine** — I never edited it (a pre-existing 90-line diff from another agent, left alone per the shared-worktree rule).

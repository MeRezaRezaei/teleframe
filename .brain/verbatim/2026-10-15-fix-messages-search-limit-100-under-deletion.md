Investigate and fix a suspected UNDER-DELETION defect in /home/me/Documents/projects/teleframe, branch main, HEAD fb114972. You produced an empty report last attempt without touching anything — this time DO THE WORK and REPORT THE RESULT, including if the answer is "not found".

⚠️ SHARED TREE, ~20 agents. Run `git status --porcelain` first; do not touch another lane's dirty files.
DO NOT run git add/commit/stash/checkout/restore.
Bound every command `timeout -k 5 <secs> <cmd>`. CRITICAL: the shell tool kills at 120s REGARDLESS of the timeout flag — pass a LARGER value in the TOOL timeout parameter for phpunit. Exit 124 is a named failure: report it, never hide it.
⚠️ An upstream outage repeatedly kills sub-agents. If you die you are resumed on the SAME id. Write findings incrementally.

=== STEP 1: FIND IT (this is the whole first task — do not skip to fixing) ===
Commit 5cc63fb9's message recorded, and deliberately scoped out:
> "SCOPE, stated so it is not read as total coverage: this fixes OVER-deletion. The
> `limit=100` in the `messages.search` substring path is a separate under-deletion
> defect and is untouched."

Concretely: find the `messages.search` SUBSTRING search path and the `limit=100` bound in it. Start from:
- `src/Teleframe/Ingest/MessageSearchIndexer.php` — it has `->delete()` calls around lines 409, 446, 475, and an `orderBy` chain around 546.
- `src/Teleframe/Ingest/Queries/` — any message-search query builder.
- grep the whole of `src/` for `messages.search`, a substring/LIKE predicate, and a hardcoded 100 used as a scan/delete/paging bound.

Useful commands: `grep -rn "limit(100)\|->limit(\|100" src/Teleframe/Ingest/ src/Laravel/ | head -40`, and read MessageSearchIndexer.php around each delete().

IF YOU CANNOT FIND IT: say so plainly, list exactly what you searched, and report the nearest candidates. **Do not invent a site.** A wrong fix here is worse than an honest "not found".

=== STEP 2: MEASURE, DO NOT INHERIT THE FRAMING ===
The sibling defect was OVER-deletion (a bound destroyed rows that should have survived). This one is described as the mirror: a bound leaves rows alive that should be deleted. MEASURE which it actually is at whatever site you found, using a /tmp probe over real SQLite (NEVER in the repo). Build a case with more than 100 matching rows; show what the current code leaves behind versus what it should remove. State the exact mechanism (scan bound? delete bound? paging? dedup window?).

=== STEP 3: FIX, IF CONFIRMED ===
Fix the CAUSE. Do NOT just raise 100 to a bigger number — that is the same defect with a different constant. If the bound is genuinely load-bearing for query cost, say so and derive correct behaviour from it; if arbitrary, remove it.
🚨 Do NOT weaken, delete, or relax any existing assertion to make tests pass.
ZERO regex in src/Teleframe/** (src/Laravel/* and src/Schema/* are allowed).

=== VERIFY (report VERBATIM) ===
1. `php -l` on every changed file; `grep -c "preg_"` = 0 for src/Teleframe files.
2. timeout'd phpstan level 5 on changed files.
3. The matching test files, with counts.
4. The /tmp probe BEFORE and AFTER: rows wrongly surviving are now correctly removed.
5. A NEGATIVE CONTROL: a case that MUST be preserved and is NOT deleted. Proving you did not reintroduce over-deletion matters as much as the fix.
6. No blanket `tests/` claim — far too slow here. Name exactly what you ran.

=== REPORT (mandatory, even if the answer is "not found") ===
- The site: file:line, and HOW you found it — or a clear not-found with everything you searched.
- The measured behaviour, before and after, with the mechanism.
- Every hunk, before/after.
- Verbatim probe output + the negative control.
- Test counts, phpstan result.
- Anything you could not determine.
Do NOT commit.

I'll start by checking the tree state and locating the defect site.

Clean tree, HEAD matches. Now finding the site.

Strong lead found. Investigating `StoreService.php:1788`.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: parent session hit a provider error and canceled this lane; resume the messages.search substring-path investigation on this same id.

Resuming. Site is confirmed — let me checkpoint findings to `/tmp` (shared repo tree, so nothing written into the repo).

Now reading the caller context and the bound's surroundings.

Now let me find the existing test harness for this delete path so my probe exercises real code.

Now building the **BEFORE** probe over real SQLite-free fakes, exercising the real `delete()` path.

Under-deletion **reproduced**. Saving the BEFORE evidence, then fixing.

Now the fix. Three hunks: the wire seam gains `offset_id`, the channel gains an exhaustive walk, `messageIdsFor` uses it.

Now the exhaustive walk on the channel:

Now the actual defect site — `messageIdsFor` — and the stale "not fixed here" note:

Now the test double must mirror the wire (`offset_id`), otherwise it silently ignores the cursor:

Now the AFTER probe run:

The walk never forwards the cursor — `findMessagesByNameIn()` drops it. Fixing:

Under-deletion fixed, negative control intact. Now the verification gates.

`bin/export-public-repo.sh` is another lane's — untouched. Now phpstan + tests:

Now a regression test that pins the >100 case (the existing `foo`/`foo-bar` test is the over-deletion negative control and must keep passing):

Gate must be observed failing. Temporarily reverting just the one line to prove the new test catches the defect:

Test passed on reverted code — it is **not** exercising the defect. Debugging why.

The test's seeding went to a different peer. Checking the fake's peer routing:

Found it: `sendText` seeds `seedPeerId` (default 0), while `put` records under the channel's id (100) — so my neighbours landed in a peer the search never reads. Fixing the test:

Red confirmed on pre-fix code. Restoring the fix:

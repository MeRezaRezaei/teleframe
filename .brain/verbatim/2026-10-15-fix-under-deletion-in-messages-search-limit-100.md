Fixing a confirmed UNDER-DELETION defect in /home/me/Documents/projects/teleframe, branch main, HEAD fb114972.

⚠️ SHARED TREE, ~20 agents. YOU OWN the search-index path you locate (very likely src/Teleframe/Ingest/MessageSearchIndexer.php and/or its callers under src/Teleframe/Ingest/Queries/, plus the matching tests).
DO NOT touch src/Teleframe/Passport/**, src/Laravel/Services/MirrorIngesterFactory.php, or any file another lane is editing. Run `git status --porcelain` FIRST and do not touch anything already dirty that is not yours.
DO NOT run git add/commit/stash/checkout/restore.
Bound every command `timeout -k 5 <secs> <cmd>`. CRITICAL: the shell tool kills at 120s REGARDLESS of the timeout flag — pass a LARGER value in the TOOL timeout parameter for phpunit. Exit 124 is a named failure: report it, never hide it.
⚠️ An upstream outage repeatedly kills sub-agents mid-run. If you die you are resumed on the SAME id — keep files written as you go.

=== PHASE 1 — LOCATE IT (do not guess) ===
A prior fix (commit 5cc63fb9, its message) recorded this and deliberately scoped it out:
> "SCOPE, stated so it is not read as total coverage: this fixes OVER-deletion. The
> `limit=100` in the `messages.search` substring path is a separate under-deletion
> defect and is untouched."

Find the `messages.search` SUBSTRING path and the `limit=100`. Candidate homes: `src/Teleframe/Ingest/MessageSearchIndexer.php` (delete() calls near lines 409, 446, 475), and any query builder under `src/Teleframe/Ingest/Queries/`. Search for `messages.search`, a substring/LIKE query, and a hardcoded 100 used as a scan or delete bound.
If you CANNOT find it, say so plainly and report where you looked. A wrong fix here is worse than an honest "not found" — do not invent a site.

=== PHASE 2 — PROVE THE UNDER-DELETION BEFORE FIXING IT ===
The sibling defect was OVER-deletion: a bound caused rows to be destroyed that should have survived. This one is the mirror: the bound causes rows to SURVIVE that should be deleted. Establish, with a /tmp probe over real SQLite (NEVER in the repo), which it actually is at the site you found. Do not inherit the description's framing — measure it.
Specifically: build a case with MORE than 100 matching rows and show what the current code leaves behind vs. what it should have removed. State the exact mechanism (scan bound? page bound? delete bound? dedup window?).

=== PHASE 3 — FIX ===
Fix the under-deletion at its cause, not by raising 100 to a bigger number. A larger magic constant is the same defect with a different value. If the bound is load-bearing for query cost, make that explicit and derive the correct behaviour from it; if it is arbitrary, remove it.
🚨 Do NOT weaken, delete, or relax any existing assertion to make tests pass. If one pins the old behaviour, read it, state its intent, and preserve the intent.
ZERO regex — `preg_*()` is banned in src/Teleframe/** (src/Laravel/* and src/Schema/* are allowed).

=== VERIFY (required, report VERBATIM) ===
1. `php -l` every file you change.
2. `timeout`d phpstan level 5 on the files you change: clean.
3. The matching test files, with counts.
4. The /tmp probe, BEFORE and AFTER your fix, showing the rows that were wrongly surviving now correctly removed.
5. A NEGATIVE CONTROL: a case that MUST still be preserved and is not deleted. A fix that deletes more is not obviously better — prove the over-deletion did not come back.
6. Do NOT claim a blanket green tests/ — far too slow on this contended tree. Name exactly what you ran.

=== REPORT ===
- The exact site: file:line, and how you found it (or a clear "not found" with what you searched).
- The measured defect: rows wrongly surviving, before and after, with the mechanism.
- Every hunk, before/after.
- Why you fixed the cause rather than the constant.
- Verbatim probe output, before and after, plus the negative control.
- Which existing assertions you touched (ideally none) and why.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by checking the tree state and locating the site.

Tree is clean except `src/Schema/Generated/Models/TlUser.php` (not mine). Now locating the site.

No `100` here. Searching for the `messages.search` identifier across the tree.

Two candidates. Reading both.

**Found it** — and it is documented in-tree as deliberately out of scope. `src/Teleframe/Store/StoreService.php:1774-1776`:

> NOT FIXED HERE (under-deletion, deliberately out of scope): the hardcoded limit of 100 means a real match ranked beyond the first 100 search hits is never returned and therefore never deleted.

The "substring path" is `messages.search` with `q => $prefix` (line 1765). Now reading the channel + callers.

The precedent is right here: `TelegramVault::listAllEntries()` solved the identical SEARCH_LIMIT problem with an uncapped `getHistory` pagination. Reading both sides.

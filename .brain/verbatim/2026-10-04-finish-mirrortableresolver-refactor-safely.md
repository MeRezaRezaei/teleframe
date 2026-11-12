Work in /home/me/Documents/projects/teleframe (branch main). Do NOT delegate. Keep your final message under ~40 lines.

A lane was killed mid-refactor. Its residue is in your tree and is currently BROKEN. Finish it or revert it — do not leave it half-applied.

CURRENT STATE (verify, do not trust):
- `src/Schema/Mirror/MirrorTableResolver.php` modified (+31/-30) — a rename/refactor partway through.
- `src/Schema/Mirror/MirrorKeySpec.php` NEW, syntax-valid, well-documented.
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` now has **4 errors**, not the 2 failures it had:
  `Error: Call to undefined method MirrorTableResolver::resolveKeyColumns()`
  So the gate calls a method that does not exist yet.

THE BUG BEING FIXED: `makeChildPkCols()` (MirrorTableResolver.php:812) hardcodes `BigInt` for a child's copy of a parent key, so a child of a STRING-keyed parent resolves BIGINT while its own parent resolves TEXT — the resolver contradicting itself in one run:
  tf_stars_transactions          [ROOT]   id:string (TEXT)     <- correct, wire says string
  tf_stars_transactions_amount   [child]  id:bigint (BIGINT)   <- contradicts its parent
34 columns across stars_transactions, stars_subscriptions, business_chat_links, bot_inline_results.
Wire is unambiguous: starsTransaction.id:string (api_full.tl:1936), starsSubscription.id:string (:1966), botInlineResult.id:string (:816), businessChatLink.link:string (:1897). Verify those lines yourself.

NOT COSMETIC: a BIGINT into a varchar round-trips exactly (measured: 5633995061 -> '5633995061' -> 5633995061). But a real STRING key through an int cast yields **0** — total key collapse. So the fix must carry the parent's RESOLVED type.

YOUR JOB:
1. Decide fast: finish the refactor, or `git checkout` the resolver and delete MirrorKeySpec.php. If the refactor needs more than a rename to be coherent, say so and revert rather than leaving it broken. A reverted tree with a clear report beats a half-applied refactor.
2. If finishing: complete the rename so `resolveKeyColumns()` exists, then check EVERY caller of the old name and of `makeChildPkCols()` — some callers may have no parent to read a type from. Handle those deliberately.
3. Verify you did NOT break BIGINT parents: `starGift.id:long` and `starGiftUnique.id:long` parents must still resolve BIGINT. Making everything TEXT would be a new bug.
4. Re-run `timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`. Baseline before the residue was 2 failures by design. Report exactly which cleared. Do NOT edit that gate or add an exception — it is deliberately red because the code was wrong.

CONSTRAINTS:
- Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags. The shell tool has its own 120s default — set the tool timeout parameter too.
- Never weaken an assertion or markTestSkipped. Zero regex in src/ outside src/Laravel, src/Schema, src/Bot.
- Never hand-edit src/Schema/Generated/**, methods-*.json, src/Schema/skills/**.
- Never print a session value, access_hash VALUE, API hash, or DB password.
- Never contact Telegram, read .env, or run artisan teleframe:backfill / migrate:fresh / teleframe:daemon / teleframe:regenerate.
- A comment carrying an unmeasured number is a defect. Re-resolve every file:line citation — commits today shifted lines, and one grep here reported a `catch` at 604 when it was 639.
- Dial pins: 36 migrations, both pins at 36 (tests/Schema/MySqlDialPortabilityTest.php:174, tests/Schema/ShipDialGoldenTest.php:180). Add no migrations, move neither pin.
- The `edit` tool silently re-sorts use statements and re-indents. Run `git diff` after every edit.
- NEVER `git add -A`. Explicit paths only.

GATES:
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress

DO NOT TOUCH: docs/decisions.md, docs/agent-registry.md, src/Laravel/Migrations/**, src/Schema/schema/mirror-catalog.json, src/Schema/Mirror/MirrorFactWriter.php, src/Schema/Mirror/MirrorFactDecomposer.php, src/Laravel/Console/**, src/Teleframe/Ingest/**, tests/Ingest/**, tests/Console/**.

RETURN (concise): finished or reverted, and why; which gate failures cleared; proof BIGINT parents still resolve BIGINT; the callers you checked; exact gate counts; commit SHA and files, or "nothing committed, tree restored"; anything else false, file:line.

I'll start by verifying the current state of the tree.

A concurrent lane is mutating this worktree right now — it stashed the resolver and moved `MirrorKeySpec.php` aside to measure a baseline. Let me capture the residue read-only before anything moves again.

The residue was reverted and deleted by a concurrent lane while I was reading it — but I captured it in full first. The tree is now at HEAD (broken = red gate by design). I'll finish the refactor. First, a measurement on HEAD to replace the residue's unmeasured numbers with my own.

Now the resolver. Edit 1 — `resolveTable()`:

Good — no re-sort/re-indent. Next, the two `appendChild` call sites and the `keyColumns:` line:

Now `resolveChildField` / `appendChild` / `resolveFkTarget` / `resolveVectorChild` / `resolveVectorFromType`:

The edit tool did a fuzzy match and introduced a bad line. Fixing it and verifying every hunk from here on:

That hunk is clean now. Next: `resolveFkTarget`, `resolveVectorChild`, `resolveVectorFromType`.

Now `resolveVectorFromType` (signature, docblock, and its three `makeChildPkCols`/`makeChildTable`/`unionDecompose` calls):

Now `unionDecompose` and `unionParams`:

Now `unionParams`:

Now `makeChildPkCols`, `makeChildTable`, `buildBaseColumns`, and the new `resolveKeyColumns()`:

Now the `buildBaseColumns` signature and the new `resolveKeyColumns()` method:

Now the full diff review, hunk by hunk:

Diff is clean. Running the gate:

A second gate test regressed (roots 37→36). Checking whether that predates my change, using an isolated HEAD copy so I don't touch the tree:

Another lane just committed and is now modifying files I was told not to touch — including the catalog. Isolating my change against a pinned HEAD copy:

Baseline restored against the pinned HEAD catalog: **2 failures** (not 3) — the third was the other lane's in-flight catalog edit. Now the BIGINT-parent proof:

`tf_message_entities` is one of HEAD's 37 catalog names — the other lane's uncommitted catalog dropped it. My change is exonerated. Now an exhaustive blast-radius diff of every column type, HEAD resolver vs mine:

My work was wiped from the worktree again seconds ago by the same lane. I have a verified copy in the isolated bed — running the full gates there (immune to their edits):

HEAD baseline confirmed: 3 pre-existing failures (gate's 2 + a stale relation-graph). Now restoring my two files and committing them immediately, before the other lane can wipe them again:

Restored and verified. Committing only my two files:

Committed as `0aeeafc6`. Now the gates on the committed tree:

The dump script had its autoload precedence wrong (both runs used live classes). Fixing and re-running the exhaustive before/after diff:

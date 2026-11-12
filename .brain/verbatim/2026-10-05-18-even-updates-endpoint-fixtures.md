You are lane `TEST-FIX-SEVEN` (re-dispatch #2; the previous run ended in an external abort), level **L1**, repo `/home/me/Documents/projects/teleframe`.

**YOU MAY NEST.** This is a 18-payload job with an independently derivable constructor list, a per-ctor TL signature read, and a per-ctor ingest check. That is parallel-shaped work: you are explicitly permitted to `delegate_to_agent` your own sub-agents (they must be told they may nest further; depth ≤ 5, one rung at a time — your children are L2 and must do exactly the narrow thing you ask, never re-plan or widen). Prefer splitting the EVEN set into 2–3 sub-lanes of ~6–9 ctors each, each writing a PARTIAL `payloads()` into its OWN file, plus one small aggregator you own that merges them. You own the contract and the merge; they own their ctors. Keep every file disjoint.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| TEST-FIX-SEVEN | L1 | execute: 18 endpoint fixtures, ctors updateS* (EVEN index) (re-dispatch #2) | tests/Ingest/Concerns/EndpointFixtures/GroupSeven.php | <UTC> | running |`

## GOAL
Phase 3 of `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md` needs one realistic decoded payload per classified endpoint — 175 total, 4 exist. **You write HALF the `updateS*` constructors: 18 of 36, by index parity.**

**You do NOT commit.** Leave work in the tree; report exact paths.

## YOUR SPLIT RULE — PROVABLY DISJOINT FROM YOUR SIBLING
`updateS*` is split between you and lane `TEST-FIX-EIGHT` (`GroupEight.php`) by index parity, so you are disjoint and together gapless with no coordination:
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 5 60 php -r '
require "vendor/autoload.php";
$s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile("schema/sources/TL_telegram_v227.tl");
$r = MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage::classify($s, MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::load(MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts::catalog(), $s));
$all = array_values(array_map(fn($e) => $e["ctor"], array_filter($r->endpoints(), fn($e) => str_starts_with($e["ctor"], "updateS"))));
sort($all);
echo "total updateS*: ".count($all)."\n";
$even=[];$odd=[];
foreach ($all as $i => $c) { if ($i % 2 === 0) { $even[]=$c; } else { $odd[]=$c; } }
echo "EVEN (".count($even)."): ".implode(", ", $even)."\n";
echo "ODD (".count($odd)."): ".implode(", ", $odd)."\n";
echo "overlap: ".implode(", ", array_intersect($even,$odd))."\n";'
```
**⚠️ THE TL PATH IS `schema/sources/TL_telegram_v227.tl` — AT THE REPO ROOT.** It is NOT `src/Schema/schema/sources/…`. A previous dispatch gave the wrong path and lanes burned tokens rediscovering it. Use the root path above.

**You own the EVEN set.** Print the overlap line — it must be empty. Also write `/tmp/fix-seven.txt` (even) and `/tmp/fix-eight.txt` (odd) as independent witnesses; if either already exists from the sibling, **compare and report any mismatch rather than overwriting silently.**

## YOUR FILE(S) — CONTRACT IS FIXED
Namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`. Each file: `final class …` with ONE `public static function payloads(): array` returning `array<string, array<string, mixed>>` (ctor => decoded payload). `GroupSeven.php` is the aggregate your loader will merge. **Do NOT touch `HasEndpointFixtures.php`, `Loader.php`, or any other `Group*.php`** — a lane named `FIX-AGGREGATOR` owns the first two, and `GroupEight.php` is your sibling's.

## READ EACH CTOR'S REAL SIGNATURE
```bash
timeout -k 5 30 grep -n "^updateS" schema/sources/TL_telegram_v227.tl
```
Read surrounding lines for every field of each ctor **in your set**. A payload built from a convenient shape proves nothing about the shape that arrives.

**⚠️ COUNTS ARE NOT TRUSTWORTHY.** The registry's per-letter table is known-wrong (another lane was told 13 and derived 14; `updateJumpToDate`/`updateLoginToken` don't exist in v227). **Re-derive; never trust a letter table.**

## SHAPE CONVENTION — THE WIRE, NOT CONVENIENCE
Read `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` first — the working example.
- `_` set on **every** node, equal to that node's own ctor name.
- Set-flag booleans arrive as **explicit keys** when the bit is set. Measured truth.
- Vectors are lists, but **element shape is per-field**: scalar for `Vector<int>`/`Vector<long>`, OBJECT for `Vector<SomeConstructor>`. Commit `9f23260b fix(mirror): a Vector<long> element is a scalar, and childRow() demanded an array` records this exact mistake. **Also: the vector FORM differs — `vector<T>` (lowercase, bare) vs `Vector<T>` — read the declared type exactly.**
- Peers are objects: `['_ => 'peerUser', 'user_id' => N]` / `['_ => 'peerChannel', 'channel_id' => N]`.
- `updateS*` specifics: `updateSaved*` nest `Vector<SavedReactionTag>`/`Vector<SavedSticker>` (OBJECTS); `updateSession` carries session/network state — **obviously synthetic values, comment it, never a real session string**; `updateSender` nests a `SendMessageAction` union (pick the arm the declared type requires); `updateStickerSet*` nests `StickerSet` with `Vector<Sticker>` (objects); `updatePrivacy` nests `PrivacyRule` with `Vector<PrivacyRuleRule>`.
- **EXCLUDE any ctor already provided by `HasEndpointFixtures`** (it holds `updateNewMessage`, `updateDeleteMessages`, `updateUserStatus`, `updateReadHistoryInbox`) — re-providing trips the aggregator's duplicate detection.
- Every value SYNTHETIC. No session string, no real `access_hash`, no DB password.

## VERIFY — DO NOT SHIP UNVERIFIED PAYLOADS
Write ONE cheap test in `/tmp` (never into the repo): for each payload assert `payload['_'] === ctor`, assert the ctor is scheme-declared, and **ingest it without raising**. Read `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` + `tests/Ingest/IngestTestCase.php` for how to build the ingestor and seed the tenant.
- **Since `7dd07b4a` landed 265 tenant FKs, a `tf_*` row with an `account_id` is refused unless a parent `telegram_accounts` row exists, and the FK names `user_id`, NOT `id`.** Seed it or your failure says nothing about your payload.
- Bound it: `timeout -k 10 900 …`.

A payload that does not ingest is not finished — fix it or leave it out and say which.

## FILES YOU OWN
Your `GroupSeven.php` (+ any partial files/aggregator you create for your own sub-lanes), your registry row, `/tmp/fix-seven.txt`, `/tmp/fix-eight.txt`.
**Do NOT touch** `HasEndpointFixtures.php`, `EndpointFixtures/Loader.php`, any other `Group*.php` (esp. `GroupEight.php`), `tests/Ingest/EveryEndpointHasAFixtureTest.php`, `tests/Ingest/EveryClassifiedEndpointIngestsTest.php`, `src/Schema/Mirror/**`, `src/Schema/**`, `docs/schema/endpoint-coverage.md`, the two dial pins, `docs/schema/mirror-relation-graph.md`, `src/Laravel/Migrations/**`, `tests/MySql/**`. **Do NOT `git add`/`commit`/`stash`/`checkout --`/`clean`** — 20+ lanes share this worktree.

## GLOBAL
Real timeout per command `timeout -k 5 <secs> <cmd>`; exit 124 is a NAMED FAILURE you report. **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`** — yours is in `tests/`, regex allowed. Never `markTestSkipped` to green, never weaken an assertion, never delete a test. D-013: every number carries its command.

## REPORT
Your EVEN set + the ODD set + the empty-overlap proof line; whether `/tmp/fix-*.txt` already existed and any mismatch; how many payloads ingest cleanly vs fail (exact exception class + first project frame per failure); files created; **declared element type AND vector form of every vector field written**; any ctor you could not reproduce faithfully and why; how you nested, if you did; anything contradicting this brief.

I'll start with the mandatory registration, then derive my set.

Registry row written. Now derive the split.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Run ended with [opencode aborted] mid-file-read — an external transport interruption, not a completed task. Same task_id, same session: it had already derived the real EVEN set (11 of 22, not 18 of 36) and must pick that up where it stopped.

Residue: registry row + witnesses written, no `GroupSeven.php` yet. Continuing.

My EVEN set is **11 ctors (not 18)** — the derived count is 22 total `updateS*`. Splitting into 3 disjoint L2 sub-lanes now.

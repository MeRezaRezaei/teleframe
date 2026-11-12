You are lane `TEST-FIX-SEVEN`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before read anything else): append one row to `docs/agent-registry.md`:
`| TEST-FIX-SEVEN | L1 | execute: 18 endpoint fixtures, ctors updateS* (EVEN index) | tests/Ingest/Concerns/EndpointFixtures/GroupSeven.php | <UTC timestamp> | running |`

## THE GOAL
Phase 3 of the plan (`docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`) requires **one realistic decoded payload per classified MTProto endpoint** — 175 of them, of which 4 exist. `EndpointCoverage::classify()` says every one of the 175 is currently `unmodelled`. **You write YOUR share: HALF of the `updateS*` constructors — 18 of the 36, selected by an EVEN index rule.**

You do NOT commit. Leave work in the tree, report exact paths.

## YOUR SPLIT RULE — IT MUST BE PROVABLY DISJOINT FROM YOUR SIBLING
The `updateS*` family has 36 members and is split between you and lane `TEST-FIX-EIGHT` by an **index parity rule**, so the two are disjoint and together gapless without any coordination:
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 5 60 php -r '
require "vendor/autoload.php";
$s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile("src/Schema/schema/sources/TL_telegram_v227.tl");
$r = MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage::classify($s, MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::load(MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts::catalog(), $s));
$all = array_values(array_map(fn($e) => $e["ctor"], array_filter($r->endpoints(), fn($e) => str_starts_with($e["ctor"], "updateS"))));
sort($all);
echo "total updateS*: ".count($all)."\n";
$even = []; $odd = [];
foreach ($all as $i => $c) { if ($i % 2 === 0) { $even[] = $c; } else { $odd[] = $c; } }
echo "EVEN (".count($even)."): ".implode(", ", $even)."\n";
echo "ODD  (".count($odd)."): ".implode(", ", $odd)."\n";
echo "overlap: ".implode(", ", array_intersect($even, $odd))."\n";'
```
**You own the EVEN set.** Print the overlap line — it must be empty. Then persist your sorted set to `/tmp/fix-seven.txt` and `/tmp/fix-eight.txt` (the odd set) so the sibling lane can verify disjointness too; **do NOT write the sibling's file for it**, write both and say so, since a `/tmp` file cannot collide with the repo and an independent witness is worth more than a negotiation.

## YOUR FILE — THE CONTRACT IS FIXED, CODE AGAINST IT EXACTLY
Create **`tests/Ingest/Concerns/EndpointFixtures/GroupSeven.php`**:
- Namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- `final class GroupSeven`
- ONE public static method: `public static function payloads(): array` returning `array<string, array<string, mixed>>`.

**Eight sibling lanes write sibling `Group*.php` files in this same directory right now.** Do not touch, read-modify, or create any file other than your own `GroupSeven.php`. A lane named `FIX-AGGREGATOR` is concurrently writing `HasEndpointFixtures.php` and a `Loader.php` in this directory — **do not touch either.**

## READ EACH CTOR'S REAL SIGNATURE
```bash
timeout -k 5 30 grep -n "^updateS" src/Schema/schema/sources/TL_telegram_v227.tl
```
Read surrounding lines for every field of each ctor **in your set**. **A payload built from a convenient shape proves nothing about the shape that arrives.**

**NOTE ON YOUR GROUP SPECIFICALLY:** `updateS*` spans stickers, saved-gifts, scheduled messages, sessions, sender, and privacy — a genuinely heterogeneous letter. Concretely expect members like `updateStickerSets`, `updateStickerSetOrder`, `updateSavedGifts`, `updateSavedStarGifts`, `updateScheduledMessage`, `updateScheduledHistoryPts`, `updateSession`, `updateSender`, `updatePrivacy`, `updateStarsBalance`, `updateSavedRingtones`, `updateSavedReactionTags`, `updateSavedStickers`, `updateSavedGifs`, `updateSavedMemes`, `updateSavedEmojiTags`. Hazards specific to you:
- **`updateSavedReactionTags` / `updateSavedStickers` / `updateSavedGifs` nest `Vector<SavedReactionTag>` / `Vector<SavedSticker>`** — element shape is an OBJECT per the TL, not a scalar. Read each field's declared element type individually; a sibling lane's `Vector<int>` in a delete payload is scalars, yours are mostly not.
- **`updateSession` carries session/network state** including a `flags` word and DC ids. **Use obviously synthetic values and say so in a comment. Never put anything resembling a real session string or credential in this repo.**
- **`updateSender` nests a `SendMessageAction`-family object.** Read the union in the TL; pick the arm the declared type requires.
- **`updateStickerSet*` nests `StickerSet`** with a `Vector<Sticker>` of objects.
- `updatePrivacy` nests a `PrivacyRule` whose `rules` field is `Vector<PrivacyRuleRule>` — objects.

## THE SHAPE CONVENTION — FOLLOW THE WIRE, NOT CONVENIENCE
Read `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` first; it is the working example of the real decode convention. The rules:
- `_` is set on **every** constructor node, equal to that node's own constructor name.
- Set-flag booleans arrive as **explicit keys** when the flag bit is set, not absent-when-false. Measured Teleframe truth.
- Vectors are **lists**, but element shape is per-field: scalar for `Vector<int>`/`Vector<long>`, object for `Vector<SomeConstructor>`. Commit `9f23260b fix(mirror): a Vector<long> element is a scalar, and childRow() demanded an array` records this exact class of mistake.
- Peers are **objects**: `['_ => 'peerUser', 'user_id' => N]` / `['_ => 'peerChannel', 'channel_id' => N]`.
- Every value SYNTHETIC. No session string, no real `access_hash`, no database password. `access_hash` values must be obviously fake integers.

## VERIFY — DO NOT SHIP UNVERIFIED PAYLOADS
Write ONE cheap test of your own in `/tmp` (never into the repo) that, for each of your payloads: asserts `payload['_'] === ctor`, asserts the ctor is one the scheme declares, and ingests it. **Ingesting must not raise.** Use the existing harness:
- Read `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` and `tests/Ingest/IngestTestCase.php` to find how to construct the ingestor and seed the tenant.
- **Since `7dd07b4a` landed 265 tenant FKs, a `tf_*` row carrying an `account_id` is refused unless a parent `telegram_accounts` row exists, and the FK names `user_id`, not `id`.** Seed it, or your failure will be an FK error that says nothing about your payload.
- Run bounded: `timeout -k 10 900 vendor/bin/phpunit --no-coverage --filter <your-filter>` or `timeout -k 5 900 php /tmp/…`.

Then report: how many of your payloads ingest without raising, and for any that do not, the exact exception class and first project frame. **A payload that does not ingest is not finished — fix it or leave it out and say which.**

## FILES YOU OWN (and only this one)
- `tests/Ingest/Concerns/EndpointFixtures/GroupSeven.php`
- your own row in `docs/agent-registry.md` (append only)
- `/tmp/fix-seven.txt` and `/tmp/fix-eight.txt` (witness files, outside the repo)

**Do NOT touch** `tests/Ingest/Concerns/HasEndpointFixtures.php`, `tests/Ingest/Concerns/EndpointFixtures/Loader.php` or any other `Group*.php` — **in particular `GroupEight.php` is your sibling's, not yours** (concurrent lanes), `tests/Ingest/EveryEndpointHasAFixtureTest.php` (FIX-AGGREGATOR owns it), `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` (a landed lane owns it), `src/Schema/Mirror/**`, `src/Schema/**`, `docs/schema/endpoint-coverage.md` (generated), `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the dial pins — integrator owns them), `docs/schema/mirror-relation-graph.md` (generated; D-012), `src/Laravel/Migrations/**`, `tests/MySql/**`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorTableResolver.php`.
**Do not run `git add`, `git commit`, `git stash`, `git checkout --`, or `git clean`** — twenty lanes share this worktree.

## GLOBAL CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your file is in `tests/`, so regex is allowed.**
- Never `markTestSkipped` to reach green. Never weaken an assertion. Never delete a test.
- D-013: every number you publish carries the command that produced it.

## REPORT BACK (paste real output)
- Your EVEN set and the ODD set, the parity rule output, and the **empty-overlap proof line**.
- How many of your payloads ingest cleanly vs fail, with the exact exception class and first project frame for each failure.
- The file you created, and confirmation that you touched nothing else (especially `GroupEight.php`).
- **The declared element type of every vector field you wrote.**
- Any ctor whose TL shape you could not faithfully reproduce, and why.
- Anything that contradicts this task description — say so plainly.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Run ended with [opencode aborted] — an external interruption, not a completed task. Same task_id, same session, full context intact; picking the original task back up where it stopped.

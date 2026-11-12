You are lane `TEST-FIX-PRQ`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before reading anything else): append one row to `docs/agent-registry.md`:
`| TEST-FIX-PRQ | L1 | execute: ~33 endpoint fixtures, ctors updateP* + updateQ* + updateR* | tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php | <UTC timestamp> | running |`

## THE GOAL
Phase 3 of the plan (`docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`) requires **one realistic decoded payload per classified MTProto endpoint** — 175 of them, of which 4 exist. `EndpointCoverage::classify()` says every one of the 175 is currently `unmodelled`. **You write YOUR share: the `updateP*`, `updateQ*` and `updateR*` constructors — measured 17 + 2 + 14 = 33. This is the LARGEST group. Budget your effort accordingly.**

You do NOT commit. Leave work in the tree, report exact paths.

## YOUR FILE — THE CONTRACT IS FIXED, CODE AGAINST IT EXACTLY
Create **`tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php`**:
- Namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- `final class GroupPRQ`
- ONE public static method: `public static function payloads(): array` returning `array<string, array<string, mixed>>` — ctor name => decoded payload.

**Eight sibling lanes write sibling `Group*.php` files in this same directory right now.** Do not touch, read-modify, or create any file other than your own `GroupPRQ.php`. A lane named `FIX-AGGREGATOR` is concurrently writing `HasEndpointFixtures.php` and a `Loader.php` in this directory — **do not touch either**; your file must simply satisfy the contract so its loader can merge you.

## DERIVE YOUR CTOR LIST — NEVER TRANSCRIBE IT
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 5 60 php -r '
require "vendor/autoload.php";
$s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile("src/Schema/schema/sources/TL_telegram_v227.tl");
$r = MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage::classify($s, MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::load(MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts::catalog(), $s));
$mine = array_values(array_filter($r->endpoints(), fn($e) => preg_match("/^update[PQR]/", $e["ctor"])));
echo "mine: ".count($mine)."\n";
foreach ($mine as $e) { echo $e["ctor"]."\t".$e["kind"]."\n"; }'
```
Record that count with the command. It should be ~33; if it differs, **use your number and say so.** Note a prior registry entry claimed 34 for this group and the letter counts sum to 33 — **reconcile that discrepancy explicitly in your report** rather than silently picking one.

Then, for EACH ctor, read its actual signature from the TL — field names, types, flags are the ground truth:
```bash
timeout -k 5 30 grep -nE "^update(P|Q|R)" src/Schema/schema/sources/TL_telegram_v227.tl
```
Read surrounding lines for every field. **A payload built from a convenient shape proves nothing about the shape that arrives.**

**NOTE ON YOUR GROUP SPECIFICALLY:** `updateP*` is the peer-typing cluster (`updatePeer`, `updatePeerHistory`, `updatePeerSettings`, `updatePeerBlocked`, `updatePinnedDialogs`, `updatePinnedMessage`, `updatePhoneCall`… no, that is N). `updateQ*` is `updateQuickReply`/`updateQuickAnswers` (bots). `updateR*` is the **big reaction/peer-status cluster** (`updateReadHistoryInbox` is ALREADY a worked example — EXCLUDE IT, `updateReadHistoryOutbox`, `updateReadFeaturedEmojiStickers`, `updateRecentStickers`, `updateReplyHeader`, `updateSavedRingtones`, `updateTranscribedAudio`, `updateUserTyping`…). Hazards specific to you:
- **EXCLUDE the four already-provided ctors**: `updateNewMessage`, `updateDeleteMessages`, `updateUserStatus`, `updateReadHistoryInbox`. They live in `HasEndpointFixtures` and re-providing them will trip the aggregator's duplicate detection and risk overwriting the worked example.
- **`updatePeer*` payloads nest a full `Peer` object** — read the `Peer` union in the TL (`peerUser`, `peerChat`, `peerChannel`, and the `PeerForbidden` side) and pick the arm the field's declared type requires. **The field's type determines which arm; do not default to `peerUser` out of convenience.**
- **`updatePinnedDialogs` nests `Vector<Dialog>`** whose elements are OBJECTS, not scalars. **A sibling lane writes `updateDeleteMessages` whose `Vector<int>` elements ARE scalars.** Read each field's declared element type individually — this is exactly the class of mistake commit `9f23260b fix(mirror): a Vector<long> element is a scalar, and childRow() demanded an array` records, in the opposite direction.
- Reaction payloads (`update…Reactions`, `updatePeerReactions`) nest `MessageReactions` with a `Vector<Reaction>` of objects.

## THE SHAPE CONVENTION — FOLLOW THE WIRE, NOT CONVENIENCE
Read `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` first; it is the working example of the real decode convention. The rules:
- `_` is set on **every** constructor node, equal to that node's own constructor name.
- Set-flag booleans arrive as **explicit keys** when the flag bit is set, not absent-when-false. Measured Teleframe truth.
- Vectors are **lists**, but element shape is per-field: scalar for `Vector<int>`/`Vector<long>`, object for `Vector<SomeConstructor>`. Do not assume.
- Peers are **objects**: `['_ => 'peerUser', 'user_id' => N]` / `['_ => 'peerChannel', 'channel_id' => N]`.
- Every value SYNTHETIC. No session string, no real `access_hash`, no database password. `access_hash` values must be obviously fake integers.

## VERIFY — DO NOT SHIP UNVERIFIED PAYLOADS
Write ONE cheap test of your own in `/tmp` (never into the repo) that, for each of your payloads: asserts `payload['_'] === ctor`, asserts the ctor is one the scheme declares, and ingests it. **Ingesting must not raise.** Use the existing harness:
- Read `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` and `tests/Ingest/IngestTestCase.php` to find how to construct the ingestor and seed the tenant.
- **Since `7dd07b4a` landed 265 tenant FKs, a `tf_*` row carrying an `account_id` is refused unless a parent `telegram_accounts` row exists, and the FK names `user_id`, not `id`.** Seed it, or your failure will be an FK error that says nothing about your payload.
- Run bounded: `timeout -k 10 900 vendor/bin/phpunit --no-coverage --filter <your-filter>` or `timeout -k 5 900 php /tmp/…`.

Then report: how many of your payloads ingest without raising, and for any that do not, the exact exception class and first project frame. **A payload that does not ingest is not finished — fix it or leave it out and say which.**

## FILES YOU OWN (and only this one)
- `tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php`
- your own row in `docs/agent-registry.md` (append only)

**Do NOT touch** `tests/Ingest/Concerns/HasEndpointFixtures.php`, `tests/Ingest/Concerns/EndpointFixtures/Loader.php` or any other `Group*.php` (concurrent lanes), `tests/Ingest/EveryEndpointHasAFixtureTest.php` (FIX-AGGREGATOR owns it), `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` (a landed lane owns it), `src/Schema/Mirror/**`, `src/Schema/**`, `docs/schema/endpoint-coverage.md` (generated), `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the dial pins — integrator owns them), `docs/schema/mirror-relation-graph.md` (generated; D-012), `src/Laravel/Migrations/**`, `tests/MySql/**`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorTableResolver.php`.
**Do not run `git add`, `git commit`, `git stash`, `git checkout --`, or `git clean`** — twenty lanes share this worktree.

## GLOBAL CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your file is in `tests/`, so regex is allowed.**
- Never `markTestSkipped` to reach green. Never weaken an assertion. Never delete a test.
- D-013: every number you publish carries the command that produced it.

## REPORT BACK (paste real output)
- Your derived ctor list and count, with the command, **and your explicit reconciliation of the 33-vs-34 discrepancy.**
- Confirmation that you excluded the four already-provided ctors.
- How many of your payloads ingest cleanly vs fail, with the exact exception class and first project frame for each failure.
- The file you created, and confirmation that you touched nothing else.
- **The declared element type of every vector field you wrote.**
- Any ctor whose TL shape you could not faithfully reproduce, and why.
- Anything that contradicts this task description — say so plainly.

I'll start with my first action — the registry row.

Registry row appended. Now deriving my ctor list.

The named file doesn't exist — finding the real one.

Both schemes give **34**, not 33. Let me get the exact list.

Reconciled: **34** classified in my range, of which `updateReadHistoryInbox` is the pre-provided one → **33 to write**. Let me confirm against the 175-endpoint scheme the task named.

**33** confirmed — the task's number is right, the "34" registry claim is the raw classified count before the exclusion. Now reading the shape convention.

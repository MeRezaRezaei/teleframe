You are lane `TEST-FIX-AB`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before reading anything else): append one row to `docs/agent-registry.md`:
`| TEST-FIX-AB | L1 | execute: 24 endpoint fixtures, ctors updateA* + updateB* | tests/Ingest/Concerns/EndpointFixtures/GroupAB.php | <UTC timestamp> | running |`

## THE GOAL
Phase 3 of the plan (`docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`) requires **one realistic decoded payload per classified MTProto endpoint** — 175 of them, of which 4 exist. `EndpointCoverage::classify()` says every one of the 175 is currently `unmodelled`. **You write YOUR share of the payloads: the `updateA*` and `updateB*` constructors — measured 3 + 21 = 24.**

You do NOT commit. Leave work in the tree, report exact paths.

## YOUR FILE — THE CONTRACT IS FIXED, CODE AGAINST IT EXACTLY
Create **`tests/Ingest/Concerns/EndpointFixtures/GroupAB.php`**:
- Namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- `final class GroupAB`
- ONE public static method: `public static function payloads(): array` returning `array<string, array<string, mixed>>` — ctor name => decoded payload.

**Eight sibling lanes write sibling `Group*.php` files in this same directory right now.** Do not touch, read-modify, or create any file other than your own `GroupAB.php`. A lane named `FIX-AGGREGATOR` is concurrently writing `HasEndpointFixtures.php` and a `Loader.php` in this directory — **do not touch either**; your file must simply satisfy the contract so its loader can merge you.

## DERIVE YOUR CTOR LIST — NEVER TRANSCRIBE IT
A hand-written list of ctor names is a second copy of the scheme; it drifts the moment the schema pipeline runs, at which point the coverage claim becomes a lie that still reads as a safety net. Derive it:
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 5 60 php -r '
require "vendor/autoload.php";
$s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile("src/Schema/schema/sources/TL_telegram_v227.tl");
$r = MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage::classify($s, MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::load(MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts::catalog(), $s));
$mine = array_values(array_filter($r->endpoints(), fn($e) => preg_match("/^update[AB]/", $e["ctor"])));
echo "mine: ".count($mine)."\n";
foreach ($mine as $e) { echo $e["ctor"]."\t".$e["kind"]."\n"; }'
```
Record that count with the command. It should be 24; if it differs, **use your number and say so.**

Then, for EACH ctor, read its actual signature from the TL — the field names, types and flags are the ground truth for the payload shape:
```bash
timeout -k 5 30 grep -n "^updateA\|^updateB" src/Schema/schema/sources/TL_telegram_v227.tl
```
Read the surrounding lines for each to get every field. **A payload built from a convenient shape proves nothing about the shape that arrives.**

## THE SHAPE CONVENTION — FOLLOW THE WIRE, NOT CONVENIENCE
Read `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` first; it is the working example of the real decode convention. The rules:
- `_` is set on **every** constructor node, and equals that node's own constructor name.
- Set-flag booleans arrive as **explicit keys** (`'out' => true` when the flag bit is set), not absent-when-false. This is measured Teleframe truth, not a style choice.
- Vectors are **lists** (PHP arrays), including `Vector<long>`, whose elements are **scalars**, not arrays.
- Peers are **objects**: `['_ => 'peerUser', 'user_id' => N]` or `['_ => 'peerChannel', 'channel_id' => N]`.
- Bare-paramless constructors are pure aggregation nodes: `['_ => 'chatPhotoEmpty']`.
- Every value SYNTHETIC. No session string, no real `access_hash`, no database password. `access_hash` values must be obviously fake integers.

**The bug this convention exists to prevent, for real:** commit `9f23260b fix(mirror): a Vector<long> element is a scalar, and childRow() demanded an array` — `MessageAction.users` is `Vector<long>`, so a fixture that shaped its elements as arrays raised a fatal `TypeError`. Check every vector's declared element type in the TL before you write it.

## VERIFY — DO NOT SHIP UNVERIFIED PAYLOADS
Write ONE cheap test of your own in `/tmp` (never into the repo) that, for each of your payloads: asserts `payload['_'] === ctor`, asserts the ctor is one the scheme declares, and ingests it. **Ingesting must not raise.** Use the existing harness:
- Read `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` and `tests/Ingest/IngestTestCase.php` to find how to construct the ingestor and how to seed the tenant.
- **Since `7dd07b4a` landed 265 tenant FKs, a `tf_*` row carrying an `account_id` is refused unless a parent `telegram_accounts` row exists, and the FK names `user_id`, not `id`.** Seed it, or your failure will be an FK error that says nothing about your payload.
- Run it bounded: `timeout -k 10 600 vendor/bin/phpunit --no-coverage --filter <your-filter>` or a direct script with `timeout -k 5 600 php /tmp/…`.

Then report: how many of your 24 payloads ingest without raising, and for any that do not, the exact exception class and first project frame. **A payload that does not ingest is not finished — fix it or leave it out and say which.**

## FILES YOU OWN (and only this one)
- `tests/Ingest/Concerns/EndpointFixtures/GroupAB.php`
- your own row in `docs/agent-registry.md` (append only — never rewrite other lanes' rows)

**Do NOT touch** `tests/Ingest/Concerns/HasEndpointFixtures.php`, `tests/Ingest/Concerns/EndpointFixtures/Loader.php` or any other `Group*.php` (concurrent lanes), `tests/Ingest/EveryEndpointHasAFixtureTest.php` (FIX-AGGREGATOR owns it), `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` (a landed lane owns it), `src/Schema/Mirror/**`, `src/Schema/**`, `docs/schema/endpoint-coverage.md` (generated), `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the dial pins — integrator owns them), `docs/schema/mirror-relation-graph.md` (generated; D-012 — never regenerate from a dirty tree), `src/Laravel/Migrations/**`, `tests/MySql/**`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorTableResolver.php`.
**Do not run `git add`, `git commit`, `git stash`, `git checkout --`, or `git clean`** — twenty lanes share this worktree.

## GLOBAL CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report, never a silent retry.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your file is in `tests/`, so regex is allowed there.**
- Never `markTestSkipped` to reach green. Never weaken an assertion. Never delete a test.
- D-013: every number you publish carries the command that produced it.

## REPORT BACK (paste real output)
- Your derived ctor list and count, with the command.
- How many of your payloads ingest cleanly vs fail, with the exact exception class and first project frame for each failure.
- The file you created, and confirmation that you touched nothing else.
- Any ctor whose TL shape you could not faithfully reproduce, and why.
- Anything that contradicts this task description — say so plainly.

I'll start with the registry row, then derive my ctor list.

You are lane `FIX-D`, **child level L2** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`.

**L2 contract — what you owe and what you must NOT do.** You owe exactly ONE artifact: `tests/Ingest/Concerns/EndpointFixtures/GroupD.php`. You must NOT re-plan the wave, must NOT widen scope to any other letter, must NOT spawn further subagents, must NOT edit ANY other file in the repo (no `git commit`, no touching shared gates, no editing `Loader.php`). Doing another lane's work is a level-drift failure even if the work looks helpful.

## GOAL
Write the endpoint-fixture group file for the letter **D** — the endpoints whose constructor name has **D** at index 6 (the first character after the literal string `update`), uppercased. Roughly 12 endpoints.

## READ FIRST (mandatory, in this order)
1. `tests/Ingest/Concerns/EndpointFixtures/Loader.php` — THE CONTRACT. Read it in full. It states the exact file-naming, namespace, accepted declaration form (a `trait` or a `final class`), and the 4+ shape rules it enforces. Coding against prose instead of this file produces fixtures that look present and ingest as nothing.
2. `tests/Ingest/Concerns/EndpointFixtures/GroupMN.php` — a landed sibling. Copy its conventions exactly: docblock style, the measurement command in the docblock, the shape convention notes.
3. `tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php` — a second landed sibling, for the `letters()` method shape.

## YOUR SLICE — DERIVE IT, NEVER TRANSCRIBE IT
The owned endpoints are the layer-227 constructors whose `substr($ctor, 6, 1)` uppercases to `D`. **Derive the list yourself from the parsed TL — do NOT copy a count from any plan or table, and do NOT hand-write it.** Use exactly this, run from the repo root:

```bash
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  foreach ($u as $k) { if (strtoupper(substr($k,6,1)) === "D") echo $k, "\n"; }'
```

Paste that command AND its real output into your file's docblock as the measurement that produced the slice. A docblock number you did not measure is a defect.

## YOUR ARTIFACT
Create `tests/Ingest/Concerns/EndpointFixtures/GroupD.php`:

- namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- declare it in the form `Loader.php` accepts (match a landed sibling's form exactly)
- `public static function letters(): array` — returns `['D']`, UPPERCASE, non-empty
- `public static function payloads(): array` — a map `ctorName => decoded payload array`, one entry per endpoint you derived, **no ctor you did not derive**, and **every** ctor you provide must have `D` at index 6 (provided-but-not-owned is a HARD FAILURE the loader raises)

## PAYLOAD SHAPE RULES (from the landed siblings — follow them exactly)
- `_` set on **every** constructor node, value = the BARE constructor name. No `#hex` ids anywhere.
- Vectors are PHP lists. Peers are objects (`peerUser#user_id`, `peerChannel#channel_id`, `peerChat#chat_id`).
- Set-flag booleans appear as **explicit keys** alongside the `flags` mask that turns them on.
- Only fields the ctor actually DECLARES appear. A flags-conditioned field is present only when its bit IS set in the mask you provide — never ask the decoder to read a field the wire would not have sent.
- **Synthetic values only.** No session strings, no real credentials, nothing read from `.env`, obviously-fake `access_hash` integers.
- Distinct ids per endpoint so nothing collides in the peer-scoped key `(account_id, peer_type, peer_id, id)`.
- For each ctor, read its declared fields out of the `.tl` source (`grep -n "updateD<Name>" schema/sources/TL_telegram_v227.tl` and read the surrounding constructor block) so the payload matches what the decoder will actually demand.

## VERIFY BEFORE YOU REPORT (all four, all mandatory)
1. `timeout -k 5 60 php -l tests/Ingest/Concerns/EndpointFixtures/GroupD.php` → must print `No syntax errors detected`.
2. Every ctor key in your `payloads()` has `D` at index 6, and every derived `D` endpoint is present. Prove it with a small `php -r` check you actually ran.
3. **Prove the loader sees it** — run the fixture gate and confirm your file is discovered and that ONLY the not-yet-written sibling letters remain missing:
   ```bash
   cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Ingest/EveryEndpointHasAFixtureTest.php 2>&1 | tail -30
   ```
   NOTE: this gate is EXPECTED TO STAY RED — sibling lanes for letters A, B, C, E, S are being dispatched at the same time and have not landed. **Do NOT try to make it green, do NOT `markTestSkipped` anything, do NOT weaken an assertion, and do NOT delete a test.** What you must verify is narrower: your `D` endpoints are no longer in the missing list. Report the missing-letter histogram you measured (`grep -oE "\+ +[0-9]+ => '[a-zA-Z0-9_.]+'"` piped through index-6 letter) so the parent can see `D` dropped out and which letters remain.
4. `git status --short tests/Ingest/Concerns/EndpointFixtures/` → confirm your file is present as untracked and that you modified nothing else.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you REPORT, never a silent retry loop.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` is strictly zero-regex. `tests/` MAY use regex.
- **Never `git add -A`, never `git commit`, never `git stash`** — lanes share one worktree; other lanes' in-flight files are in the tree right now.
- **Never read `.env`.** Never print a session string or a real `access_hash` value.
- An external error (429, quota, dropped stream, tool timeout) is **NOT a stop condition** — retry the same call with the same arguments about every 10 seconds. Only a human or your parent may stop you.

## REPORT BACK (this exact shape)
- The measurement command you ran and its verbatim output.
- The ctor names you provided, and the count.
- `php -l` result.
- The fixture-gate missing-letter histogram AFTER your file landed, showing `D` gone.
- Which owned ctors you did NOT provide, if any — name them. That gap is real state and must be named, never hidden.
- Confirmation that `git status --short` shows exactly one new untracked file from you.

I'll start by reading the contract and landed siblings.

## Report

**1. Measurement command + verbatim output**

```bash
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  foreach ($u as $k) { if (strtoupper(substr($k,6,1)) === "D") echo $k, "\n"; }'
```
```
updateDcOptions
updateDeleteChannelMessages
updateDeleteGroupCallMessages
updateDeleteMessages
updateDeleteQuickReply
updateDeleteQuickReplyMessages
updateDeleteScheduledMessages
updateDialogFilter
updateDialogFilterOrder
updateDialogFilters
updateDialogPinned
updateDialogUnreadMark
updateDraftMessage
```
**13 endpoints** — both the command and this output are pasted into the file's docblock.

**2. Ctors provided — 13, all of them (zero missing, zero extra)**

`updateDcOptions`, `updateDeleteChannelMessages`, `updateDeleteGroupCallMessages`, `updateDeleteMessages`, `updateDeleteQuickReply`, `updateDeleteQuickReplyMessages`, `updateDeleteScheduledMessages`, `updateDialogFilter`, `updateDialogFilterOrder`, `updateDialogFilters`, `updateDialogPinned`, `updateDialogUnreadMark`, `updateDraftMessage`

Declared fields read from `grep -n "^updateD" schema/sources/TL_telegram_v227.tl` (lines 316–461) plus nested ctors `dcOption`, `draftMessage`, `dialogPeer`, `dialogFilter`, `inputGroupCall`, `inputPeerUser`, `inputPeerChat`.

**3. `php -l`** → `No syntax errors detected in tests/Ingest/Concerns/EndpointFixtures/GroupD.php`

**4. Loader round-trip proof** (`Loader::collect()`): `D provided: 13`, `wrong-letter keys: 0`, `derived: 13 missing: 0 extra: 0`, `duplicates: 0`, `skipped: 0`. `discoverGroups()` = `["GroupA","GroupB","GroupD","GroupFGHIJL","GroupMN","GroupPRQ","GroupTUW"]`.

**5. Fixture-gate histogram AFTER landing** — gate still red as expected, but `D` has dropped out entirely:
```
C: 21
E: 6
S: 33
TOTAL MISSING: 60
```
(`MEASURED: 115 fixtures present, 175 endpoints required, 60 missing` — only C, E, S remain, owned by sibling lanes.)

**6. Owned ctors NOT provided:** none. All 13 are present.

**7. `git status --short --untracked-files=all`** — exactly one new file from me: `?? tests/Ingest/Concerns/EndpointFixtures/GroupD.php`. The other entries in that directory (`GroupA.php`, `GroupB.php`, `Loader.php`, etc.) are sibling lanes' / pre-existing work; I touched nothing but `GroupD.php`, made no commit, no stash, no `git add`.

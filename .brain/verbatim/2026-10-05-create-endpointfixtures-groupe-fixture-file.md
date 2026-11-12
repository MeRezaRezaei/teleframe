You are lane `FIX-E`, **child level L2** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`.

**L2 contract — what you owe and what you must NOT do.** You owe exactly ONE artifact: `tests/Ingest/Concerns/EndpointFixtures/GroupE.php`. You must NOT re-plan the wave, must NOT widen scope to any other letter, must NOT spawn further subagents, must NOT edit ANY other file in the repo (no `git commit`, no touching shared gates, no editing `Loader.php`). Doing another lane's work is a level-drift failure even if the work looks helpful.

## GOAL
Write the endpoint-fixture group file for the letter **E** — the endpoints whose constructor name has **E** at index 6 (the first character after the literal string `update`), uppercased. Roughly 6 endpoints.

## READ FIRST (mandatory, in this order)
1. `tests/Ingest/Concerns/EndpointFixtures/Loader.php` — THE CONTRACT. Read it in full. It states the exact file-naming, namespace, accepted declaration form (a `trait` or a `final class`), and the 4+ shape rules it enforces. Coding against prose instead of this file produces fixtures that look present and ingest as nothing.
2. `tests/Ingest/Concerns/EndpointFixtures/GroupMN.php` — a landed sibling. Copy its conventions exactly: docblock style, the measurement command in the docblock, the shape convention notes.
3. `tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php` — a second landed sibling, for the `letters()` method shape.

## YOUR SLICE — DERIVE IT, NEVER TRANSCRIBE IT
The owned endpoints are the layer-227 constructors whose `substr($ctor, 6, 1)` uppercases to `E`. **Derive the list yourself from the parsed TL — do NOT copy a count from any plan or table, and do NOT hand-write it.** Use exactly this, run from the repo root:

```bash
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  foreach ($u as $k) { if (strtoupper(substr($k,6,1)) === "E") echo $k, "\n"; }'
```

Paste that command AND its real output into your file's docblock as the measurement that produced the slice. A docblock number you did not measure is a defect.

## YOUR ARTIFACT
Create `tests/Ingest/Concerns/EndpointFixtures/GroupE.php`:

- namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- declare it in the form `Loader.php` accepts (match a landed sibling's form exactly)
- `public static function letters(): array` — returns `['E']`, UPPERCASE, non-empty
- `public static function payloads(): array` — a map `ctorName => decoded payload array`, one entry per endpoint you derived, **no ctor you did not derive**, and **every** ctor you provide must have `E` at index 6 (provided-but-not-owned is a HARD FAILURE the loader raises)

## PAYLOAD SHAPE RULES (from the landed siblings — follow them exactly)
- `_` set on **every** constructor node, value = the BARE constructor name. No `#hex` ids anywhere.
- Vectors are PHP lists. Peers are objects (`peerUser#user_id`, `peerChannel#channel_id`, `peerChat#chat_id`).
- Set-flag booleans appear as **explicit keys** alongside the `flags` mask that turns them on.
- Only fields the ctor actually DECLARES appear. A flags-conditioned field is present only when its bit IS set in the mask you provide — never ask the decoder to read a field the wire would not have sent.
- **Synthetic values only.** No session strings, no real credentials, nothing read from `.env`, obviously-fake `access_hash` integers.
- Distinct ids per endpoint so nothing collides in the peer-scoped key `(account_id, peer_type, peer_id, id)`.
- For each ctor, read its declared fields out of the `.tl` source (`grep -n "updateE<Name>" schema/sources/TL_telegram_v227.tl` and read the surrounding constructor block) so the payload matches what the decoder will actually demand.

## VERIFY BEFORE YOU REPORT (all four, all mandatory)
1. `timeout -k 5 60 php -l tests/Ingest/Concerns/EndpointFixtures/GroupE.php` → must print `No syntax errors detected`.
2. Every ctor key in your `payloads()` has `E` at index 6, and every derived `E` endpoint is present. Prove it with a small `php -r` check you actually ran.
3. **Prove the loader sees it** — run the fixture gate and confirm your file is discovered and that ONLY the not-yet-written sibling letters remain missing:
   ```bash
   cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Ingest/EveryEndpointHasAFixtureTest.php 2>&1 | tail -30
   ```
   NOTE: this gate is EXPECTED TO STAY RED — sibling lanes for letters A, B, C, D, S are being dispatched at the same time and have not landed. **Do NOT try to make it green, do NOT `markTestSkipped` anything, do NOT weaken an assertion, and do NOT delete a test.** What you must verify is narrower: your `E` endpoints are no longer in the missing list. Report the missing-letter histogram you measured (`grep -oE "\+ +[0-9]+ => '[a-zA-Z0-9_.]+'"` piped through index-6 letter) so the parent can see `E` dropped out and which letters remain.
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
- The fixture-gate missing-letter histogram AFTER your file landed, showing `E` gone.
- Which owned ctors you did NOT provide, if any — name them. That gap is real state and must be named, never hidden.
- Confirmation that `git status --short` shows exactly one new untracked file from you.

I'll start by reading the contract and landed siblings.

Now the measurement command:

Now verification1 and 2:

Now the fixture gate (3) and git status (4):

## FIX-E report

**1. Measurement command + verbatim output**

```
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  foreach ($u as $k) { if (strtoupper(substr($k,6,1)) === "E") echo $k, "\n"; }'
```
```
updateEditChannelMessage
updateEditMessage
updateEmojiGameInfo
updateEncryptedChatTyping
updateEncryptedMessagesRead
updateEncryption
```
EXIT=0. Command and output are pasted into the docblock; count 6 is derived, not transcribed.

**2. Ctors provided — 6, `count(self::payloads()) === 6`**
`updateEditChannelMessage`, `updateEditMessage`, `updateEmojiGameInfo`, `updateEncryptedChatTyping`, `updateEncryptedMessagesRead`, `updateEncryption`. `letters()` → `["E"]`. Declared shapes read from `schema/sources/TL_telegram_v227.tl` lines 324/325/326/351/353/464.

**3. `php -l`** → `No syntax errors detected` (exit 0), re-run after the docblock fix.

**4. Key cross-check** (own `php -r`): `no wrong-letter, no missing, no extra, roots self-named` — every key has `E` at index 6, all 6 derived present, root `'_'` self-names on each.

**5. Fixture-gate missing-letter histogram AFTER landing** (`Tests: 5, Assertions: 6, Failures: 1` — still red, as expected):
```
distinct_missing=38
  C         21
  S         17
```
`grep '^updateE'` over the missing list → no hits (exit 1): **E has dropped out completely.** Loader state: `groups=["GroupA","GroupB","GroupD","GroupE","GroupFGHIJL","GroupMN","GroupPRQ","GroupS2","GroupTUW"] skipped=[] dupes=[] provided=137`. Only C and S lanes remain.

**6. Owned ctors NOT provided:** none. The whole E letter is covered.

**7. `git status --short -uall tests/Ingest/Concerns/EndpointFixtures/`** → `?? tests/Ingest/Concerns/EndpointFixtures/GroupE.php`. Exactly one new untracked file from me; the other 9 untracked files in that dir belong to sibling lanes. `git diff --stat` on tracked files shows 14 files / 741+ / 1401- — all pre-existing sibling work (mostly `tests/Schema/Mirror/*`); I touched no tracked file, did not edit `Loader.php`, did not commit, add, or stash.

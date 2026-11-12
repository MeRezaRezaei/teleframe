You are lane `FIX-C2`, **child level L2** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You are REPLACING a previous lane (`FIX-C`) that died before writing any file — its only residue is one appended registry line in `docs/agent-registry.md`, and **no `GroupC.php` exists on disk**. Start from zero; there is no partial work to salvage or distrust.

**L2 contract — what you owe and what you must NOT do.** You owe exactly ONE artifact: `tests/Ingest/Concerns/EndpointFixtures/GroupC.php`. You must NOT re-plan the wave, must NOT widen scope to any other letter, must NOT spawn further subagents, must NOT edit ANY other file (no `git commit`, no touching shared gates, no editing `Loader.php`). Doing another lane's work is a level-drift failure.

**⚠ A TOOLING HAZARD ALREADY BIT THIS SLICE:** the previous lane reported "intermittent null-byte corruption in my tool args". If a write or an inline command fails oddly, **do not fight it inline** — write your derivation to a scratch script file under `/tmp` and run that file, rather than passing a long inline `php -r`. Re-issue the same call on failure; a transport glitch is not a stop condition.

## GOAL
Write the endpoint-fixture group file for the letter **C** — the endpoints whose constructor name has **C** at index 6 (the first character after the literal string `update`), uppercased. Roughly 21 endpoints, the largest remaining slice.

## READ FIRST (mandatory, in this order)
1. `tests/Ingest/Concerns/EndpointFixtures/Loader.php` — THE CONTRACT. Read it in full: file-naming, namespace, accepted declaration form (a `trait` or a `final class`), and the shape rules it enforces.
2. `tests/Ingest/Concerns/EndpointFixtures/GroupMN.php` and `GroupB.php` — landed siblings. Copy their conventions exactly: docblock style, the measurement command pasted in, the shape-convention notes. `GroupB.php` is the closest model for a large slice.

## YOUR SLICE — DERIVE IT, NEVER TRANSCRIBE IT
Derive the list yourself from the parsed TL — do NOT copy a count from any plan or table, and do NOT hand-write it. Run from the repo root:

```bash
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  foreach ($u as $k) { if (strtoupper(substr($k,6,1)) === "C") echo $k, "\n"; }'
```

Paste that command AND its real verbatim output into your file's docblock. A docblock number you did not measure is a defect.

## YOUR ARTIFACT
Create `tests/Ingest/Concerns/EndpointFixtures/GroupC.php`:
- namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- declare it in the form `Loader.php` accepts (match `GroupB.php` exactly — it uses the loader-proxy trait form)
- `public static function letters(): array` → `['C']`, UPPERCASE, non-empty
- `public static function payloads(): array` → map `ctorName => decoded payload array`, one entry per derived endpoint; **no ctor you did not derive**, and **every** ctor you provide must have `C` at index 6 (provided-but-not-owned is a HARD FAILURE)

## PAYLOAD SHAPE RULES (from the landed siblings — follow exactly)
- `_` on **every** constructor node, value = the BARE constructor name. No `#hex` ids anywhere.
- Vectors are PHP lists. Peers are objects (`peerUser#user_id`, `peerChannel#channel_id`, `peerChat#chat_id`).
- Set-flag booleans appear as **explicit keys** alongside the `flags` mask that turns them on.
- Only fields the ctor actually DECLARES appear. A flags-conditioned field is present **only when its bit IS set** in the mask you provide — never ask the decoder to read a field the wire would not have sent.
- **Synthetic values only.** No session strings, no real credentials, nothing read from `.env`, obviously-fake `access_hash` integers.
- Distinct ids per endpoint so nothing collides in the peer-scoped key `(account_id, peer_type, peer_id, id)`.
- Read each ctor's declared fields from the `.tl` source in **batches** (`grep -n "^updateC" schema/sources/TL_telegram_v227.tl`, then read the surrounding blocks) — one grep per endpoint is wasteful at this size.

## VERIFY BEFORE YOU REPORT (all four, mandatory)
1. `timeout -k 5 60 php -l tests/Ingest/Concerns/EndpointFixtures/GroupC.php` → `No syntax errors detected`.
2. Every ctor key has `C` at index 6, and every derived `C` endpoint is present. Prove it with a check you actually ran (a `/tmp` scratch script is fine and preferred here).
3. **Prove the loader sees it:**
   ```bash
   cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Ingest/EveryEndpointHasAFixtureTest.php 2>&1 | tail -30
   ```
   The gate is EXPECTED TO STAY RED — the `S` lane is still in flight. **Do NOT try to make it green, do NOT `markTestSkipped`, do NOT weaken an assertion, do NOT delete a test.** Verify only that your `C` endpoints left the missing list, and report the missing-letter histogram you measured so the parent can see `C` gone.
4. `git status --short -uall tests/Ingest/Concerns/EndpointFixtures/` → your file present as untracked, nothing else touched by you.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED failure you REPORT, never a silent retry loop.
- **Never `git add -A`, `git commit`, `git stash`.** Lanes share one worktree; sibling files are in the tree right now.
- **Never read `.env`.** Never print a session string or a real `access_hash` value.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` MAY use regex.
- An external error (429, quota, dropped stream, tool timeout, arg corruption) is **NOT a stop condition** — retry the same call about every 10 seconds, or route through a `/tmp` script file. Only a human or your parent may stop you.

## REPORT BACK
- The measurement command + verbatim output.
- The ctor names provided and the count.
- `php -l` result.
- The fixture-gate missing-letter histogram after your file landed, showing `C` gone.
- Which owned ctors you did NOT provide, if any — name them.
- `git status` confirmation: exactly one new untracked file from you.

I'll start by reading the contract files.

21 endpoints derived. Now reading the ctor declarations from the TL source.

Now verifying — syntax, ownership/completeness, then the fixture gate.

Now the fixture gate, to prove the loader sees it.

Gate is GREEN (siblings landed meanwhile). Measuring the histogram the report requires.

FIX-C2 complete.

## 1. Measurement command + verbatim output

```
timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  foreach ($u as $k) { if (strtoupper(substr($k,6,1)) === "C") echo $k, "\n"; }'
```

```
updateChannel
updateChannelAvailableMessages
updateChannelMessageForwards
updateChannelMessageViews
updateChannelParticipant
updateChannelReadMessagesContents
updateChannelTooLong
updateChannelUserTyping
updateChannelViewForumAsMessages
updateChannelWebPage
updateChat
updateChatDefaultBannedRights
updateChatParticipant
updateChatParticipantAdd
updateChatParticipantAdmin
updateChatParticipantDelete
updateChatParticipantRank
updateChatParticipants
updateChatUserTyping
updateConfig
updateContactsReset
```

**21 lines** — matching the ~21 rough estimate, derived not transcribed.

## 2. Ctors provided — 21/21

`updateChannel`, `updateChannelAvailableMessages`, `updateChannelMessageForwards`, `updateChannelMessageViews`, `updateChannelParticipant`, `updateChannelReadMessagesContents`, `updateChannelTooLong`, `updateChannelUserTyping`, `updateChannelViewForumAsMessages`, `updateChannelWebPage`, `updateChat`, `updateChatDefaultBannedRights`, `updateChatParticipant`, `updateChatParticipantAdd`, `updateChatParticipantAdmin`, `updateChatParticipantDelete`, `updateChatParticipantRank`, `updateChatParticipants`, `updateChatUserTyping`, `updateConfig`, `updateContactsReset`.

Declared `trait GroupC` with `letters() === ['C']` and `payloads()`, matching `GroupB.php`'s loader-proxy-trait form exactly.

## 3. `php -l`

```
No syntax errors detected in tests/Ingest/Concerns/EndpointFixtures/GroupC.php
```

## 4. Ownership self-check (`/tmp/c2_check.php`)

```
letters(): ["C"] (count 1, all upper: YES)
derived C count: 21
payloads() count: 21
provided-but-not-C (MUST be empty): NONE
owned-but-missing (MUST be empty): NONE
provided-but-not-in-derived (MUST be empty): NONE
#hex ids anywhere (MUST be NONE): NONE
32+ hex-char runs in payloads (session-string shape): NONE
VERDICT: PASS
```

## 5. Fixture gate — the loader sees it

```
vendor/bin/phpunit --no-coverage tests/Ingest/EveryEndpointHasAFixtureTest.php
..... 5 / 5 (100%)
OK (5 tests, 6 assertions)
```

**Correction to the brief's expectation:** the gate was expected red pending the `S` lane, but it is **GREEN** — the `S` lane landed while I worked (all 11 groups are on disk now). I did not touch the test, skip anything, or weaken an assertion; I only ran it.

Measured missing-letter histogram after my file landed (`/tmp/c2_hist.php`):

```
groups on disk (11): GroupA, GroupB, GroupC, GroupD, GroupE, GroupFGHIJL, GroupMN, GroupPRQ, GroupS1, GroupS2, GroupTUW
skipped groups: NONE
duplicates: NONE
payloads collected: 175 / 175 universe
MISSING total: 0
MISSING-letter histogram: EMPTY (letter C among them: NO)
C missing? NO
```

`C` is gone from the missing set — indeed the whole missing set is now empty (175/175 collected, no duplicates, no skipped groups). The previous pre-my-file state had `C` as the largest remaining slice; it is now fully owned by `GroupC`.

## 6. Owned ctors NOT provided

**None.** All 21 derived `C` endpoints are present; nothing outside `C` is provided.

## 7. `git status --short -uall`

```
?? tests/Ingest/Concerns/EndpointFixtures/GroupA.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupB.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupC.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupD.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupE.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupFGHIJL.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupMN.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupS1.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupS2.php
?? tests/Ingest/Concerns/EndpointFixtures/GroupTUW.php
?? tests/Ingest/Concerns/EndpointFixtures/Loader.php
```

Exactly one file from me: `GroupC.php` (untracked, uncommitted — no `git add`, no `commit`, no `stash`). The other 11 were already in the tree from sibling lanes. Scratch verification scripts live in `/tmp`, outside the repo.

**Tooling note:** the previous lane's reported null-byte hazard did not reproduce — both writes and inline commands succeeded on first attempt. I still routed the two verification scripts through `/tmp` files rather than long inline `php -r` args, per the brief.

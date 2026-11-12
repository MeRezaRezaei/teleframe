You are lane `FIX-S1`, **child level L2** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`.

**L2 contract — what you owe and what you must NOT do.** You owe exactly ONE artifact: `tests/Ingest/Concerns/EndpointFixtures/GroupS1.php`. You must NOT re-plan the wave, must NOT widen scope, must NOT spawn further subagents, must NOT edit ANY other file in the repo (no `git commit`, no touching shared gates, no editing `Loader.php`). Doing another lane's work is a level-drift failure even if the work looks helpful.

## GOAL
Write the endpoint-fixture group file for **half** the letter-**S** endpoints — the constructors whose `substr($ctor, 6, 1)` uppercases to `S`.

**The split, and why it exists:** `S` is the single largest letter (33 endpoints) and is being handled by TWO sibling lanes in parallel — you are `S1`, the other is `S2`. **The division is by INDEX PARITY of the sorted S list, not by any semantic grouping**, and that is deliberate: it guarantees the two sets are disjoint without either lane having to know what the other is doing. You take the entries at **even** indices (0th, 2nd, 4th, …) of the sorted list; `S2` takes the odd ones. **Both lanes declare `letters()` = `['S']`.** That is expected and correct — the loader treats a DUPLICATE CTOR KEY from two groups as a hard failure, but two groups both claiming the letter `S` is fine. **Your payload set must therefore be strictly disjoint from `S2`'s**, which parity guarantees.

## READ FIRST (mandatory, in this order)
1. `tests/Ingest/Concerns/EndpointFixtures/Loader.php` — THE CONTRACT. Read it in full. It states the exact file-naming, namespace, accepted declaration form (a `trait` or a `final class`), and the 4+ shape rules it enforces. Coding against prose instead of this file produces fixtures that look present and ingest as nothing.
2. `tests/Ingest/Concerns/EndpointFixtures/GroupMN.php` — a landed sibling. Copy its conventions exactly: docblock style, the measurement command in the docblock, the shape convention notes.
3. `tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php` — a second landed sibling, for the `letters()` method shape.

## YOUR SLICE — DERIVE IT, NEVER TRANSCRIBE IT
**Derive the sorted S list yourself from the parsed TL — do NOT copy a count from any plan or table (a previous dispatch produced counts that did not reconcile), and do NOT hand-write it.** Run exactly this from the repo root:

```bash
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  $s = array_values(array_filter($u, fn($k) => strtoupper(substr($k,6,1)) === "S"));
  echo "TOTAL=", count($s), "\n";
  foreach ($s as $i => $k) { if ($i % 2 === 0) echo $i, " ", $k, "\n"; }'
```

Paste that command AND its real output into your file's docblock as the measurement that produced the slice — INCLUDING the `TOTAL=` line and the even-index rule you applied. A docblock number you did not measure is a defect.

## YOUR ARTIFACT
Create `tests/Ingest/Concerns/EndpointFixtures/GroupS1.php`:

- namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- declare it in the form `Loader.php` accepts (match a landed sibling's form exactly)
- `public static function letters(): array` — returns `['S']`, UPPERCASE, non-empty
- `public static function payloads(): array` — a map `ctorName => decoded payload array`, one entry per EVEN-index endpoint you derived, **no ctor you did not derive**, and **every** ctor you provide must have `S` at index 6 (provided-but-not-owned is a HARD FAILURE the loader raises)

**HARD DISJOINTNESS RULE:** if any ctor key you provide also appears in a sibling `GroupS*.php` file present in that directory, you have a collision and the whole fixture gate will fatal. Check for a sibling `GroupS2.php` / `GroupS*.php` before you finish, and if one exists, diff its ctor keys against yours and confirm zero overlap.

## PAYLOAD SHAPE RULES (from the landed siblings — follow them exactly)
- `_` set on **every** constructor node, value = the BARE constructor name. No `#hex` ids anywhere.
- Vectors are PHP lists. Peers are objects (`peerUser#user_id`, `peerChannel#channel_id`, `peerChat#chat_id`).
- Set-flag booleans appear as **explicit keys** alongside the `flags` mask that turns them on.
- Only fields the ctor actually DECLARES appear. A flags-conditioned field is present only when its bit IS set in the mask you provide — never ask the decoder to read a field the wire would not have sent.
- **Synthetic values only.** No session strings, no real credentials, nothing read from `.env`, obviously-fake `access_hash` integers.
- Distinct ids per endpoint so nothing collides in the peer-scoped key `(account_id, peer_type, peer_id, id)`.
- For each ctor, read its declared fields out of the `.tl` source (`grep -n "updateS<Name>" schema/sources/TL_telegram_v227.tl` and read the surrounding constructor block) so the payload matches what the decoder will actually demand. Read the constructor blocks in batches — one grep per endpoint is wasteful at this size.

## VERIFY BEFORE YOU REPORT (all four, all mandatory)
1. `timeout -k 5 60 php -l tests/Ingest/Concerns/EndpointFixtures/GroupS1.php` → must print `No syntax errors detected`.
2. Every ctor key in your `payloads()` has `S` at index 6, and every EVEN-index derived S endpoint is present. Prove both with a small `php -r` check you actually ran.
3. **Prove the loader sees it** and that there is NO duplicate-ctor fatal:
   ```bash
   cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Ingest/EveryEndpointHasAFixtureTest.php 2>&1 | tail -30
   ```
   NOTE: this gate is EXPECTED TO STAY RED — sibling lanes for letters A, B, C, D, E and for the other half of S are being dispatched at the same time and have not landed. **Do NOT try to make it green, do NOT `markTestSkipped` anything, do NOT weaken an assertion, and do NOT delete a test.** What you must verify is narrower: (a) your S endpoints are no longer in the missing list, (b) the run did NOT fatal with a duplicate-ctor error. Report the missing-letter histogram you measured (`grep -oE "\+ +[0-9]+ => '[a-zA-Z0-9_.]+'"` piped through index-6 letter) so the parent can see `S` drop and which letters remain.
4. `git status --short tests/Ingest/Concerns/EndpointFixtures/` → confirm your file is present as untracked and that you modified nothing else.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you REPORT, never a silent retry loop.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` is strictly zero-regex. `tests/` MAY use regex.
- **Never `git add -A`, never `git commit`, never `git stash`** — lanes share one worktree; other lanes' in-flight files are in the tree right now.
- **Never read `.env`.** Never print a session string or a real `access_hash` value.
- An external error (429, quota, dropped stream, tool timeout) is **NOT a stop condition** — retry the same call with the same arguments about every 10 seconds. Only a human or your parent may stop you.

## REPORT BACK (this exact shape)
- The measurement command you ran and its verbatim output, including `TOTAL=` and the even-index rule.
- The ctor names you provided, and the count.
- `php -l` result.
- The fixture-gate missing-letter histogram AFTER your file landed, showing `S` reduced.
- Explicit confirmation that no duplicate-ctor fatal occurred, and that your ctor key set is disjoint from any sibling `GroupS*.php`.
- Which owned ctors you did NOT provide, if any — name them. That gap is real state and must be named, never hidden.
- Confirmation that `git status --short` shows exactly one new untracked file from you.

I'll start by reading the contract and landed siblings.

Now I have all 17 constructor declarations. Writing the artifact.

Zero duplicates, zero overlap with S2, union = 33 (the full S set). Now the gate.

Done. Report:

## 1. Measurement (command + verbatim output)

```
timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  $s = array_values(array_filter($u, fn($k) => strtoupper(substr($k,6,1)) === "S"));
  echo "TOTAL=", count($s), "\n";
  foreach ($s as $i => $k) { if ($i % 2 === 0) echo $i, " ", $k, "\n"; }'
```
```
TOTAL=33
0 updateSavedDialogPinned
2 updateSavedReactionTags
4 updateSentPhoneCode
6 updateServiceNotification
8 updateShortChatMessage
10 updateShortSentMessage
12 updateStarGiftAuctionState
14 updateStarGiftCraftFail
16 updateStarsRevenueStatus
18 updateStickerSetsOrder
20 updateStory
22 updates
24 updates.channelDifferenceEmpty
26 updates.difference
28 updates.differenceSlice
30 updates.state
32 updatesTooLong
```
Even-index rule `$i % 2 === 0`; 33 = 17 (S1) + 16 (S2). Both `TOTAL=33` and the count 17 are pasted into the file's docblock as the measurement that produced the slice.

## 2. Ctors provided — 17

`updateSavedDialogPinned`, `updateSavedReactionTags`, `updateSentPhoneCode`, `updateServiceNotification`, `updateShortChatMessage`, `updateShortSentMessage`, `updateStarGiftAuctionState`, `updateStarGiftCraftFail`, `updateStarsRevenueStatus`, `updateStickerSetsOrder`, `updateStory`, `updates`, `updates.channelDifferenceEmpty`, `updates.difference`, `updates.differenceSlice`, `updates.state`, `updatesTooLong`

Proved with a `php -r` that re-derived the parity set and diffed: `count=17 letters=["S"] NON_S_KEYS=0 ODD_INDEX_LEAK=0 MISSING_EVEN=0 EXTRA_NOT_EVEN=0`.

## 3. `php -l`
`No syntax errors detected in tests/Ingest/Concerns/EndpointFixtures/GroupS1.php`

## 4. Missing-letter histogram AFTER landing

```
C=21
TOTAL_MISSING=21
```
`S` is **0** — gone from the missing list (it was the whole 33-endpoint letter; the gate now names only `C`, owned by a not-yet-landed lane). Gate is red as expected: `Tests: 5, Assertions: 6, Failures: 1`.

## 5. No duplicate-ctor fatal; disjoint from S2

Ran the real `Loader::collect()`:
```
GROUPS=["GroupA","GroupB","GroupD","GroupE","GroupFGHIJL","GroupMN","GroupPRQ","GroupS1","GroupS2","GroupTUW"]
DUPLICATES=[]   SKIPPED=[]
S1=17 S2=16 OVERLAP=0 []
UNION=33
```
`sibling GroupS2.php` **exists** on disk and I diffed against it: **zero** ctor overlap, and `S1 ∪ S2 = 33` = the complete derived S set, so the parity split is exact and lossless. `grep` for duplicate/fatal wording in the gate output: 0 hits.

## 6. Owned-but-not-provided
**None.** All 17 even-index endpoints are present.

## 7. Worktree
`git status --short tests/Ingest/Concerns/EndpointFixtures/` → `?? tests/Ingest/Concerns/EndpointFixtures/` (the whole group dir is untracked; `GroupS1.php` is present, 18301 bytes). The only modified **tracked** files in the repo are 14 pre-existing ones owned by other lanes/earlier work (`docs/agent-registry.md`, `src/Teleframe/Ingest/UpdateIngestor.php`, `tests/Ingest/Concerns/HasEndpointFixtures.php`, etc.) — **I touched none of them**; my sole artifact is the one new file. No `git add`, `commit`, or `stash` was run.

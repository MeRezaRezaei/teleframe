You are lane `FIX-S2`, **child level L2** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`.

**L2 contract — what you owe and what you must NOT do.** You owe exactly ONE artifact: `tests/Ingest/Concerns/EndpointFixtures/GroupS2.php`. You must NOT re-plan the wave, must NOT widen scope, must NOT spawn further subagents, must NOT edit ANY other file in the repo (no `git commit`, no touching shared gates, no editing `Loader.php`). Doing another lane's work is a level-drift failure even if the work looks helpful.

## GOAL
Write the endpoint-fixture group file for **half** the letter-**S** endpoints — the constructors whose `substr($ctor, 6, 1)` uppercases to `S`.

**The split, and why it exists:** `S` is the single largest letter (33 endpoints) and is being handled by TWO sibling lanes in parallel — you are `S2`, the other is `S1`. **The division is by INDEX PARITY of the sorted S list, not by any semantic grouping**, and that is deliberate: it guarantees the two sets are disjoint without either lane having to know what the other is doing. You take the entries at **odd** indices (1st, 3rd, 5th, …) of the sorted list; `S1` takes the even ones. **Both lanes declare `letters()` = `['S']`.** That is expected and correct — the loader treats a DUPLICATE CTOR KEY from two groups as a hard failure, but two groups both claiming the letter `S` is fine. **Your payload set must therefore be strictly disjoint from `S1`'s**, which parity guarantees.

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
  foreach ($s as $i => $k) { if ($i % 2 === 1) echo $i, " ", $k, "\n"; }'
```

Paste that command AND its real output into your file's docblock as the measurement that produced the slice — INCLUDING the `TOTAL=` line and the odd-index rule you applied. A docblock number you did not measure is a defect.

## YOUR ARTIFACT
Create `tests/Ingest/Concerns/EndpointFixtures/GroupS2.php`:

- namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- declare it in the form `Loader.php` accepts (match a landed sibling's form exactly)
- `public static function letters(): array` — returns `['S']`, UPPERCASE, non-empty
- `public static function payloads(): array` — a map `ctorName => decoded payload array`, one entry per ODD-index endpoint you derived, **no ctor you did not derive**, and **every** ctor you provide must have `S` at index 6 (provided-but-not-owned is a HARD FAILURE the loader raises)

**HARD DISJOINTNESS RULE:** if any ctor key you provide also appears in a sibling `GroupS*.php` file present in that directory, you have a collision and the whole fixture gate will fatal. Check for a sibling `GroupS1.php` / `GroupS*.php` before you finish, and if one exists, diff its ctor keys against yours and confirm zero overlap.

## PAYLOAD SHAPE RULES (from the landed siblings — follow them exactly)
- `_` set on **every** constructor node, value = the BARE constructor name. No `#hex` ids anywhere.
- Vectors are PHP lists. Peers are objects (`peerUser#user_id`, `peerChannel#channel_id`, `peerChat#chat_id`).
- Set-flag booleans appear as **explicit keys** alongside the `flags` mask that turns them on.
- Only fields the ctor actually DECLARES appear. A flags-conditioned field is present only when its bit IS set in the mask you provide — never ask the decoder to read a field the wire would not have sent.
- **Synthetic values only.** No session strings, no real credentials, nothing read from `.env`, obviously-fake `access_hash` integers.
- Distinct ids per endpoint so nothing collides in the peer-scoped key `(account_id, peer_type, peer_id, id)`.
- For each ctor, read its declared fields out of the `.tl` source (`grep -n "updateS<Name>" schema/sources/TL_telegram_v227.tl` and read the surrounding constructor block) so the payload matches what the decoder will actually demand. Read the constructor blocks in batches — one grep per endpoint is wasteful at this size.

## VERIFY BEFORE YOU REPORT (all four, all mandatory)
1. `timeout -k 5 60 php -l tests/Ingest/Concerns/EndpointFixtures/GroupS2.php` → must print `No syntax errors detected`.
2. Every ctor key in your `payloads()` has `S` at index 6, and every ODD-index derived S endpoint is present. Prove both with a small `php -r` check you actually ran.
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
- The measurement command you ran and its verbatim output, including `TOTAL=` and the odd-index rule.
- The ctor names you provided, and the count.
- `php -l` result.
- The fixture-gate missing-letter histogram AFTER your file landed, showing `S` reduced.
- Explicit confirmation that no duplicate-ctor fatal occurred, and that your ctor key set is disjoint from any sibling `GroupS*.php`.
- Which owned ctors you did NOT provide, if any — name them. That gap is real state and must be named, never hidden.
- Confirmation that `git status --short` shows exactly one new untracked file from you.

I'll start by reading the contract and landed siblings.

Now verify: lint, parity/completeness check, and the gate.

## FIX-S2 report

### 1. Measurement command + verbatim output```
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = ...TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  $s = array_values(array_filter($u, fn($k) => strtoupper(substr($k,6,1)) === "S"));
  echo "TOTAL=", count($s), "\n";
  foreach ($s as $i => $k) { if ($i % 2 === 1) echo $i, " ", $k, "\n"; }'
```
```
TOTAL=33
1 updateSavedGifs
3 updateSavedRingtones
5 updateSentStoryReaction
7 updateShort
9 updateShortMessage
11 updateSmsJob
13 updateStarGiftAuctionUserState
15 updateStarsBalance
17 updateStickerSets
19 updateStoriesStealthMode
21 updateStoryID
23 updates.channelDifference
25 updates.channelDifferenceTooLong
27 updates.differenceEmpty
29 updates.differenceTooLong
31 updatesCombined
```
Odd-index rule `$i % 2 === 1` on the 0-based sorted S list. Both pasted into the docblock verbatim.

### 2. Ctors provided — 16
`updateSavedGifs`, `updateSavedRingtones`, `updateSentStoryReaction`, `updateShort`, `updateShortMessage`, `updateSmsJob`, `updateStarGiftAuctionUserState`, `updateStarsBalance`, `updateStickerSets`, `updateStoriesStealthMode`, `updateStoryID`, `updates.channelDifference`, `updates.channelDifferenceTooLong`, `updates.differenceEmpty`, `updates.differenceTooLong`, `updatesCombined`. `letters()` = `['S']`.

### 3. `php -l` → `No syntax errors detected in tests/Ingest/Concerns/EndpointFixtures/GroupS2.php`

### 4. Parity/completeness proof (actually run)
`BAD_INDEX6_OR_ROOT=[]` (every key has `S` at index 6 and root `_` === its own key) · `TOTAL=33 ODD=16` · `MISSING_OWNED=[]` · `EXTRA_NOT_OWNED=[]` · `count=16`.

### 5. Fixture-gate histogram AFTER my file landed
```
MEASURED: 137 fixtures present, 175 endpoints required, 38 missing
 21 C
     17 S
```
Only ONE failing test: `test_every_classified_endpoint_has_a_fixture` (the honest backlog). `S` dropped **33 → 17**; the remaining 17 are exactly the even-index half `S1` owns. `C` (21) is the C lane, not yet landed. Reconciles: 175 required, 137 present.

### 6. No duplicate-ctor fatal — CONFIRMED
No `GroupS1.php` / other `GroupS*.php` exists on disk yet; a scripted set-diff against any present sibling returned `OVERLAP=[]`. In the gate run the duplicate-ownership test, the extra-fixture test and the unusable-group test all passed (zero matching failure output), and `test_no_group_file_is_present_but_unusable` did not report `GroupS2`.

### 7. Owned ctors NOT provided — NONE
All 16 odd-index endpoints are provided; the gap is zero.

### 8. `git status --short -uall tests/Ingest/Concerns/EndpointFixtures/` — exactly one new file from me
```
?? tests/Ingest/Concerns/EndpointFixtures/GroupS2.php
```
(plus the other lanes' already-untracked `GroupA/B/D/E/FGHIJL/MN/PRQ/TUW` and `Loader.php`, untouched by me). Repo-wide dirty files (`src/**`, `docs/**`, other `tests/**`) are other lanes'/parent's work — I edited nothing outside my one artifact, and ran no `git add`/`commit`/`stash`.

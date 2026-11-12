You are lane `FIX-A`, **child level L2** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`.

**L2 contract — what you owe and what you must NOT do.** You owe exactly ONE artifact: `tests/Ingest/Concerns/EndpointFixtures/GroupA.php`. You must NOT re-plan the wave, must NOT widen scope to any other letter, must NOT spawn further subagents, must NOT edit ANY other file in the repo (no `git commit`, no touching shared gates, no editing `Loader.php`). Doing another lane's work is a level-drift failure even if the work looks helpful.

## GOAL
Write the endpoint-fixture group file for the letter **A** — the endpoints whose constructor name has **A** at index 6 (the first character after the literal string `update`), uppercased.

## READ FIRST (mandatory, in this order)
1. `tests/Ingest/Concerns/EndpointFixtures/Loader.php` — THE CONTRACT. Read it in full. It states the exact file-naming, namespace, accepted declaration form (a `trait` or a `final class`), and the 4+ shape rules it enforces. Coding against prose instead of this file produces fixtures that look present and ingest as nothing.
2. `tests/Ingest/Concerns/EndpointFixtures/GroupMN.php` — a landed sibling. Copy its conventions exactly: docblock style, the measurement command in the docblock, the shape convention notes.
3. `tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php` — a second landed sibling, for the `letters()` method shape.

## YOUR SLICE — DERIVE IT, NEVER TRANSCRIBE IT
The owned endpoints are the layer-227 constructors whose `substr($ctor, 6, 1)` uppercases to `A`. **Derive the list yourself from the parsed TL — do NOT copy a count from any plan or table, and do NOT hand-write it.** Use exactly this, run from the repo root:

```bash
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  foreach ($u as $k) { if (strtoupper(substr($k,6,1)) === "A") echo $k, "\n"; }'
```

Paste that command AND its real output into your file's docblock as the measurement that produced the slice. A docblock number you did not measure is a defect.

## YOUR ARTIFACT
Create `tests/Ingest/Concerns/EndpointFixtures/GroupA.php`:

- namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- declare it in the form `Loader.php` accepts (match a landed sibling's form exactly)
- `public static function letters(): array` — returns `['A']`, UPPERCASE, non-empty
- `public static function payloads(): array` — a map `ctorName => decoded payload array`, one entry per endpoint you derived, **no ctor you did not derive**, and **every** ctor you provide must have `A` at index 6 (provided-but-not-owned is a HARD FAILURE the loader raises)

## PAYLOAD SHAPE RULES (from the landed siblings — follow them exactly)
- `_` set on **every** constructor node, value = the BARE constructor name. No `#hex` ids anywhere.
- Vectors are PHP lists. Peers are objects (`peerUser#user_id`, `peerChannel#channel_id`, `peerChat#chat_id`).
- Set-flag booleans appear as **explicit keys** alongside the `flags` mask that turns them on.
- Only fields the ctor actually DECLARES appear. A flags-conditioned field is present only when its bit IS set in the mask you provide — never ask the decoder to read a field the wire would not have sent.
- **Synthetic values only.** No session strings, no real credentials, nothing read from `.env`, obviously-fake `access_hash` integers.
- Distinct ids per endpoint so nothing collides in the peer-scoped key `(account_id, peer_type, peer_id, id)`.
- For each ctor, read its declared fields out of the `.tl` source (`grep -n "updateA<Name>" schema/sources/TL_telegram_v227.tl` and read the surrounding constructor block) so the payload matches what the decoder will actually demand.

## VERIFY BEFORE YOU REPORT (all four, all mandatory)
1. `timeout -k 5 60 php -l tests/Ingest/Concerns/EndpointFixtures/GroupA.php` → must print `No syntax errors detected`.
2. Every ctor key in your `payloads()` has `A` at index 6, and every derived `A` endpoint is present. Prove it with a small `php -r` check you actually ran.
3. **Prove it bites / prove the loader sees it** — run the fixture gate and confirm your file is discovered and that ONLY the not-yet-written sibling letters remain missing:
   ```bash
   cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Ingest/EveryEndpointHasAFixtureTest.php 2>&1 | tail -30
   ```
   NOTE: this gate is EXPECTED TO STAY RED — sibling lanes for letters B, C, D, E, S are being dispatched at the same time and have not landed. **Do NOT try to make it green, do NOT `markTestSkipped` anything, do NOT weaken an assertion, and do NOT delete a test.** What you must verify is narrower: your `A` endpoints are no longer in the missing list. Report the missing-letter histogram you measured (`grep -oE "\+ +[0-9]+ => '[a-zA-Z0-9_.]+'"` piped through index-6 letter) so the parent can see `A` dropped out and which letters remain.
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
- The fixture-gate missing-letter histogram AFTER your file landed, showing `A` gone.
- Which owned ctors you did NOT provide, if any — name them. That gap is real state and must be named, never hidden.
- Confirmation that `git status --short` shows exactly one new untracked file from you.

I'll start by registering myself per the registration gate, then read the contract.

Registered. Now the landed siblings:

Note `GroupPRQ` has no `letters()`. Let me check the others and the test's contract for `letters()`:

The siblings have no `letters()` method, yet my brief requires one. Let me read the gate test to see what's actually consumed:

No `letters()` is consumed by the loader or gate — I'll include it (my contract requires it, it's inert) and note that in the report. Now derive the slice:

All three `A` constructors are **flagless and fieldless** — bare `= Update;` bodies, so each honest payload is just its `_`. Confirming:

Confirmed twice: 3 `A` endpoints, zero declared params each. Writing the artifact:

Now the four mandatory verifications:

The fatal was my check script double-requiring the file — the measurements before it landed. Clean ownership proof:

My namespace typo — the proxy lives in the `Proxy` sub-namespace:

All ownership checks clean. Now the fixture gate + histogram:

Only the coverage gate fails (1 of 5) — duplicates/skipped/extra/discovery all green. Now the missing-letter histogram:

## FIX-A report

### Measurement command + verbatim output

```
cd /home/me/Documents/projects/teleframe && timeout -k 5 180 php -r 'require "vendor/autoload.php";
  $s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(__DIR__."/schema/sources/TL_telegram_v227.tl");
  $n = []; foreach ($s->types() as $t) { foreach (array_keys((array) $t->constructors()) as $k) { $n[(string)$k] = true; } }
  $u = array_values(array_filter(array_keys($n), fn($k) => str_starts_with($k, "update")));
  sort($u);
  foreach ($u as $k) { if (strtoupper(substr($k,6,1)) === "A") echo $k, "\n"; }'
```

```
updateAiComposeTones
updateAttachMenuBots
updateAutoSaveSettings
EXIT=0
```

Cross-measured param counts from the same parsed scheme (`TlConstructor::allParams()`): `total update ctors: 175`, `A slice: 3`, and **all three have `params=0`**. Confirmed in the `.tl` source — each is a bare `= Update;` with no fields and no flags mask (`TL_telegram_v227.tl:410`, `:422`, `:469`). They are pure invalidation signals, so each honest payload is the bare root node and nothing more; inventing a `bots`/`autoSaveSettings`/`tones` field would put keys on the wire this ctor never declares. Same shape as the sibling's `updatePtsChanged`.

### Ctors provided — 3

`updateAiComposeTones`, `updateAttachMenuBots`, `updateAutoSaveSettings`

### `php -l`

`No syntax errors detected in tests/Ingest/Concerns/EndpointFixtures/GroupA.php` — exit 0.

### Ownership proof (ran it, not asserted)

```
letters() = ["A"]
payloads() count = 3
derived A set (3): updateAiComposeTones, updateAttachMenuBots, updateAutoSaveSettings
provided A    (3): updateAiComposeTones, updateAttachMenuBots, updateAutoSaveSettings
MISSING (owned but not provided): none
EXTRA   (provided but not owned): none
index-6 violations among A: none
duplicates: none      skipped groups: none
groups: GroupA,GroupB,GroupD,GroupFGHIJL,GroupMN,GroupPRQ,GroupTUW
root-node self-naming: OK (all roots name themselves)
hex-id constructor nodes across all groups: none
```

### Fixture gate — `A` gone from missing

`MEASURED: 115 fixtures present, 175 endpoints required, 60 missing` · `Tests: 5, Assertions: 6, Failures: 1` (only the coverage gate; duplicate/skipped/extra/discovery all green — nothing skipped, no assertion weakened).

Missing-letter histogram after my file landed:

| letter | missing |
|---|---|
| C | 21 |
| E | 6 |
| S | 33 |

(`S` = 33 includes `updates`, `updates.state`, `updates.difference*`, `updatesCombined`, `updatesTooLong` — the `updates*` family buckets into `S` by the index-6 rule. Note `updates.difference` etc. are RPC results, not update ctors, so the `S` lane may legitimately find fewer constructors than 33.)

**No missing entry has `A` at index 6.** Remaining: B, C, D, E, S lanes — B and D landed during my run; **C, E, S still outstanding**.

### Owned ctors I did NOT provide

**None.** All 3 derived `A` endpoints are provided.

### git status

`git status --short --untracked-files=all tests/Ingest/Concerns/EndpointFixtures/` shows `?? .../GroupA.php` as one new untracked file (the other entries are sibling lanes' concurrent files). Repo-wide, the only file I touched is that one **plus one appended registry line** in `docs/agent-registry.md` — the registration gate's mandated first action, not part of my artifact. Every other dirty path in the tree was already there from other lanes; I edited none of them, and I ran no `git add`/`commit`/`stash`.

One note for the parent: `letters()` is required by my brief but is **not consumed** by `Loader` or by the gate — no landed sibling (`GroupMN`, `GroupPRQ`, `GroupTUW`, `GroupFGHIJL`) declares one. I included it (inert, `['A']`) to honor the contract; if the parent's intent is that groups declare letters for machine-checkable ownership, `Loader::providerFor()` currently does not read it, so it guards nothing yet.

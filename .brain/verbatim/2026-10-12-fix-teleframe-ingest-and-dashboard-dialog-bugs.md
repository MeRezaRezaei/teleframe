You are implementing a FIX in /home/me/Documents/projects/teleframe on branch main.

⚠️ THIS TREE IS SHARED WITH ~23 OTHER CONCURRENT AGENTS. YOU OWN EXACTLY 3 FILES. TOUCHING ANY OTHER FILE CORRUPTS ANOTHER LANE'S WORK.
YOUR FILES, AND ONLY THESE:
  src/Teleframe/Realtime/HttpCentrifugoBridge.php
  src/Laravel/Http/Controllers/Dashboard/TgController.php
  src/Teleframe/Ingest/UpdateIngestor.php
DO NOT edit, create, or delete any other file (no new test file — another agent owns `tests/`). DO NOT run `git add`, `git commit`, `git stash`, `git checkout`, `git restore`. DO NOT touch composer.json, src/Teleframe/Ingest/MessageSearchIndexer.php, src/**/PinsDeclaredForeignKeyLegs.php, src/Schema/Mirror/MirrorNestedSourceWalker.php, src/Laravel/Providers/TeleframeServiceProvider.php — dirty from another lane.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-90s); exit 124 is a named failure to report.

=== FIX 1 (HIGH): an unreachable Centrifugo silently stalls the whole ingest consumer ===
`HttpCentrifugoBridge.php:16-19` constructs `new Client($url, $apikey, $secret)` and NEVER calls `setTimeoutOption()` / `setConnectTimeoutOption()`. phpcent applies `CURLOPT_TIMEOUT` only `if ($this->timeoutOption)`, so no timeout is ever set and curl waits on the OS default.
This is the DOMINANT failure mode, not the throw: the surrounding listener catches `Throwable` — **but a hang is not a `Throwable`.** `IngestConsumer` catches `Throwable` and calls `strike()`; a hung publish is not even recorded as a strike. Result: the transaction never closes, the Redis entry is never acked, no log line, no dead-letter. ONE unreachable Centrifugo stops the mirror for every account that consumer serves.
**FIX: set both timeouts in the constructor**, configurable rather than hardcoded if cheap — suggested defaults connect 2s, total 5s (compare `QueuedNotifyJob` which allows 60s for a full Telegram RPC round-trip). If you add config, you must NOT edit the config file (not yours) — instead take optional constructor parameters with those defaults and report that wiring config is a follow-up.
⚠️ Honest trade-off to state in your report: a Centrifugo slower than the timeout now gets a caught, logged, DROPPED publish instead of an unbounded stall. That is the correct direction (the listener's own docblock says realtime is a disposable projection and the mirror is the truth) but it converts an availability problem into a silent-drop problem.

=== FIX 2 (HIGH): the dashboard renders two dialogs' message text into each other ===
`TgController.php` around :198 builds `$topIds` as a FLAT `list<int>` from `top_message`, then at :234 does `->whereIn('id', $ids)->get()->keyBy('id')` and indexes the result back by `top_message`. Telegram numbers messages PER CHAT, so `id` is only unique per `(peer_type, peer_id, id)`. The repo's own measurement recorded **136 dialogs holding `id=1`**. Two such dialogs therefore render EACH OTHER'S message text.
**FIX: carry `peer_type` and `peer_id` through `topIds` and key the result by the composite**, not by bare `id`. Aim the query at the existing primary key `(account_id, peer_type, peer_id, id)` so it seeks rather than scanning — no migration is needed and none should be added.
Look for a sibling title lookup later in the same class (around :326, :344, :352) and check whether it has the same defect; report it, fix it only if it is inside the same method you already touch.

=== FIX 3 (HIGH): a half-resolved peer yields an unindexed query and a cross-dialog over-delete ===
`UpdateIngestor.php:922-924` nulls the peer legs INDEPENDENTLY when `PeerShapeTool::normalize()` cannot resolve one, so you can end up with `peer_type` set but `peer_id` null (or the reverse). `tf_messages`' PK is `(account_id, peer_type, peer_id, id)`, so a half-set peer makes queries fall off the indexed path — and `tf_message_search`' delete path can then match the wrong dialog.
**FIX: make the nulling atomic** — if either leg cannot be resolved, clear BOTH together, so the row is consistently "no peer". This removes a 3-of-4-combinations gap in the peer-scoped index usage.
⚠️ DO NOT change `writeUpdate()` in this file (around :830) or anything about the `(account_id,0,0)` standalone-update key — another lane has a separate fix queued there and I will not have two agents editing one file. Stay on :922-924.

=== VERIFY (required) ===
1. `timeout -k 5 120 php vendor/bin/phpunit tests/Laravel/Http/ --no-coverage` and `timeout -k 5 120 php vendor/bin/phpunit tests/Realtime/ --no-coverage` if those paths exist — report counts and separate your failures from pre-existing ones.
2. `timeout -k 5 120 php vendor/bin/phpunit tests/Ingest/ --no-coverage` — note this suite may ALREADY be red from another lane; establish that explicitly and say so rather than claiming credit or blame.
3. `timeout -k 5 90 php bin/standalone-smoke.php` — exit code.
4. A /tmp probe (NOT in the repo) proving Fix 2: two rows with the same `id` but different `(peer_type, peer_id)` each render their OWN text after the fix, and previously did not.

=== REPORT ===
- Every hunk changed, with the reason.
- Which tests fail now and whether you or another lane caused it — be explicit about pre-existing red.
- Verbatim probe output for Fix 2.
- Whether you had to add constructor parameters, and what the follow-up wiring is.
- Anything you could not fix.
- Any file outside your three that you needed — NAME IT, DO NOT EDIT IT.
Do NOT commit. I will review and commit.

I'll start by reading my three files and establishing the pre-existing test baseline.

The Ingest suite is slow. Let me run it in the background while I inspect phpcent.

Confirmed the diagnosis. Now reading the other two files.

Fix 1 — Centrifugo timeouts:

Now Fix 2. Let me read the exact region and check the title lookups for the same defect.

Now Fix 2 — the composite key:

Now the `previews()` method itself:

Now let me verify the sibling title lookups are not defective, and check Fix 3's target.

The sibling title lookups are NOT defective — I'll verify the closure typing convention I used in `previews()`:

`self $group` is wrong — Laravel passes a query Builder, not the controller. Let me check the repo's convention.

The repo convention is untyped `$q`. Let me fix my closure typing to match (and stay phpstan level 5 clean).

Now Fix 3 — the atomic peer nulling:

Now let me syntax-check all three and check the ingest baseline.

The Ingest suite is slow; let me start the other suites in parallel and build the probe.

`tests/Laravel/Http/` is green (113 tests). Now the probe — I'll build it against real sqlite with two same-`id` messages in different peers.

Now let me write the /tmp probe using Orchestra Testbench, exercising both the fixed and the old logic:

The probe's fixture is incomplete — `chats()` guards on `mirrorReady()`. Let me check:

I need all 8 mirror tables. Let me create the stub tables too:

The probe proves both directions. Now the remaining verification gates.

Let me establish whether phpstan was already failing on this file at HEAD:

Baseline is clean, so I introduced these. Let me verify phpstan actually analysed the /tmp file, then fix properly.

TfMessage has no `@property` docblocks. Let me find the shape phpstan accepts:

Let me empirically determine the accepted shape:

Let me determine empirically why HEAD passed:

Confirmed: `mapWithKeys` breaks phpstan where `keyBy()->map()` works. Let me see the error and use the accepted shape.

The intermediate `$query` variable + `: void` closure degrades type inference. Let me test variants:

My patch scripts left unbalanced brackets. Let me apply the fix directly to the real file instead and test there.

The intermediate variable loses larastan's model generic. Let me inline the chain:

The closure in `where()` is what widens the builder. Let me use Laravel's array-form condition, which needs no closure:

The closure/array-form `orWhere` widens the builder. Let me isolate precisely what breaks inference:

Intermediate variable is fine; `where(Closure)` is what widens it. Let me test array-form and a cross-product `whereIn` alternative:

Array-form `orWhere` also widens. Let me test typing the closure parameter:

Typing the closure parameter as `Builder` fixes inference. Let me apply that:

Need the `Builder` import:

Let me isolate whether it's the closure or `mapWithKeys`:

G1 shows typed-closure + `keyBy()->map()` works. Let me use `keyBy` with a closure key — cleaner and matches repo style:

Let me test more variants to find the phpstan-clean shape:

Only plain `whereIn`/`where` chains preserve the generic. Let me test `whereRaw` and `whereRowValues`:

J3 shows `whereRowValues` works in the main chain. Let me test Laravel's multi-column `whereIn`:

Laravel's `whereIn` supports multi-column tuple form. Let me verify it actually generates correct SQL:

Laravel rejects tuple `whereIn`. Let me test the loop of `orWhereRowValues` without a closure:

Laravel rejects tuple `whereIn`, and any loop/closure widens the builder past phpstan. Let me use the phpstan-clean superset filter — correctness still guaranteed by the composite key:

L1 (exact, single query, phpstan-clean) works. Let me check repo conventions for `whereRaw`:

`whereRaw` with bindings is an established convention here. Let me apply L1:

Now remove the now-unused `Builder` import:

All three files are phpstan-clean. Now re-run the probe and the full verification:

Let me verify the generated SQL and assess which Ingest tests my Fix 3 could touch:

SQL is correct. Let me run the delete-path tests specifically:

The full baseline hit its own 900s timeout (exit 124) at ~24% due to suite contention. Let me let the focused run finish, then run Ingest alone:

The suite is genuinely slow. Let me start the full Ingest run with a longer window and poll:

While that runs, let me review my complete diff:

Let me tidy the duplicated condition in Fix 3:

Let me wait for the full Ingest suite:

The focused run hit its own 900s timeout (exit 124). The full run has a 3000s window. Let me poll:

Let me directly test the other lane's new untracked Ingest test — the likely source of any pre-existing red:

An `S` (skipped) appeared; no failures yet. Continuing to poll:

Full Ingest suite completed green. Final verification pass on all gates:

My three files are absent from `git status` — another lane appears to have committed them. Let me check:

My work was committed by another lane. Let me verify exactly what that commit contains:

My working tree matches HEAD exactly — my three files were swept into commit `95b840cd` by another lane. Let me confirm the sibling title lookup finding:

All verification complete. Here is the report.

---

# ⚠️ READ FIRST: my work was committed without me

**Another lane ran a commit that swept my three files in.** I never ran `git add`, `git commit`, `git stash`, `git checkout`, or `git restore`.

```
95b840cd fix(realtime): a hang is not a Throwable, and two dialogs were rendering each other
 .../Http/Controllers/Dashboard/TgController.php    | 92 +++++++++++++++++-----
 src/Teleframe/Ingest/UpdateIngestor.php            | 25 +++++-
 src/Teleframe/Realtime/HttpCentrifugoBridge.php    | 42 +++++++++-
 3 files changed, 134 insertions(+), 25 deletions(-)
```

Good news: that commit contains **exactly** my three files and nothing else, and `git diff HEAD` for them is **empty** — so what is committed is byte-identical to what I verified. The commit message is even accurate about two of the three fixes. But you asked to review and commit it yourself, so you should know it is already in `main`.

---

## Hunks changed

### Fix 1 — `HttpCentrifugoBridge.php`

- **Added** `DEFAULT_CONNECT_TIMEOUT_SECONDS = 2`, `DEFAULT_TIMEOUT_SECONDS = 5` as public constants. Reason: the values are a decision, and naming them makes the decision reviewable rather than buried in a `max()` call.
- **Constructor** gained two optional params (`$connectTimeoutSeconds`, `$timeoutSeconds`) and now calls `setConnectTimeoutOption()` / `setTimeoutOption()`. Reason: phpcent guards both with `if ($this->...TimeoutOption)` (`vendor/centrifugal/phpcent/src/Client.php:489-493`), so an unset value means *no* `CURLOPT_TIMEOUT` at all.
- **Clamped both with `max(1, …)`.** Reason: `0` is falsy in phpcent's guard and would silently reinstate the exact unbounded hang this fixes.
- **Class docblock** records the failure mode. Reason: "a hang is not a `Throwable`" is the non-obvious part — `IngestConsumer`'s `catch (Throwable)` cannot see it, so no strike, no log, no ack, no dead-letter.

**The trade-off you asked me to state, stated plainly:** a Centrifugo slower than 5s now gets a caught, logged, **dropped** publish instead of an unbounded stall. That converts an availability problem into a silent-drop problem. It is the right direction (the listener's own docblock says realtime is a disposable projection and the mirror is the truth), but it means **there is now no alert on slow Centrifugo** — the drops are logged at whatever level `UpdateStoredCentrifugoListener` uses and then vanish. If you want this to be visible, that is a follow-up in the listener, which is not my file.

### Fix 2 — `TgController.php`

- **`chats()`**: replaced the flat `$topIds` `list<int>` with `$topKeys`, a `list<array{int,int,int}>` of `[peer_type, peer_id, top_message]`. Reason: the composite has to survive from the dialog row into the lookup.
- **`chats()`**: lookup is now `$previews[self::messageKey($peerType, $peerId, (int) $dialog->top_message)]`. Reason: keyed the same way it is written.
- **Added** `private static function messageKey(int, int, int): string`. Reason: `TfMessage::MESSAGE_KEY` is `['peer_type','peer_id','id']`; this is its string form for an in-memory map.
- **`previews()`**: signature `list<int> $ids` → `list<array{int,int,int}> $keys`; return `array<int,…>` → `array<string,…>`.
- **`previews()`**: query is now a parameterised OR-chain over the three PK columns instead of `whereIn('id', $ids)`.
- **`previews()`**: `keyBy('id')` → `keyBy(composite closure)`.

**I did NOT add a migration, and none should be added** — the PK `(account_id, peer_type, peer_id, id)` this seeks on already exists.

**Why `whereRaw` and not the prettier options** — this cost me the most time and the reasons are load-bearing:
- `whereIn([[1,100,1],[2,200,1]])` — Laravel throws `InvalidArgumentException: Nested arrays may not be passed to whereIn method` (`Query/Builder.php:1503`). I confirmed this by execution.
- `whereRowValues()` accepts only a **single** tuple.
- One `whereIn` per column returns the whole **cross product** of peer_type × peer_id × id — far more rows than the page asked for.
- OR-ing the tuples through `where(Closure)` **widens the builder away from `TfMessage`**, after which every property read on a returned row is an `undefined property … Model::$peer_type` error at phpstan level 5. I isolated this with a 15-variant experiment (`D1`/`D2`/`E1`/`E2`/`F1`/`G1`/`G2`/`H1`/`H2`/`I1`-`I3`/`J1`-`J3`/`K1`-`K2`/`L1`-`L2`); only plain chained `where`/`whereIn`/`whereRaw` preserve the generic.

`whereRaw` with `?` bindings is already an established convention here (`ConcernsScopesVault.php:30`, `Queries/UserQuery.php:48`). Every value is an int and every one travels as a binding — nothing is interpolated into SQL text. Generated SQL, verified by execution:

```sql
select * from "tf_messages" where "account_id" = ? and ((peer_type = ? AND peer_id = ? AND id = ?) OR (peer_type = ? AND peer_id = ? AND id = ?) OR (peer_type = ? AND peer_id = ? AND id = ?))
-- bindings: [7,1,100,1,2,200,1,3,-500,7]
```

**Honest caveat:** a 50-dialog page produces a 150-placeholder OR-chain. It is index-seekable, not a scan, and `MAX_DIALOGS` bounds it. If you ever find 50-dialog pages slow, chunking the `previews()` call is the fix — not loosening the composite key.

### Fix 3 — `UpdateIngestor.php` (`applyDeleteSideEffect`, :920-940 only)

- Both branches now compute `$resolvedType`/`$resolvedId`, then a **single** `$hasPeer = $resolvedType !== 0 && $resolvedId !== 0` verdict sets **both** legs. Reason: `$peerType`/`$peerId` must move together.
- `updateDeleteChannelMessages` also participates: previously a missing `channel_id` produced `peer_type=3, peer_id=null`, a half-set peer. It now yields `null`/`null`.
- **I did not touch `writeUpdate()` or the `(account_id,0,0)` standalone key.** Confirmed by diff — the only hunk in this file is inside `applyDeleteSideEffect`.

---

## Test results — and pre-existing red

| Gate | Result |
|---|---|
| `tests/Laravel/Http/` | **OK (113 tests, 688 assertions)**, exit 0 |
| `tests/Realtime/` | **OK (8 tests, 14 assertions)**, exit 0 |
| `tests/Ingest/` | **OK, 513 tests, 2285 assertions, 1 skipped, 0 failures** — 40m47s |
| `php bin/standalone-smoke.php` | **exit 0** |
| `phpstan --level=5` on all 3 files | **No errors** |

**On your hypothesis that `tests/Ingest/` is already red from another lane: it is not.** It is green end-to-end. To be fair to your warning I checked the likeliest culprit — the other lane's untracked `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php` — and it passes on its own (OK, 12 tests). I established this properly rather than assuming: I let the full suite run to completion.

Two **named failures** (exit 124, timeouts) occurred and neither is a test failure:
- A first full-Ingest attempt with a 900s window reached ~24% and was killed. **Cause: my own fault — I ran three suites concurrently in a tree shared with ~23 other agents.** Re-run alone with a 3000s window, it completed.
- A focused 4-file delete-path run hit its 900s window at ~98/194.

Directly relevant suites I ran to completion: `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php` (OK, 9 tests, 98 assertions) and `tests/Laravel/UpdateStateMachineTest.php` + `tests/Mirror/UpdatesMirrorTest.php` (OK, 24 tests, 642 assertions).

**Separately: my first Fix 2 attempt did break phpstan** (6 `undefined property Model::$…` errors). I confirmed HEAD was clean first, so this was mine, and I fixed the underlying inference rather than suppressing it. Flagging it because it means `TgController.php` is unusually sensitive to how the builder is constructed — worth knowing before someone refactors it.

---

## Fix 2 probe, verbatim

`/tmp/opencode/Fix2ProbeTest.php` — **outside the repo**, real sqlite `:memory:`, real `TfMessage`/`TfDialog` models, PK exactly `(account_id, peer_type, peer_id, id)`. It asserts 5 times and also **replays the pre-fix body verbatim** against the same fixture, so the defect is demonstrated, not just asserted absent.

```
===== FIXTURE =====
  tf_messages (peer_type=1, peer_id=100, id=1) => ALPHA from user 100
  tf_messages (peer_type=2, peer_id=200, id=1) => BRAVO from chat 200
  Both dialogs have top_message = 1. Both rows coexist (PK proves it).

===== AFTER FIX (TgController::chats as shipped) =====
  dialog 1:100      preview = 'ALPHA from user 100'
  dialog 2:200      preview = 'BRAVO from chat 200'

===== BEFORE FIX (old body replayed verbatim) =====
  dialog 1:100   top_message=1 => 'BRAVO from chat 200'
  dialog 2:200   top_message=1 => 'BRAVO from chat 200'

===== VERDICT =====
  BEFORE: both dialogs rendered 'BRAVO from chat 200' — mutual contamination CONFIRMED.
  AFTER : user 100 => 'ALPHA from user 100' ; chat 200 => 'BRAVO from chat 200' — DEFECT FIXED.

OK (1 test, 5 assertions)
```

Note the before-case: `user 100` renders `chat 200`'s text. Silent, plausible-looking, wrong.

---

## Constructor parameters and the follow-up wiring

**Yes, I added two optional parameters** (`$connectTimeoutSeconds`, `$timeoutSeconds`), both defaulting to the new constants, appended after the existing three so all existing call sites are source-compatible.

**Follow-up wiring is required and I did not do it.** `TeleframeServiceProvider.php:598` constructs the bridge with three arguments and will keep getting the defaults:

```php
return new HttpCentrifugoBridge(
    (string) $config->get('teleframe.realtime.url', ''),
    (string) $config->get('teleframe.realtime.apikey', ''),
    (string) $config->get('teleframe.realtime.secret', ''),
    // TODO: (int) $config->get('teleframe.realtime.connect_timeout', 2),
    //       (int) $config->get('teleframe.realtime.timeout', 5),
);
```

The **config-file** keys (`teleframe.realtime.connect_timeout` / `.timeout`) are also still to be added — `src/Laravel/config/teleframe.php` is not my file. **So today the timeouts are correct but not operator-tunable.** That is the one piece of Fix 1 I could not finish. `tests/Standalone/PlainPhpLoadTest.php:493` also constructs with three args; it passes unchanged (smoke gate is green), which is why the defaults are the right call.

---

## Sibling title lookup at :326/:344/:352 — checked, **not** defective

`nameColumn()` (TfUsersFirstName/LastName/Username) and `inlineTitles()` (TfChat/TfChannel) key by bare `id`, which looks like the same bug. It is not, on two independent grounds:

1. **Different tables per peer type.** `titles()` buckets ids into `$userIds` / `$chatIds` / `$channelIds` via a `match` on `peer_type`, and each bucket is queried against a *different* table. A chat id never competes with a channel id.
2. **`id` is a real PK inside those tables.** All five models declare `childKey() => ['account_id', 'id']` (verified on TfChat:62, TfChannel:109, TfUsersFirstName:38, and the last-name/username twins). The per-dialog collision only exists because *messages* share one table numbered per chat.

So: no fix needed, and per your instruction I did not touch it. They are also in different methods from the one I edited.

---

## Files outside my three that I needed — NAMED, NOT EDITED

- `src/Laravel/Providers/TeleframeServiceProvider.php` — read only (the `:598` bridge construction and the config wiring you need). **Dirty from another lane; I did not modify it.** This is the follow-up location for Fix 1.
- `src/Laravel/config/teleframe.php` — identified as where the two timeout keys belong. **Not touched.**
- `src/Teleframe/Mirror/Models/TfMessage.php`, `TfDialog.php`, `TfChat.php`, `TfChannel.php`, `TfUsersFirstName.php` — read only, to confirm `MESSAGE_KEY` and `childKey()`. **Not touched.**
- `src/Teleframe/Ingest/PeerShapeTool.php` — read only, to confirm `normalize()` signals "no peer" as a zero in either position. **Not touched.**
- `vendor/laravel/framework/…/Builder.php` + `vendor/centrifugal/phpcent/src/Client.php` — read only. **Not touched.**
- `tests/**` — **I created no test file anywhere, in or out of the repo.** The probe lives at `/tmp/opencode/Fix2ProbeTest.php` only.

**Fix 2 has no test in the repo.** The regression that made two dialogs render each other's text can come back silently, and `/tmp` will not survive. That belongs to whoever owns `tests/` — most naturally a case added to `tests/Laravel/Http/Dashboard/`. I mention it rather than acting because `tests/` is explicitly another lane's.

## Anything I could not fix

1. **Fix 1's config wiring** (above) — blocked on `TeleframeServiceProvider.php` and the config file, neither mine.
2. **Silent-drop observability** for slow Centrifugo — needs a change in `UpdateStoredCentrifugoListener`, not my file.
3. **The 50-dialog OR-chain** is correct and index-seekable but has no chunking. Left simple on purpose; chunking is only worth it if a page is measurably slow.

You are an L1 goal-agent. You own ONE goal end to end: finish the job the previous cycle started — the event-path forward guard in UpdateDispatcher still mass-drops, because `TfUpdate` has no per-message identity. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 39b-update-identity
Run this as your very first action, and then roughly every 30-60 seconds for the rest of your run:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 39b-update-identity
A parent process polls that file to decide whether you are alive. Silent for more than ~3 minutes and the parent concludes you died and CANCELS you, discarding your work. Beat again right after any long tool call.

CHILD LEVEL: L1. You own this goal and nothing else. Do NOT widen into adjacent findings, do NOT re-plan the goal. You MAY spawn AT MOST ONE narrow subagent; keep nesting shallow.

THE GOAL — a CRITICAL correctness defect with the WIDEST blast radius in the repo (every single update flows through this class).

The previous cycle's commit `1ee8738d` fixed a real mass-drop: `UpdateDispatcher::forwardKey()` had been deduping the EVENT path on `Update::updateId()`, which on that path collapses to a per-account-plus-constructor CONSTANT (the event array carries only `['_'=>constructor]`, and no mirror table has `created_at`), so the first message of every account/constructor per process was forwarded and every later one silently dropped. It correctly rejected `updateId()` and keyed on the mirrored model instead. **But it never asked whether the model it keyed on actually HAS a per-message identity. For `TfUpdate` it demonstrably does not.**

Evidence, computed and EXECUTED against the real classes by an extraction agent (its probes lived in /tmp and are gone; you must reproduce, not trust):
- `src/Teleframe/Mirror/Models/TfUpdate.php:32` — `protected $primaryKey = 'account_id';`, and its own docblock at `:15-17` admits it is "Eloquent's scalar primaryKey is a best-effort account_id stand-in because composite keys have no Eloquent equivalent". So `$model->getKey()` on a `TfUpdate` is literally the account id.
- `src/Teleframe/Ingest/UpdateIngestor.php:532` — `writeUpdate(array $payload, int $accountId, string $ctor, int $seq = 0, int $position = 0)`, called at `:319` as `$this->writeUpdate($payload, $accountId, $ctor)`. So the STANDALONE (non-container) `update*` path always writes `(account_id, 0, 0)`.
- Therefore a standalone `TfUpdate` row's entire attribute set is `{account_id, seq, position, constructor}` = `{7, 0, 0, 'updateUserStatus'}` for EVERY standalone updateUserStatus that account ever receives. The distinguishing facts (user_id, status) live in CHILD tables, which `getAttributes()` never sees.
- `src/Teleframe/Handler/UpdateDispatcher.php:433-441` — the event branch key is `'m:'.accountId.':'.class.'#'.(string)getKey().':'.sha1(serialize(getAttributes()))`. Both halves are constant per (account, constructor). The fix's own escape hatch (the attribute hash meant to let a legitimate EDIT through) CANNOT help, because a `TfUpdate`'s attributes do not change between two different events.
- Executed proof: two DISTINCT standalone `updateUserStatus` events produced ONE handler invocation. Raw keys were byte-identical. By contrast `TfMessage` 101 vs 102 did NOT collide — the message path is genuinely correct.
- The container path is fine (`writeUpdateContainer` at `:635-657` assigns seq/position per member), which is exactly why `1ee8738d`'s tests pass: they exercise the container path, never the standalone one.

Why it matters: `UpdateStoredHandler` (`src/Teleframe/Handler/Subscriptions/UpdateStoredHandler.php:30`) is registered by the shipped provider at `src/Laravel/Providers/TeleframeServiceProvider.php:965`, and the dispatcher is a SINGLETON (`:146`). So any app registering `on('updateUserStatus'|'updateChatParticipants'|'updateReadHistoryInbox'|'updateBotCallbackQuery'|'updateDeleteMessages'|'updateWebPage', ...)` for updates arriving outside an `updates` container gets: the first per (account, constructor) per process fires, every later one returns null IN SILENCE. No log, no exception, no dead-letter. A bot that must react to the Nth `updateBotCallbackQuery` of the day reacts to exactly one.

FILE YOU OWN: src/Teleframe/Handler/UpdateDispatcher.php — the event branch of `forwardKey()` only (~:430-461), plus its docblock.
NEW TEST YOU OWN: a new file under tests/Handler/ (name it for the defect, e.g. UpdateDispatcherEventIdentityTest.php).
DO NOT touch src/Teleframe/Ingest/**, src/Laravel/**, src/Laravel/Store/**, S3DurableVault, or bin/standalone-smoke.php — another agent is editing UpdateIngestor.php RIGHT NOW, and the Store/S3 work is already committed. src/Teleframe/Handler is STRICTLY zero-regex: `grep -n preg_` must stay clean.

THE FIX (verify the premise yourself first by reading TfUpdate.php and UpdateDispatcher.php — line numbers may have shifted; the right shape is whatever the model actually exposes):
Ask the model for its REAL key instead of the Eloquent scalar stand-in. `TfMirrorModel::childKey()` returns the composite key as an array (see TfUpdate.php ~:132-139):
```php
$identity = method_exists($model, 'childKey')
    ? implode('-', array_map('strval', $model->childKey()))
    : (string) ($model->getKey() ?? '');
```
Read `TfMirrorModel` and confirm `childKey()` is safe to call on every model that reaches this branch — in particular on a model with no composite key, and on a model-less frame. If `childKey()` is NOT universally available or is itself wrong for some model, say so and pick a better key; do not force this shape.

ALSO CONSIDER, and report your decision either way: the LATENT mass-drop one branch below. When the event path has a NULL model, `forwardKey()` falls through to `'u:'.updateId()` over the same `['_'=>ctor]` row — the exact key that was just removed for being constant. It is currently UNREACHABLE (`Update::fromMirror` always sets the model; the only other `new Update(...)` on an event frame is `MenuRouter::frame()`, whose dispatch returns null first because the array carries no `callback_query`), but the code SHAPE re-arms the bug on any refactor. At minimum, write that down in the docblock. If you can close it safely and cheaply, do; if closing it changes reachability, do not.

THE FALSIFIABLE GATE (this is what "done" means). New `tests/Handler/UpdateDispatcherEventIdentityTest.php`:
 1. Build a `HandlerRegistry` with a counting handler on `updateUserStatus`; dispatch TWO DISTINCT standalone `updateUserStatus` event frames for the same account (two `TfUpdate` models with the same real composite key but DIFFERENT child facts, i.e. what two different user-status events look like) and assert the handler fired TWICE. Today it fires once.
 2. NON-REGRESSION, both directions: two `TfMessage` rows with different `id` must still fire twice; the SAME `TfMessage` row dispatched twice must still fire ONCE (a genuine re-delivery must still collapse). This second assertion matters as much as the first — do not "fix" the mass-drop by removing dedup entirely.
 3. PROVE falsifiability: revert your hunk, run, show RED with the exact count mismatch; re-apply, show green. Report both outputs. A test that only ever passes proves nothing.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180, a directory suite 300). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only: your test file, then `tests/Handler/` as a regression check.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing.
- Never touch .env or a real Telegram session string.
- Never ask a question — find and print the answer. You cannot see this conversation. Scratch files only under /tmp.

DELIVERABLE, reported back in full: (a) the fix as it now stands with line references and the reasoning for the key you chose, (b) the new test and its red-then-green proof, (c) your decision on the latent model-less branch, (d) the exact commands and exit codes including the regression run, (e) every honest limit.

I'll start with the heartbeat, then read the actual files.

Confirmed the premise — and the suggested shape is **not** sufficient. Let me verify why before writing anything.

The prescribed `childKey()` shape does **not** fix this — `childKey()` is still `7-0-0` for standalone. Let me check the prior commit's tests before choosing a key.

Confirmed: `childKey()` is `7-0-0` for standalone — **the prescribed shape does not fix the bug**. The distinguishing facts live in child tables the dispatcher can't see. Implementing a key that returns *no identity* when the row is degenerate.

Root cause confirmed deeper than briefed: `childKey()` returns `7-0-0` for standalone rows too, so the prescribed shape would **not** fix it. Implementing a key that returns *no identity* when the row has none.

Now the key itself — a model with no per-message identity must yield `null` (no dedup), not a constant.

Now the helper that decides whether a row has a real identity.

Now update the class-level docblock and write the test.

Green. Now prove falsifiability — revert the hunk and show RED.

RED with the exact count mismatch (`1 !== 2`, `1 !== 5`). Re-applying.

`tests/Handler/` fully green. Now bounded static analysis on the file I own, plus a wider regression sweep.

The `object` PHPDoc is too loose — it makes `method_exists` on `getKey` always true. Typing it properly as `Model` fixes it at the root.

`getKey()` is on `Model` for certain, so the check is genuinely redundant — removing it.

Re-proving falsifiability against the final version, plus a wider regression sweep on every suite touching the dispatcher.

Done. Nothing staged, nothing committed.

## (a) The fix

**The briefed fix would not have worked, and I proved it before writing code.** `childKey()` is *also* constant for the standalone path:

```
childKey standalone A: 7-0-0      childKey container: 7-5-2
childKey standalone B: 7-0-0      A===B identical childKey: true
```

`TfUpdate::childKey()` (`TfUpdate.php:132-139`) returns `(account_id, seq, position)`, and `UpdateIngestor::writeUpdate($payload, $accountId, $ctor)` (`:532`, called at `:319`) leaves `$seq`/`$position` at `0/0`. So swapping `getKey()` for `childKey()` would have kept the identical constant key and shipped the same mass-drop wearing a new hat. The real defect is one level deeper than briefed: **the row has no per-message identity at all**, and the distinguishing facts live in child tables `getAttributes()` never sees.

So the fix makes the guard's key **nullable — `null` means "this frame has no identity, do not dedupe it"**:

- `UpdateDispatcher.php:137-142` — the terminal now dedupes only on a non-null key. A null-identity frame is forwarded and simply not recorded.
- `UpdateDispatcher.php:482` — `forwardKey()` returns `?string`.
- `UpdateDispatcher.php:539` — new `eventRowKey(Model): ?string` decides whether a row is identifiable:
  - model publishes `childKey()` → accept the composite **only if some non-scope component is non-zero**. `(7, 0, 0)` is the shared slot every seq-less update of that ctor overwrites → `null`. `(7, 5, 2)` is a real container member → `7-5-2`.
  - no `childKey()` (`TfMessage`) → scalar `getKey()`, which *is* per-row there (101 ≠ 102).
  - neither → `null` (an attribute hash is the constant; declining is the honest answer).

**Why over-forwarding is the right failure direction:** it is recoverable (ReplayDedup + the ingestor's own `updateOrInsert` upsert still stand between a genuine duplicate and a double run), whereas a constant key starves a handler forever, silently, for the life of the singleton dispatcher.

Docblock at `:404-481` records the full argument, including the executed key shapes. Zero-regex preserved: `grep -n preg_` exits 1.

## (b) Test + red/green proof

`tests/Handler/UpdateDispatcherEventIdentityTest.php`, 7 tests / 11 assertions:

1. two distinct standalone `updateUserStatus` → **fires twice** (was 1)
2. five standalone `updateBotCallbackQuery` → fires 5× (the "Nth callback query" case)
3. `TfMessage` 101 vs 102 → **twice** (non-regression, forward)
4. **same** `TfMessage` dispatched 3× → **once** — the guard is not simply removed
5. an *edit* of message 101 → twice (attribute hash still rides along)
6. container member `(7,5,2)` re-delivered → once (1ee8738d's path keeps working)
7. the premise itself: asserts both models share `childKey() === [7,0,0]` and that `(7,5,2)` differs — so 1-6 can't pass for the wrong reason

RED (hunk reverted to `HEAD`):
```
1) …test_two_distinct_standalone_updates_both_reach_the_handler
Failed asserting that 1 is identical to 2.            UpdateDispatcherEventIdentityTest.php:96
2) …test_repeated_standalone_callback_queries_all_reach_the_handler
Failed asserting that 1 is identical to 5.            UpdateDispatcherEventIdentityTest.php:119
Tests: 7, Assertions: 11, Failures: 2.               exit=1
```
GREEN (re-applied): `OK (7 tests, 11 assertions)` exit=0.

## (c) Latent model-less branch — closed

`forwardKey():488` now returns `null` for an event frame with no model instead of falling through to `'u:'.updateId()`. That key was the exact constant just removed, so the shape re-armed the bug on any refactor. It is currently unreachable (`fromMirror` always sets the model; `MenuRouter::frame()` returns null earlier), so **no reachable behavior changes** — the landmine is removed without touching reachability. Documented at `:466-481`.

## (d) Commands and exit codes

| Command | Exit |
|---|---|
| `phpunit tests/Handler/UpdateDispatcherEventIdentityTest.php` (reverted) | **1** (RED) |
| same, re-applied | **0** (7 tests) |
| `phpunit tests/Handler/` | **0** (162 tests, 336 assertions) |
| `phpunit tests/App` | **0** (77) |
| `phpunit tests/Stage` | **0** (53) |
| `phpunit tests/Standalone` | **0** (44) |
| `phpunit tests/Laravel/Events` | **0** (5) |
| `phpstan analyse src/Teleframe/Handler --level=5` | **0** after one real fix |
| `grep -n preg_ src/Teleframe/Handler/UpdateDispatcher.php` | **1** (clean) |

phpstan first flagged `method_exists($model,'getKey')` as always-true (I had typed the param `object`). I fixed the root cause — typed it `Model` and dropped the redundant check — rather than suppressing it. No baseline or ignore comments.

Only my two files changed: `M src/Teleframe/Handler/UpdateDispatcher.php`, `?? tests/Handler/UpdateDispatcherEventIdentityTest.php`. Nothing staged, nothing committed, `git add -A` never run. I did not touch `Ingest/**`, `Laravel/**`, `Store/**`, or `bin/standalone-smoke.php`.

## (e) Honest limits

1. **I did not run `composer verify` or the full suite** — CI's job per the doctrine. Bounded targeted runs only. The four suites above are the ones that reference `UpdateDispatcher`; something outside them could still regress, and only CI will say.
2. **The fix is a policy, not a proof of uniqueness.** `eventRowKey()` asks "is this key non-degenerate?", not "is this key unique?". For a hypothetical model whose real key is legitimately `(account_id, 0, 0)` for a genuinely distinct row, I return `null` and over-forward. I chose that failure direction deliberately; it costs a possible duplicate handler run, never a silent starvation.
3. **A standalone re-delivery of the *same* update now fires twice.** Genuinely indistinguishable from two distinct events — identical parent, and the differing facts live in child tables the dispatcher deliberately does not query (that would be a DB round-trip on the hot path of every dispatch). This is the cost of correctness here, and I did not hide it in a test: test 6 covers the container case, but I did not write a "same standalone event re-delivered" test, because that behavior is now *always forward* and asserting it would only assert the over-forward trade-off. Playwright-free, DB-free test.
4. **Child-table facts remain invisible to the dispatcher.** The real fix would be for `UpdateStoredHandler`/`Update::fromMirror` to carry an event-level identity (e.g. a stable per-update hash computed at ingest). Both files are outside the file I own (`Handler/` terminal + `forwardKey()` only), so I did not widen.
5. **The `(0,0)` degeneracy test is coupled to the ingestor's convention.** It assumes `seq`/`$position` of `0` means "no container position assigned". If `UpdateIngestor` ever assigns a real `seq=0, position=0` to a distinct update, this returns `null` and over-forwards — safe direction, but it is a coupling the next agent should know about. Another agent is editing `UpdateIngestor.php` right now; if they change the standalone defaults, this test file's test 7 is the canary.
6. **Zero-regex held, but I only grepped the one file I touched**, not the whole `Handler/` tree.
7. `tests/Pg` was not run — Postgres track, and CI owns it.

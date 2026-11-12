You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the handler/dispatch substrate) end to end. You MUST NOT expand into other surfaces, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents work in the same tree; your report is the only deliverable). At most TWO narrow subagents, shallow — keep nesting shallow and report within a reasonable time even if not everything is resolved.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 4175-handler-substrate
Run this as your very first action, and then roughly every 30-60 seconds for the rest of your run:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 4175-handler-substrate
A parent process is polling that file to decide whether you are alive. If it goes quiet for more than ~3 minutes, the parent will conclude you died silently and CANCEL you, throwing away your work. If you are stuck in a long tool call, beat immediately after it returns. This costs one cheap command; skipping it means your work gets discarded.

WHY THIS SURFACE, RIGHT NOW: the last cycle found a CRITICAL defect here that 38 prior cycles missed — `UpdateDispatcher::forwardKey()` deduped the EVENT path on `updateId()`, which on that path collapses to a per-account-plus-constructor CONSTANT, so with the dispatcher registered as a container singleton (the shipped wiring) the first message of every account/constructor per process was forwarded and every later one silently dropped. Fixed in commit 1ee8738d. That defect survived 38 cycles because everyone read the class and nobody asked "what identity does this key ACTUALLY have, for each of the two paths?". Your round asks that question of the REST of the substrate.

YOUR SURFACE: src/Teleframe/Handler/ — UpdateDispatcher, Pipeline, HandlerRegistry, HandlerMatcher, Update, the Middleware/ directory (ReplayDedup in particular), EchoEliminator, HandlerSink, UpdateStoredHandler, and src/Teleframe/Testing/FakeDispatcher. Related: the `Update` uprate factories (`fromBus`, `fromMirror`).

FOR EACH IDENTITY OR GUARD IN THAT SUBSTRATE, ANSWER THE SAME FOUR QUESTIONS:
  - What is the key or condition, REALLY? Compute it for the paths that actually occur in production, not the path the code was written for. (The mass-drop above is the template: a guard correct on the bus path was silently wrong on the event path, and the two had to move together or the mass-drop re-arms.)
  - What is its SCOPE — per run, per instance, per process, or time-bounded? A per-instance guard registered as a singleton is a per-PROCESS guard, which is a different promise from the one a docblock may make.
  - What happens on the FIRST call, the SECOND call, and the Nth? (A cap with FIFO eviction silently forgets at the cap — what does a forgotten entry cause?)
  - Is the OTHER path covered by the same guard, or merely assumed? Where a guard is deliberately skipped on one path, is the reason written down AND still true?
Specifically worth checking, as LEADS not conclusions: whether the fix in 1ee8738d is complete for BOTH paths and for the model-less fallback; whether `Pipeline`'s onion actually unwinds when a layer throws; what `EchoEliminator`'s PSR-16 registry does across a process lifetime; and whether `HandlerMatcher`'s first-match-plus-priority ordering is stable when two handlers match the same update.

METHOD (falsify, do not confirm): assume each guard is wrong until the code and a real run say otherwise. Where checkable, PROVE it — a throwaway PHP snippet under /tmp (NEVER in the repo) driving the real classes, or one bounded targeted phpunit file. A claim you did not execute is unverified — label it as such. Rank by blast radius x likelihood x cheapness: this is the substrate every single update flows through, so a defect here has the widest blast radius in the repo. Report the single strongest goal with the verbatim slice it traces to (quoted exactly, with file:line into docs/verbatim/), file:line evidence, why it matters, the minimal concrete change, and a falsifiable test. Name what you ruled out.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot — src/Teleframe/Handler is STRICTLY zero-regex. Flag violations.
- Never commit, never push, never touch .env or a real Telegram session string. Read-only git only.
- Never ask a question — find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the ranked goal with verbatim slice, evidence, minimal fix and falsifiable test, (b) your per-guard verdict table (guard, path, real key, real scope, verdict), (c) what you ruled out, (d) "NO OTHER GOAL" if that is the truth. Be concrete with file:line. Do not pad.

I'll start with the heartbeat, then dig in.

Strong lead forming. Let me verify the payload shape.

Strong lead. Verifying the `writeUpdate` seq/position default path.

Now the key question: the direct (non-container) `update*` path. Let me read its comment fully.

**Confirmed collision.** Now proving it end-to-end through the real dispatcher.

Proven. Now the verbatim slice.

Let me quickly falsify the other leads: Pipeline unwind, HandlerMatcher ordering, EchoEliminator scope.

Verification complete. Report follows.

---

# Lane4175-handler-substrate — extraction report

## (a) RANKED GOALS

### GOAL 1 — CRITICAL: the event-path forward guard still mass-drops; `TfUpdate` has NO per-message identity, so every standalone `update*` after the first per (account, constructor) is silently dropped

**Verbatim slice** (`docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:30`, and identically at :15, :18, :21, :24, :27, :33, :36, :39, :42):

> "and here comes the other half that our app is going to watch for some specific updates coming from telgram to later on act up on them"

…which the same verbatim continues, of the routing decision that must be made *per update*:

> "the dynamic settings that stores what update we are going to listen on is therfore build up on the big nf5 data that later on fetches in tiny form for developer this integrity lets us do one important thing behind the sence and its a big deal in working with telgram and its avoiding update loop in the work"

**Evidence — the identity, computed for the path that actually occurs:**

- `src/Teleframe/Mirror/Models/TfUpdate.php:32` — `protected $primaryKey = 'account_id';` and its own docblock at `:15-17` admits it: *"Eloquent's scalar primaryKey is a best-effort account_id stand-in because composite keys have no Eloquent equivalent."* So `$model->getKey()` on a `TfUpdate` is literally **the account id**.
- `src/Teleframe/Ingest/UpdateIngestor.php:532` — `writeUpdate(array $payload, int $accountId, string $ctor, int $seq = 0, int $position = 0)`, called at `:319` as `$this->writeUpdate($payload, $accountId, $ctor)` — i.e. **the standalone (non-container) `update*` path always writes `(account_id, 0, 0)`** via `updateOrInsert` (`:536`).
- Therefore a `TfUpdate` row's entire attribute set is `{account_id, seq, position, constructor}` = `{7, 0, 0, 'updateUserStatus'}` for **every** standalone `updateUserStatus` that account ever receives. All the distinguishing facts (user_id, status) live in *child* tables (`tf_update_user`, …), which `getAttributes()` never sees.
- `src/Teleframe/Handler/UpdateDispatcher.php:433-441` — the event branch: key = `'m:'.accountId.':'.class.'#'.(string)getKey().':'.sha1(serialize(getAttributes()))`. Both halves are constant per (account, constructor). **The fix's own escape hatch — the attribute hash meant to let an EDIT through — cannot help here, because the row's attributes do not change between two different `updateUserStatus` events.**
- The sibling container path is fine (`writeUpdateContainer` at `:635-657` assigns `seq`/`position` per member), which is exactly why 1ee8738d's tests pass: they exercise the container path.

**Executed proof** (real classes, `vendor/autoload.php`, throwaway at `/tmp/tf-probe/p2.php`):

```
handler invocations after 2 DISTINCT standalone updateUserStatus events: 1
  -> fired
```

And the raw key comparison (`/tmp/tf-probe/p1.php`):

```
TfUpdate getKey() = 7
standalone updateUserStatus A key = m:7:…TfUpdate#7:31e6c1a99707523a2af49b3917dad4a91a56dd52
standalone updateUserStatus B key = m:7:…TfUpdate#7:31e6c1a99707523a2af49b3917dad4a91a56dd52
COLLIDE (mass-drop armed)? YES -- B SILENTLY DROPPED

TfMessage 101 vs 102 -> no collision (message path is genuinely correct)
```

**Why it matters (blast radius):** widest in the repo. `UpdateStoredHandler` (`src/Teleframe/Handler/Subscriptions/UpdateStoredHandler.php:30`) is registered by the shipped provider at `src/Laravel/Providers/TeleframeServiceProvider.php:965`, and the dispatcher is a **singleton** (`:146`). So for any app registering `on('updateUserStatus'|'updateChatParticipants'|'updateReadHistoryInbox'|'updateBotCallbackQuery'|'updateDeleteMessages'|'updateWebPage'|'updateNewChannelMessage', …)` — every one of those arriving outside an `updates` container — **the first per (account, constructor) per process fires; every later one returns `null` in silence.** No log, no exception, no dead-letter. A chat-bot that must react to the Nth `updateChatParticipants` or the Nth `updateBotCallbackQuery` in a day reacts to exactly one. This is precisely the defect class 38 cycles missed and 1ee8738d half-closed: 1ee8738d correctly rejected `updateId()`, but it never asked *"does the model I keyed on actually HAVE a per-message identity?"* — and for `TfUpdate` it demonstrably does not.

**Minimal concrete change** (`src/Teleframe/Handler/UpdateDispatcher.php:430-461`, event branch only):

```php
if ($update->source === 'event' && $model !== null) {
    // A model's scalar getKey() is only a per-row identity when the table
    // really has one. TfUpdate's primaryKey is an `account_id` stand-in for a
    // composite (account_id, seq, position) key, so getKey() is a per-ACCOUNT
    // constant and two distinct standalone update* events collapse onto    // (account_id, 0, 0) with byte-identical attributes. Ask the model for its
    // REAL key: TfMirrorModel::childKey() returns the composite array.
    $identity = method_exists($model, 'childKey')
        ? implode('-', array_map('strval', $model->childKey()))
        : (string) ($model->getKey() ?? '');
    ...
}
```
(Zero-regex safe — `childKey()` is `TfUpdate.php:132-139`.) The sibling defect one layer down in `UpdateIngestor::writeUpdate` (every standalone update collapsing onto `(0,0)`, with `deleteUpdateChildren` purging the prior ctor's facts) is a **real second bug but out of my surface** — flagging it for the Ingest owner; the dispatcher fix is safe either way and should land first.

**Falsifiable test** (new `tests/Handler/UpdateDispatcherEventIdentityTest.php`; fails today, passes after):

```php
$reg = new HandlerRegistry;
$fired = 0;
$reg->on('updateUserStatus', function () use (&$fired) { $fired++; });
$disp = new UpdateDispatcher($reg, new Pipeline, $emptyContainer, new InMemoryCache);

$row = fn () => tap(new TfUpdate, fn ($m) => $m->setRawAttributes(
    ['account_id' => 7, 'seq' => 0, 'position' => 0, 'constructor' => 'updateUserStatus'], true));

$disp->dispatch(Update::fromMirror($row(), 7));
$disp->dispatch(Update::fromMirror($row(), 7));   // a DIFFERENT user_status event

$this->assertSame(2, $fired);   // today: 1  (second event silently dropped)
```
Plus the non-regression twin: two `TfMessage` rows with different `id` must still fire twice, and the same `TfMessage` row twice must still fire once.

---

### GOAL 2 — HIGH: `ReplayDedup`'s "time-bounded cross-run window" is unbounded for the whole process — `InMemoryCache` ignores TTL entirely

**Evidence.** `src/Teleframe/Handler/Middleware/ReplayDedup.php:65` calls `$this->seen->set($key, true, $this->ttl)`. `src/Teleframe/Handler/InMemoryCache.php:26-31` accepts `$ttl` and **discards it**:

```php
public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
{
    $this->values[$key] = $value;   // $ttl never consulted
    return true;
}
```

`InMemoryCache` is not a corner case — it is the **shipped default**: `src/Laravel/Providers/TeleframeServiceProvider.php:147-149` falls back to `new InMemoryCache` whenever `Psr\SimpleCache\CacheInterface` is unbound, and that same fallback is used for the whole mirror-ingester classifier chain at `:352-354`. And `UpdateDispatcher.php:41-43` states the promise this breaks: *"The ReplayDedup middleware still owns the **time-bounded** cross-run window."*

**Executed proof** (`/tmp/tf-probe/p6.php`, dispatcher built with `dedupTtl = 1`):

```
1st  : n=1 seenReplays=0
2nd immediately : n=1 seenReplays=1
3rd after 2s > ttl=1s : n=1 seenReplays=2   (n should be 3 if the window really is 1s)
```

**Second consequence, also proven** (`/tmp/tf-probe/p5.php`): `FORWARD_CAP` FIFO eviction is **dead code** on this path. Dispatching 1025 distinct updates then re-sending the oldest yields `n=1025`, not 1026 — the re-send is killed by `ReplayDedup` one layer above the terminal, so the `array_key_first` eviction at `UpdateDispatcher.php:466-468` never gets exercised. The documented "memory guard" does not bound the seen-registry; `InMemoryCache::$values` grows without limit.

**Why it matters.** `HandlerSink` builds bus frames with `ts = null` (`src/Teleframe/Handler/HandlerSink.php:24`), so `updateId()` carries no timestamp at all. On a long-running `teleframe:daemon` in a host with no PSR-16 binding, any two byte-identical payloads for the same account are the *same update forever* — a duplicate reply, a dropped repeat, an unbounded memory leak in one guard.

**Minimal fix:** store an expiry timestamp in `InMemoryCache::set` and honor it in `get`/`has` — ~10 lines, `src/Teleframe/Handler/InMemoryCache.php`.

**Falsifiable test:** new `tests/Handler/InMemoryCacheTtlTest.php` — `set(k,v,1)`, `sleep(2)`, `assertFalse($c->has(k))`. Fails today.

---

### GOAL 3 — HIGH: `EchoEliminator` is structurally inert on the event path — the pipeline's only loop-prevention guard cannot fire where the loop actually starts

**Evidence.** `src/Teleframe/Handler/Middleware/EchoEliminator.php:40-43` reads its evidence **only from the frame array**:

```php
$randomId = (string) ($update->array['random_id'] ?? '');
$msgId    = (string) ($update->array['msg_id'] ?? '');
```

But `Update::fromMirror` (`src/Teleframe/Handler/Update.php:120-129`) builds the event array as a *minimal identity row* — `['_'=>constructor]` or `[]` — and never copies `random_id`/`msg_id`, which live on the mirrored model's child columns, not on the array. So on the event path both ids are `''`, `lookup()` returns `null` at `:78-80`, and the eliminator unconditionally falls through to `$next($update)` at `:46`.

**Executed proof** (`/tmp/tf-probe/p4.php`) — same self-send, two intake rows:

```
A bus echo   fired=0   (eliminated — correct)
B event row  fired=1   (NOT eliminated — the eliminator never ran)
```

**Why it matters.** The event path is the *shipped default* intake (`TeleframeServiceProvider.php:965`). Ingest-side `SelfOriginatedClassifier` catches own sends via the `out` flag and defaults them to `store_only` — but that is precisely where the verbatim's escape hatch lives (*"since some times we need to act on something special"*, `src/Teleframe/Ingest/SelfOriginatedClassifier.php:66-70`): a peer explicitly ruled `act_on` lets an own send through as an input, and then **the one route-level loop guard is blind to it**. The failure is a feedback loop into the same handlers — the verbatim's stated nightmare (*"we get into a loop until flood wait"*).

**Note the asymmetry, which is the point:** `ReplayDedup.php:38-53` and `UpdateDispatcher.php:404-421` both carry an explicit, reasoned, dated comment for their event-path skip. `EchoEliminator` carries **none** — its guard is skipped on one path by accident, not by decision, and the reason is nowhere written down. This is the third instance of the same shape.

**Minimal fix:** in `EchoEliminator::__invoke`, when `$update->source === 'event'` and the array carries no ids, fall back to the send registry keyed off the mirrored model's `random_id`/`msg_id` child columns before concluding "not an echo" — or, minimally and honestly, add the missing skip comment + a `logger->debug` so the blind spot is documented rather than silent. Flagging that the *full* fix may want `Update::fromMirror` to copy the two ids into the identity row (a 2-line change at `Update.php:120-129`) — that keeps the substrate's one identity contract intact.

**Falsifiable test:** new `tests/Handler/EchoEliminatorEventPathTest.php` — record a send, dispatch the bus frame (assert handler not called), dispatch `Update::fromMirror` for the same stored row (assert handler not called). Second assertion fails today.

---

## (b) PER-GUARD VERDICT TABLE

| Guard | Path | Real key / condition | Real scope | Verdict |
|---|---|---|---|---|
| `UpdateDispatcher` forward guard, **event** (`UpdateDispatcher.php:433-441`) | event | `m:{acct}:{class}#getKey():sha1(attrs)`. For `TfUpdate` getKey()==`account_id` **and** attrs are `{acct,0,0,ctor}` → per-account+constructor constant | per-PROCESS (singleton, provider `:146`), cap 1024 FIFO | **BROKEN — mass-drop. Executed proof.** Same defect class as 1ee8738d, one level deeper |
| `UpdateDispatcher` forward guard, **event** | event, `TfMessage` | `(account_id, id)` + attrs hash → genuinely per-message | per-process | **OK** (executed) |
| `UpdateDispatcher` forward guard, **event**, legitimate EDIT | event | attrs hash differs → still forwarded | per-process | **OK by intent** — but vacuous for `TfUpdate`, whose attrs never carry payload |
| `UpdateDispatcher` forward guard, **model-less event** | event | falls to `:443` → `u:updateId()` over the `['_'=>ctor]` row → per-account+ctor constant | per-process | **LATENT mass-drop.** Currently unreachable (see ruled out) but the code shape re-arms the exact1ee8738d bug; a `$update->array === []`-vs-`source` guard here would reopen it |
| `UpdateDispatcher` forward guard, **bus** (`:443-449`) | bus | `u:sha1(account \0 ts \0 json)`. `HandlerSink:24` passes `ts=null`; content hash still separates distinct payloads | per-process, cap 1024 FIFO | **OK on identity**; scope weakened by Goal 2 |
| `FORWARD_CAP` FIFO eviction (`:464-470`) | both | `array_key_first` = oldest inserted; correct | bounded at 1024 | **Mechanically CORRECT but DEAD** in practice — `ReplayDedup` kills re-sends above it (executed, `n=1025` not 1026) |
| `ReplayDedup` (`:51-67`) | event | skipped by `source === 'event'` | n/a | **OK** — reason written down (`:38-50`) and still true |
| `ReplayDedup` | bus | `KEY:{acct}:{updateId()}`, **no TTL in `InMemoryCache`** | **PROCESS-LIFETIME, unbounded growth** | **BROKEN — "time-bounded" is false. Executed proof** |
| `EchoEliminator` | bus | `sends:{acct}:{random_id|msg_id}` from the frame array | PSR-16, ttl 3600, genuinely time-bounded when bound | **OK** (executed: fired=0) |
| `EchoEliminator` | event | array is `['_'=>ctor]` only → both ids `''` → **guard never fires** | per-process, no-op | **BROKEN — inert. Executed proof** |
| `EchoEliminator` registry | both | `remember()` only called from `Teleframe::send()` (`:369`) and `AppRuntime:416`; the dispatcher's own instance never writes | PSR-16 (Redis in prod) → survives restarts; `InMemoryCache` default → per-process | **Acceptable by design**, but see Goal 2 for the default's TTL |
| `HandlerMatcher` first-match + priority | both | `usort($b->priority <=> $a->priority)` — PHP 8 stable sort | per-call re-sort, `all()` called on every `dispatch()` | **Ordering stable — verified.** But no specificity precedence: an `onMessage()`/`*` registered first swallows every later exact+prefix route (executed: `match('updateXyz') => catchall`) |
| `HandlerMatcher` `%s` | both | `sscanf`, `$matched > 0` | per-call | **OK** (executed: `/start 42`→`"42"`, `/start`→`null`) |
| `HandlerRegistry::instance()` | both | static, one table per process; docblock at `:16-19` says so explicitly | per-process | **OK — docblock matches reality** |
| `Pipeline` onion unwind | both | `array_reverse` + closure fold | per-dispatch | **Not a defect** — a throw skips upstream post-`$next` code (executed: `L1-in > L2-in > caught:boom`, no `L1-out`). Standard Koa semantics; docblock never promises unwind |
| `Update::updateId()` | bus | `sha1(acct \0 ts \0 json)`, JSON_THROW_ON_ERROR | pure fn | **OK**; `forwardKey:446` correctly catches `JsonException` → serialization fallback |
| `Update::fromMirror` reachability | event | `['_'=>ctor]` from the `constructor` column; legacy `Tl*` → `[]` | per-frame | **OK — the2026-09-26 fix is sound** |
| Zero-regex rule | `src/Teleframe/Handler/**`, `Testing/**` | — | — | **CLEAN** — `grep -rn "preg_"` returns nothing |

---

## (c) RULED OUT (with evidence)

1. **"Model-less event fallback re-arms the mass-drop."** `Update::fromMirror` **always** sets `$model` (`Update.php:128`), and `MenuRouter::frame()` is the only other `new Update(...)` on an event frame — it drops the model, but `MenuRouter::dispatch:50-54` returns `null` first because the event array carries no `callback_query`. Unreachable today. Latent only: the shape is one refactor away from re-arming 1ee8738d.
2. **`Pipeline` doesn't unwind on throw.** Executed: upstream layers' post-`$next` code is skipped. Correct Koa semantics; no layer here has post-`$next` work.
3. **`HandlerMatcher` priority ordering is unstable.** Executed: `usort` is stable in PHP 8; `prio10` wins over two `prio0`. Ordering contract holds. (Separately: no *specificity* precedence — see table.)
4. **`FORWARD_CAP` eviction miscounts / forgets wrongly.** Executed at 1024 and 1025: `array_key_first` is the true oldest, eviction triggers exactly at the 1025th insert. Mechanically correct.
5. **`updateId()` JSON failure path.** `forwardKey:446` catches `JsonException` and falls back to a serialization hash — correct.
6. **`HandlerRegistry` singleton contract.** Docblock claim and `self::$instance` reality agree; `all()` returns a copy so callers can't mutate the table.
7. **Zero-regex violations** in the substrate: none.

---

## (d)

**NO OTHER GOAL** beyond the three ranked above — within this surface, Goals 1–3 are the complete set of falsifiable defects I could substantiate. Goal 1 is the one that traces to the verbatim and should be picked up next.

One out-of-surface flag, for routing not for me: `UpdateIngestor::writeUpdate` (`src/Teleframe/Ingest/UpdateIngestor.php:532`, called at `:319`) collapses **every** standalone `update*` onto `(account_id, 0, 0)`, and `deleteUpdateChildren` purges the previous occupant's facts. That is a mirror-truth data-loss bug one layer below mine — same root cause, and it needs the Ingest owner. The Goal1 dispatcher fix is independent and should land regardless.

*(All commands ran under `timeout -k 5`; no repo file was created, modified, or committed. Probes live in `/tmp/tf-probe/`. `git status --short` on the tree is clean of my work. Git history read-only; the single referenced commit `1ee8738d` was read, not checked out.)*

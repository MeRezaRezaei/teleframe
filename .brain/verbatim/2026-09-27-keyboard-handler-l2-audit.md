You are an L2 READ-ONLY audit subagent in the PHP package /home/me/Documents/projects/teleframe. You own ONE narrow surface: the KEYBOARD sub-surface of the handler substrate — src/Teleframe/Handler/Keyboard/{CallbackData,KeyboardRegistry,Menu,MenuRouter}.php — and the validity of the SPEC/PLAN/DOCBLOCK CLAIMS made about the handler substrate in docs/superpowers/specs/** and docs/superpowers/plans/** and docs/handlers.md.

HARD RULES (absolute):
- READ-ONLY. Do NOT write/edit/create ANY file. Do NOT git add/commit/push/checkout/stash. Other agents are editing the tree right now.
- Never print a real credential value and never read a `.env` value into your report.
- Every command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT run the full test suite or `composer verify`. No redis, no docker, no background processes. One focused test at most: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (preg_* banned, phpstan enforces). NEVER propose regex there.

QUESTIONS TO ANSWER, each with file:line proof:
1. DEAD CODE: for EVERY public method and every public/static property of CallbackData, KeyboardRegistry, Menu, MenuRouter — grep the ENTIRE repo (src/, tests/, bin/, docs/) for a caller. Produce a table: symbol -> number of production callers -> number of test callers. Anything with ZERO production callers is a DEAD finding; quote the grep you ran.
2. Is KeyboardRouter/MenuRouter actually WIRED into UpdateDispatcher / HandlerMatcher / the pipeline, or is it an orphan surface nothing calls? Prove it with the call sites (or the absence).
3. Is Menu/KeyboardRegistry reachable from a registered handler closure, i.e. can a real host actually get a menu into a reply? Trace the exact API a host would call and whether the surrounding classes (MessageCompiler / EntitiesParser / Update) accept it.
4. DOCBLOCK vs CODE DRIFT: quote 3-5 concrete claims from docs/handlers.md and the handler spec/plan docs that the code does NOT honour (renamed methods, missing params, different semantics, promised behaviour with no implementation). Give doc line + code line for each.
5. STUB-SHAPED: any method whose body is empty, returns a constant, returns null unconditionally, or has a TODO/FIXME/"post-Phase-3"/"not yet" comment. Quote the line.
6. FAKE-GREEN: any test in tests/ that exercises Keyboard/CallbackData on an in-memory double and proves nothing about the real TL encode/decode round trip. Name file + the double it binds.

Return a terse structured report: CRITICAL / FRICTION / DEAD / FAKE-GREEN / NUGGETS. Every claim needs file:line. Mark UNPROVEN where you cannot prove it. Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT.

I'll start by mapping the surface.

Now let me map every caller across the entire repo.

`tgweb/` is a vendored third-party tree — pure noise. Restricting to the four directories the task names.

Key signal: every hit is the 4 files themselves, docs, or tests. Let me nail the per-symbol counts and check the service provider.

All unrelated (`Client::isLive`, `redis->expire`). Now let me find the actual provider and check the container wiring.

Confirmed zero. Now the provider and the big "F5 precedence echo→stage→keyboard→handler" claim.

Two confirmed structural gaps. Now the Pipeline onion and the docs claims.

Now verifying the doc claims: does `BotClient` exist? What's the actual onion composition?

`BotClient::answerCallbackQuery` exists — that claim holds. Now the deeper wiring question: what is `$_` on a real `callback_query` update, and can `on('callback_query', …)` ever match?

Critical thread: a Bot API `callback_query` update has no `_` key. Let me trace what `$_` actually holds on both intake rows.

BotMap is outbound-only. Now the inbound bot webhook — what actually feeds a `callback_query` into the handler substrate?

Major: `TelegramUpdateReceived` has zero listeners. Let me confirm both intake rows and whether any produces `callback_query`.

Now the tests — Q6 fake-green. Let me read the doubles they bind.

The fabricated `_ => 'callback_query'` is the smoking gun. Let me check `PrecedenceTest` and the dispatcher's DI.

Confirmed the landmine. Verifying the test double that papers over it, plus Q3/Q5.

One more: the registry's "higher version unseats" claim has no version comparison. Let me prove it.

Audit complete. Report below.

---

# KEYBOARD SUB-SURFACE AUDIT — `src/Teleframe/Handler/Keyboard/`

**Verdict: the entire 4-file surface (513 LOC) is an orphan. Zero production callers, zero container wiring, and no intake row that can ever produce its documented entry-point constructor.**

## CRITICAL

**C1 — The whole surface is unwired. `grep -rn 'Handler\\Keyboard' src --include=*.php | grep -v src/Teleframe/Handler/Keyboard/` → ZERO hits.**
Not one production file imports the namespace. The provider binds the two classes the router *needs* — `HandlerRegistry` at `src/Laravel/Providers/TeleframeServiceProvider.php:123`, `UpdateDispatcher` at `:145` — but binds **neither** `KeyboardRegistry` nor `MenuRouter`. `src/Teleframe/Handler/Middleware/` contains only `EchoEliminator.php` and `ReplayDedup.php`; there is no keyboard middleware, so the "keyboard" onion slot does not exist.

**C2 — The documented entry point cannot work in a real Laravel app. It fatals.**
`docs/keyboards.md:107` and `src/Teleframe/Handler/Keyboard/MenuRouter.php:15` both instruct:
`$handlers->on('callback_query', fn (Update $u, MenuRouter $router) => $router->dispatch($u));`
`MenuRouter::__construct` takes `string $secret` (`MenuRouter.php:43`) — **not autowirable**. So `container->has(MenuRouter::class)` is false, and `UpdateDispatcher::invoke` falls through:
- `:215` `has($name)` → false
- `:225` `isBuiltinParameter` → false (`final class`, not builtin)
- `:234` `$name === null` → false
- `:240` **`$args[] = $update;`** → an `Update` is passed into a `MenuRouter`-typed parameter
- `:243` `$handler(...$args)` → `TypeError`, caught at `:138`, rethrown at `:158`

Tests never see this because they hand-register the binding: `tests/Handler/Keyboard/InjectionTest.php:54`, `MenuRouterTest.php:49`, `tests/Stage/PrecedenceTest.php:115` all call `$container->set(MenuRouter::class, …)`. `tests/Support/ArrayContainer.php:36-39` implements `has()` as `array_key_exists` — the tests assert against a binding that production does not have.

**C3 — No intake row can ever produce `$_ = 'callback_query'`. The entry point is unreachable by construction.**
`Update::constructor()` reads `$this->array['_']` (`src/Teleframe/Handler/Update.php:32`). Both intake rows are TL-only:
- event row: `Update::fromMirror` builds `['_'=>$constructor]` from the mirror's `constructor` column (`Update.php:120-123`) — a raw TL constructor, never a Bot API key
- bus row: `HandlerSink::handle` → `Update::fromBus` (`src/Teleframe/Handler/HandlerSink.php:24`), fed by `IngestConsumer`'s `onRouted` MTProto seam (`DaemonCommand.php:922-925`)

Every `_` producer in `src/` is a TL constructor: `updateNewMessage`, `updateNewEncryptedMessage` (`UpdatePollerService.php:525,531`), `messages.messages` (`TeleframeServiceProvider.php:331`), `codeSettings`/`inputCheckPasswordSRP` (`TeleframeAuthService.php:156,398`), `rpc_error` (`ReadOnlyVaultDispatch.php:172`).

**C4 — The only Bot API inbound path terminates in a void.**
`TelegramWebhookController::__invoke` dispatches `TelegramUpdateReceived` (`src/Laravel/Http/Controllers/TelegramWebhookController.php:45`). **That event has zero listeners** — `grep -rn 'TelegramUpdateReceived' src` returns only its own definition, `EventDispatcherSink.php:33` (a producer), and the controller. Its `dispatch()` also swallows every `Throwable` in an empty `catch (\Throwable) {}` (`src/Laravel/Events/TelegramUpdateReceived.php:38-42`). So a real `callback_query` arriving at the webhook is silently dropped before it can ever reach the handler substrate.

**C5 — Rotation is a no-op guard: a stale re-register RESURRECTS the expired menu and kills the live one.**
`KeyboardRegistry::register` (`KeyboardRegistry.php:26-36`) has **no version comparison**. Docblock `:14-16` and `docs/keyboards.md:82-83` both claim "registering a higher version … unseats the previous". Proven:

```
after register v1              : isLive(v1)=true  isLive(v2)=false
after register v2              : isLive(v1)=false isLive(v2)=true
after RE-register v1 (stale)   : isLive(v1)=true  isLive(v2)=false   <-- expiry undone
```

An expired menu becomes live again and the current one dies. In a multi-node deploy where nodes register menus at different times, this is order-dependent and non-deterministic.

## FRICTION

**F1 — `docs/handlers.md` (484 lines) contains ZERO keyboard/callback mentions.** The keyboard bridge is documented only in the orphaned `docs/keyboards.md`.

**F2 — "F5 precedence echo→stage→keyboard→handler slotted in the onion" is false.** `docs/superpowers/specs/2026-09-07-teleframe-unification-design.md:3` (Phase 5e) claims this is COMPLETE. The onion is `[EchoEliminator, ReplayDedup, ...$middleware]` (`UpdateDispatcher.php:97`) — no keyboard slot exists. `Pipeline::then` (`Pipeline.php:27-36`) is a generic folder; `PrecedenceTest.php:138` gets "stage sits between echo and keyboard" only by handler-registration order, not by a slot. `echo→stage` holds; `keyboard→handler` is caller discipline, not framework guarantee.

**F3 — "9-char keyId" is wrong for version ≥ 16.** `docs/keyboards.md:32` and spec `:24` both say 9 chars. `Menu::keyId()` is `substr($id,0,8) . dechex($this->version)` (`Menu.php:103`) and `version` permits 1..255 (`Menu.php:31-32`). Verified: `dechex(16)='10'` → **10-char** keyId. Costs an extra byte against the 64-byte budget (`CallbackData.php:63`).

**F4 — No same-message replay protection.** `CallbackData.php:10-11` calls the codec "replay-scoped", and the injection tables (`docs/keyboards.md:138-143`, spec `:98-103`) list replay only as *cross-message*. Nothing prevents a double-tap or a scripted re-fire of the **same** token on the **same** message+chat — the MAC recomputes identically and it routes again. There is no nonce and no one-shot consumption anywhere in the surface. For a menu whose buttons are "Buy" / "Confirm", that is a real double-charge surface. (UNPROVEN as an exploitable business flow — depends on host handlers — but the gap is unlisted and the docblock overstates.)

**F5 — Inline-mode callbacks always expire.** `MenuRouter.php:60-63` reads only `$callback['message'][...]`. A callback on an inline message carries `inline_message_id` and **no** `message` key, so `$msgId` and `$chatId` are both `null` and both `decode()` passes (`:107`, `:112`) recompute against empty bindings → null → expire (`:67`). No test covers this shape.

**F6 — `docs/keyboards.md:69-72` send example uses an undeclared `$client`.** The claim that `render()` emits "the exact Bot API `InlineKeyboardMarkup` array the send engine accepts under `reply_markup`" is *partly* true: `BotClient::sendMessage(int|string $chatId, string $text, array $options = [])` (`src/Bot/Services/BotClient.php:112`) forwards options verbatim, and `MessagePlanValidator::REPLY_MARKUP_KEYS` accepts `inline_keyboard` (`src/Teleframe/Message/MessagePlanValidator.php:33`). But the doc's `$client` is never bound in that flow, and no test ever pushes a `Menu::render()` output through `sendMessage`.

## DEAD — caller table

`grep -rn -- '<symbol>' src --include=*.php | grep -v src/Teleframe/Handler/Keyboard/ | grep -v src/Schema/Generated` for PROD; `grep -rn -- '<symbol>' tests --include=*.php` for TESTS.

| Symbol | Prod | Tests | Note |
|---|---|---|---|
| `CallbackData::encode` | **0** | 15 | only caller is `Menu.php:126` (internal) |
| `CallbackData::decode` | **0** | 24 | only caller is `MenuRouter.php:107,112` (internal) |
| `CallbackData::FORMAT` | **0** | **0** | fully dead |
| `CallbackData::MAX_BYTES` | **0** | **0** | fully dead — the 64B budget is never asserted in a test |
| `KeyboardRegistry` (type) | **0** | 17 | |
| `KeyboardRegistry::isLive` | **0** | 6 | no production liveness consumer |
| `KeyboardRegistry::routeOf` | **0** | 6 | only caller is `MenuRouter.php:76` (internal) |
| `KeyboardRegistry::all` | **0** | 3 | introspection, never used |
| `KeyboardRegistry::count` | **0** | 3 | introspection, never used |
| `Menu::button` | **0** | 25 | |
| `new Menu(` | **0** | 27 | |
| `Menu::buttonAt` | **0** | 3 | only caller is `KeyboardRegistry.php:54` (internal) |
| `Menu::id()` | **0** | 27 | only caller is `Menu::keyId()` (internal) |
| `Menu::version()` | **0** | 2 | **fully dead** — `version` is a public readonly prop; the getter is never called |
| `Menu::keyId()` | **0** | 15 | internal only |
| `Menu::render()` | **0** | 23 | **no production caller, no test through a real send** |
| `MenuRouter` (type) | **0** | 20 | |
| `MenuRouter::dispatch` | **0** | 5 | only reachable via the C2/C3 broken entry point |
| `MenuRouter::expire` | **0** | 3 | public "for reuse" per `:86` — no reuser exists |
| `MenuRouter::EXPIRED_TEXT` | **0** | 5 | |

**Dead even in tests:** `CallbackData::FORMAT`, `CallbackData::MAX_BYTES`, `Menu::version()`. The spec claims `MAX_BYTES` is the enforced hard constraint (spec `:38`); nothing asserts it.

## FAKE-GREEN

**FG1 — The gate test fabricates a constructor no production code emits.** `tests/Handler/Keyboard/InjectionTest.php:160-167`:
```php
return Update::fromBus([
    '_' => 'callback_query',
    'callback_query' => [ 'id' => 'cq-1', 'data' => $data, 'message' => [...] ],
], 1);
```
Identical fabrication at `tests/Handler/Keyboard/MenuRouterTest.php:128-137` and `tests/Stage/PrecedenceTest.php:90-100`. Per C3, `_` is never `callback_query` on any real path. `docs/keyboards.md:145` calls this file "the gate".

**FG2 — The gate bypasses the very wiring it claims to test.** `InjectionTest.php:58` and `PrecedenceTest.php:74` register `on('callback_query', …)`, but every `InjectionTest` assertion calls `$this->router->dispatch(...)` **directly** (`:77, 94, 111, 127, 138`), so the `on('callback_query')` handler is **never invoked by any test**. (Only `PrecedenceTest.php:130` drives it, through `FakeDispatcher` — a fixture runner, not a transport.)

**FG3 — The double supplies the binding production lacks.** `tests/Support/ArrayContainer.php:36-39` `has()` = `array_key_exists` over a hand-populated array; `InjectionTest.php:54` populates it. Laravel's `has()` on an unbound class is false → C2. The suite is green (verified: `OK (5 tests, 19 assertions)`) while the production path fatals.

**FG4 — Nothing exercises a real transport round trip.** No test passes `Menu::render()` output to `BotClient::sendMessage` (`src/Bot/Services/BotClient.php:112`) or `Core\Types\InlineKeyboard`; no test touches the `MessagePlanValidator` `reply_markup` path (`MessagePlanValidator.php:33`) with a `Menu`. Every assertion is encode→decode inside the same process with the same in-memory secret.

## NUGGETS

- `MenuRouter.php:126` sets `$array['keyboard_arg'] = $arg`. **Nothing ever reads `keyboard_arg`** — `grep -rn keyboard_arg src` returns only that line. Dead frame key.
- `Menu::$rows` is `public readonly` and tests rebuild menus via `new Menu($menu->rows, version: 2)` (`MenuRouterTest.php:84`) — the internals are load-bearing for the rotation test.
- `Menu::button()` drops `arg=''` (`Menu.php:42`), and `render()` reads `$button['arg'] ?? ''` (`:129`) — consistent, no empty

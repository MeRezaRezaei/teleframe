You are one of four parallel lanes in the git repository /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw-MTProto Telegram package). Read AGENTS.md first — it is the operating contract. Other lanes are editing OTHER files right now; touch ONLY the one file named below. DO NOT COMMIT, DO NOT PUSH. Never run the full suite (`composer verify` / bare `vendor/bin/phpunit` are FORBIDDEN). Every command needs `timeout -k 5 <secs>`. When you run the host gate, ALWAYS give it a private TMPDIR (`TMPDIR=/tmp/lane-v16 timeout -k 5 900 php bin/prove-host-install.php`) because three other lanes are running it at the same time and it collides on a shared temp dir.

# YOUR LANE: V1.6 — a bot or user app that RESPONDS to updates

## THE OPERATOR'S OWN WORDS (the spec; quote it in your file's header)
From `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`:
> "also we need a way to make bot and user apps that are going to respond to some updates and or schedule telegram calls they do and so on. consider something like this if i want to connect my ai to read my telegram messages and answer them i should be able to or saying something in chats triggers our bots and things that lets me make effective bots using the power we have here with data models database observers redis hot reload and whatever we did for this project until now in fact it's a core package that is going to let me make programs of telegram using it it supposed to have this concern to handle the telegram part for me and just give me a facade in codes to call for what I want from it."

The load-bearing sentence is **"saying something in chats triggers our bots"** — a message arriving must actually reach a registered handler and run, from a host install. That is what your section proves.

## THE CONTRACT — read it exactly or your section will be ignored
Create ONE file: `/home/codeh/Documents/projects/teleframe/bin/prove-v1/v16-bot-user-apps.php`

It is `require`d INSIDE a probe script running in a freshly-created Laravel host, and must return exactly:

```php
return [
    'V1.6 bot-user-apps' => [
        'some-check-name' => mustBeTrue(static fn (): bool => /* … */ true, 'a sentence naming what was proven'),
        'another'         => mustThrow(static fn () => /* … */, 'a sentence naming what refused and why that is correct'),
        'informational'   => 'any plain string — informational keys are skipped by the verdict walker',
    ],
];
```

Available inside your file, already defined in the probe scope — do NOT redeclare them:
- `mustBeTrue(callable $fn, string $what): array` — `ok=true` when `$fn()` returns exactly `true`; otherwise records "answered FALSE" or the thrown error. It NEVER throws.
- `mustThrow(callable $fn, string $what): array`
- `$root` — the host app root. The package is installed into the host as a path repository at `$root.'/vendor/merezarezaei/teleframe'`.
- Laravel is booted; facades, config(), the container, Schema and Eloquent are available.

The verdict walker fails the whole gate if ANY key whose value is an array containing `ok` is not `ok === true`.

## WHAT "ENTERING THE CAPABILITY" MEANS HERE
This is the substrate the other three lanes sit on: `src/Teleframe/Handler/`, `src/Teleframe/App/`, `src/Teleframe/BotMap/`, `src/Laravel/Handlers/` (if it exists), `HandlerRegistry`, `HandlerMatcher`, `Pipeline`, `UpdateDispatcher`, and the recording dispatcher in `src/Teleframe/Testing/`. It is all built and tested (`tests/Handler/`, `tests/App/`, `tests/BotMap/`). **The current proof stops at the first refusal and never enters the body.**

Prove, from the host:
1. **A handler a host registers actually resolves and RUNS.** Register a handler the way a host would — through the shipped public registration face, not by reaching into internals — then feed it a real inbound update and assert the handler's side effect happened. Assert a VALUE (a recorded call, a row, a captured send), not that a method exists.
2. **The matcher discriminates.** Register two handlers with different matchers, send one update, and assert only the right one ran. This is the "saying something in chats triggers OUR bots" claim in its discriminating form.
3. **A user-scope app and a bot-scope app both work** — the operator said "bot and user apps". Prove both, not just the bot.
4. **The AI-adjacent shape the operator described**: "connect my ai to read my telegram messages and answer them". Whatever the package offers for reading an inbound message and sending a reply (the `Message` layer: `MessageFactory`/`MessageCompiler`/`EntityParser`, and the `Teleframe` facade), assert a real inbound message can be read into text and that a reply can be sent back through a recording transport. Assert the TEXT, because that is the whole point of "read … and answer".
5. **Hot reload / observers**, only if the host can reach them without a running Redis. If Redis is not available in the host, say so in the `$what` and assert the CURRENT truth rather than skipping silently. Do not pretend a Redis-backed behaviour passed when Redis is absent.

Use shipped fakes from `tests/` and `src/Teleframe/Testing/` (the faked-transport dispatcher is `src/Teleframe/Testing/FakeDispatcher.php`). They are published, so loadable as `$root.'/vendor/merezarezaei/teleframe/tests/...'` or via the package namespace. Bind with `$this->app->instance(...)` exactly as `tests/Handler/` or `tests/BotMap/` do — copy the binding, do not invent one.

## RULES
- Every check's `$what` string must name WHAT WAS PROVEN, in a sentence, so a failure line reads without opening the file.
- The file's header comment must quote the operator's line above and say what part of it this section proves.
- Do NOT weaken or delete an existing check in `bin/prove-host-install.php`. Do NOT edit any other file.
- If a claim cannot be proven because the code genuinely cannot do it, do NOT fake it and do NOT delete the check: keep a check that asserts the CURRENT truth with a `$what` that says plainly what is missing. A gate that reports honestly beats a green one.

## VERIFY BEFORE YOU RETURN
`TMPDIR=/tmp/lane-v16 timeout -k 5 900 php bin/prove-host-install.php` must show `V1.6 bot-user-apps` with ✓ and every sub-check passing. Paste that line. If a sub-check is ✗, paste the reason and FIX THE PROBE or report honestly — do not delete the check to get green.

# RETURN
The full file content, the pasted gate output showing your section green, and a short statement mapping each of the operator's claims to the check that proves it, naming any you could not prove and why.

I'll start by reading the operating contract and understanding the existing structure.

Now I have the full picture. Writing the probe file.

Now fix the FakeDispatcher check (`count($v16Fake)` on a non-Countable, and the `sent` snapshot taken before `send()`):

Now re-verify the break that used to fatal now reports as a red check instead:

My section is green in the real host; V1.2/V1.3 (other lanes) are the reds. Let me capture the full per-sub-check evidence from a kept real host:

Found the real cause: the host's PSR-16 cache is a **persistent `DatabaseStore`**, so my re-run of the probe inside the same kept host replay-dropped every frame. Fixing it properly with a run-scoped field rather than masking the host's cache:

Both red and green observed in the real host. Now the final full gate run:

Now the final per-sub-check listing and a break test of the tightened `runCall` check, both in the kept real host:

Memory service is down (connection refused) — the findings are in the return message instead.

---

## The file

`bin/prove-v1/v16-bot-user-apps.php` — 836 lines, one new file, nothing else touched. `git status --porcelain` = `?? bin/prove-v1/`. No commit, no push.

The full content is what I wrote and verified; its header quotes the operator's line whole and maps it clause by clause. Structure:

- **Setup** — re-seats the process-global handler table (`HandlerRegistry::reset()` + `forgetInstance`, the pattern from `tests/Handler/TeleframeFacadeTest.php`), binds `teleclient.app.transport` with `app()->instance()` (the way `tests/App/AppHotReloadReseatTest.php` seats `SCHEDULES_KEY` and the V1.5 section seats `PassportSupport::WIRE_KEY`), loads `tests/Support/FakeUserScope` + `tests/BotMap/Support/RecordingBotClient` **by path** (`autoload-dev` is not installed in a host), and roots the Message layer at host paths so it never writes into the package tree.
- **The real intake seam** — `new HandlerSink(app(UpdateDispatcher::class))`, verbatim from `DaemonCommand::handlerSink()`.
- **One guard** around the whole body, so a regression here is one red line instead of a fatal that eats the other three sections.

## Gate output

```
  ✓ V1.6 a bot or user app responds to an update from the host install: a registered handler actually resolves and runs
RESULT: PASS — the package installs and boots in a fresh Laravel host.
```

The walker only prints failures, so I also ran the file standalone inside a kept real host to prove **every** sub-check, not just the section line — 23/23 `PASS`, `sub-checks failing: 0`.

## Gates observed red, then restored (all inside the real host)

| break | went red |
|---|---|
| reply template stops carrying the inbound text | `inbound-message-read-into-text`, `user-app-answered-with-that-text` |
| bot app's `AppCall` renamed off `sendMessage` | `scheduled-call-runs-through-the-bot-transport` |
| user app stops calling `read()` | `user-app-read-the-conversation` |
| hot app's trigger names a constructor nothing delivers | `hot-registration-…`, `redis-current-truth` |
| the "bot" app declared with `AppMode::User` | `section-ran-without-error` + 6, naming the exact `AppException` |
| handler's container bindings removed | `class-handler-resolved-from-container`, `matcher-runs-only-…` |
| typing handler becomes a higher-priority `*` catch-all | `matcher-runs-only-…`, `second-constructor-…` |

Two findings came out of this and are fixed *in the probe*, with the measurement recorded in its comments:

1. **A host's PSR-16 cache is `Illuminate\Cache\DatabaseStore`** (the host's own sqlite), so `ReplayDedup` persists across processes. Re-running the probe in the same host replay-dropped 11 of 23 checks while the first run was green. Fixed with a per-run nonce in the payload — **not** by masking the host's cache.
2. **`MessageCompiler` caches the compiled plan, not the template** — a broken template stayed green on a repeat run. Fixed with the shipped `MessageCompiler::forget()` before resolving.

## Operator's claims → the check that proves them

| Claim | Check | Value asserted |
|---|---|---|
| "saying something in chats triggers our bots" | `closure-handler-ran`, `class-handler-resolved-from-container` | handler registered through `TF::on()` recorded `['channel-post', 9001]`; a **class-name** handler was resolved from the host container and recorded `['scheduled-post', 9001, 'scheduled-for-later']` |
| …in its discriminating form | `matcher-runs-only-the-matching-handler`, `second-constructor-runs-its-own-handler`, `unregistered-constructor-runs-nothing` | snapshots: only `['delete']` ran for the delete frame; only `['typing']` for the typing frame; an unregistered constructor changed nothing |
| "bot **and** user apps" | `user-app-fired-on-the-real-constructor`, `bot-app-fired-and-took-over-its-constructor` | both fired; the bot app outranked the plain host handler on the same constructor |
| "read my telegram messages" | `user-app-read-the-conversation` | the recorded `messages.getHistory` carries the message's own peer array and `limit: 20` |
| "and answer them" | `user-app-answered-with-that-text` | `messages.sendMessage` params carry `message === 'you said: ping'` |
| the Message layer | `inbound-message-read-into-text`, `message-entities-compiled`, `bot-app-answer-carried-the-entity` | plan text exact; `messageEntityBold` offset 0 length 9; entity present in the recorded Bot API params |
| "schedule telegram calls they do" | `scheduled-call-previewed-onto-the-seam`, `scheduled-call-runs-through-the-bot-transport`, `mode-mismatched-call-refused` | `installCalls()` → `app-call-v16-bot-echo-status-ping-<digest>` / `skipped (null schedule driver)`; `runCall()` made exactly **one** new call, `sendMessage {chat_id:'@ops', text:'v16-bot-echo alive'}` |
| "redis hot reload" | `hot-registration-served-by-the-live-dispatcher`, `redis-current-truth` | app declared after the dispatcher existed ran on that **same object id**, no restart; Redis probed — this host answers `RedisException: NOAUTH`, so the `$what` states plainly that the bus reload channel and daemon reseat listener are **not** proven and not claimed |
| honest refusals | `bot-mode-cannot-read-history`, `bot-mode-read-refusal-is-actionable` | Bot API refuses `read()` and names `use mode user` |

**Could not prove:** anything downstream of a live DC — no real account, session string, token, auth key, socket or HTTP request; `read()`/`answer()`/`runCall()` run the shipped code with only the transport replaced. And the Redis-backed half of hot reload: the host has no usable Redis (`NOAUTH`), so the check asserts the current truth and says so rather than claiming it. Both are also printed as informational keys (`not-reached`, `cache-seam`).

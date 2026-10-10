# Notify: the MTProto user-scope sender and real rate-limit enforcement — spec (2026-09-27)

## The gap

`docs/verbatim-goals.md` scores deliverable **V1.1** (the notification/logger
core) at **93/100** and names the two things holding it back, both recorded
as "wave-3 items … NOT part of the done-terms" in the Cycle 10 entry:

> *"the MTProto user-scope sender and rate-limit enforcement are wave-3
> items"*

Both are named by the owner's own words in
`docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-36`:

- the sender scope — *"it can happen inside a channel using a bot **or inside
  bot session or inside a supergroup managing by the bot**"*: only the bot
  half shipped;
- and the reason the rate limit is not a nice-to-have — *"it can notify if
  something did not come into a log channel as a result of failures since if
  a database backup did not come it means something is breaking so the
  temporal schedule can be used to notify in case the update related to
  backup did not come in time."* A **backup** notification that is rate
  limited into the ground and dropped is the one failure this module exists
  to prevent, so the enforcement is the load-bearing half.

### What the code actually did before this slice

1. **The send process dialled a bot, full stop.** `NotificationSender`
   type-hinted `BotClient` and wrapped it in
   `Store\ResilientCall`. There was no seam for a user account at all, so
   "the process of sending won't change" (the verbatim) was true only in the
   sense that there was only one process.
2. **The rate limit was counted, and in two of three shapes not even
   counted.** `ResilientCall` catches exactly one exception type:
   `Core\Exceptions\Rpc\FloodWaitException`. The two shapes the notify path
   actually meets were not that type:
   - **Bot API 429.** `BotClient::call()` raises a plain `TelegramException`
     (`"Telegram Bot API [429]: Too Many Requests: retry after 30"`, code
     429) — see `src/Bot/Services/BotClient.php:84-88`. Not a
     `FloodWaitException`, so it flew straight through the wrapper and out
     of the send. Every bot-side rate limit was unhandled.
   - **`SLOWMODE_WAIT_x`.** `RpcExceptionResolver` has no typed case for it
     (`RpcExceptionResolver.php:95-127`), so it arrives as a generic
     `RpcErrorException` carrying the raw wire message — also unhandled.
3. And even on the one shape it did catch, the outcome was invisible: the
   wait was a bare `sleep()` and nothing recorded that a send cost 30
   seconds. *Logged and ignored is not enforcement; logged and never
   noticed is not even that.*

## What ships

Six new classes, all in `MeRezaRezaei\Teleframe\Notify`, plus two edited
files. Nothing outside `src/Teleframe/Notify/` is touched — in particular
`src/Laravel/NotifyServiceProvider.php` is NOT edited, and does not need to
be (see "Wiring").

| File | Role |
| --- | --- |
| `NotificationTransportContract.php` | The one seam: Bot-API-shaped `call(string, array): array` + a log-safe `describe()`. |
| `BotApiTransport.php` | The shipped default, a thin adapter over `BotClient`. No translation, no interception. |
| `UserScopeTransport.php` | **The MTProto user-scope sender.** Lazy scope, peer seam, uploader seam, loud refusals. |
| `RateLimitPolicy.php` | **The enforcement engine.** Reads the demanded wait, sleeps it, caps it, defers it, records it. |
| `RateLimitOutcome.php` | The immutable record: attempts, waits, waited seconds, cap, deferred, known/unknown. |
| `SendReceipt.php` | Send result + the rate-limit record, so the cost of a send is readable after the fact. |

Edited: `NotificationSender` (transport seam + policy + `sendWithReceipt()`)
and `NotifyService` (one receipt-aware block in `handle()`).

## The sender: design in three lines

1. **Lazy, injected, memoized, loud.** The account scope arrives as a
   `callable(): object` and is resolved on the FIRST send — never at
   construction — then memoized. Unconfigured is a `NotifyException` at
   first use, never a silent no-op. This is the exact posture of
   `Control\RelayTerminal` and `Store\Backup\PeerMembership`.
2. **Translation lives in the transport, not in a second send process.** The
   contract carries Bot-API method names and params (`sendMessage`,
   `chat_id`, `text`, `message_thread_id`); `UserScopeTransport` maps them to
   `messages.sendMessage` (`peer`, `message`, `reply_to_msg_id`,
   `entities`). One `NotificationSender`, one plan build, one capability
   gate, one rate-limit policy, two transports.
3. **Two MTProto facts are seams because they cannot be invented.** A peer
   needs an `access_hash` no local call can produce → `peerResolver`, and a
   file needs `upload.saveFilePart` → `uploader`. Both refused loudly when
   absent, because the alternative is a caption without its report, or a
   send to a guessed peer.

## The rate limit: design in three lines

1. **Read the number Telegram sent, from all three shapes** — typed
   `FloodWaitException`, wire `SLOWMODE_WAIT_x` / `FLOOD_WAIT_x` /
   `FLOOD_PREMIUM_WAIT_x` (sscanf + digit-strict tail, the same zero-regex
   parse `RpcExceptionResolver` uses), and Bot API 429's `retry after N`.
2. **Honour it inside the cap (sleep the exact demanded seconds, retry,
   bounded attempts), defer it loudly outside the cap** — a queue consumer
   must not sleep for hours inside one send, so the demanded seconds go
   into the thrown `NotifyException` and the queue/operator owns the wait.
   An unreadable wait is still enforced: a bounded
   `unknownWaitSeconds` fallback, recorded as `known_wait = false`.
3. **Make it visible.** `sendWithReceipt()` → `SendReceipt` carries the
   `RateLimitOutcome`; `lastRateLimit()` answers even when the send threw
   (the deferred case, which has no receipt); `NotifyService::handle()`
   logs the honoured wait at `notice` with the topic, and the demanded
   seconds at `error` on the deferred throw.

### Signature changes (documented, no provider edit required)

```php
final class NotificationSender
{
    public function __construct(
        MessageCompiler $compiler,
        ?BotClient $bot = null,                 // was required; now optional
        ?LoggerInterface $logger = null,
        int $maxWaitSeconds = 120,              // was $maxFloodWaitSeconds
        int $maxAttempts = 3,
        ?callable $sleep = null,
        ?NotificationTransportContract $transport = null,   // NEW
    );

    public function send(...): array;                       // unchanged
    public function sendWithReceipt(...): SendReceipt;      // NEW
    public function lastRateLimit(): ?RateLimitOutcome;     // NEW
    public function transportName(): string;                // NEW
}
```

Every in-repo caller passes exactly the first two arguments, so nothing
existing needed editing. `$maxFloodWaitSeconds` → `$maxWaitSeconds` is a
rename of a positional int that no caller in the tree passes; the concept
widened (it now covers 429 and slowmode, not only the MTProto-typed flood),
so the old name would have been a lie.

### Wiring: why `src/Laravel/` needed no edit

`NotifyServiceProvider` autowires `NotificationSender`. The new parameter is
nullable and unbound by default, and `Container::resolveClass()` returns a
parameter's default when the class is not bound
(`Container.php:1351-1357`) — so today the provider keeps producing the Bot
API sender. A host that wants the user-account path binds the interface and
is picked up with no provider change:

```php
$this->app->bind(NotificationTransportContract::class, fn ($app) =>
    new UserScopeTransport(
        scopeResolver: fn () => $app->make(TeleframeClient::class)->user(),
        peerResolver:  fn (int|string $chat) => /* your entity cache */ InputPeer::channel($id, $hash),
    ));
```

A sender built with neither a bot nor a transport is constructible and
refuses on first send (`transportName()` answers `none`).

## The env-shaped-test rule, applied

GitLab pipelines #203/#204 (commits `ee21e334`, `97413884`) proved that a
test which lets the ENVIRONMENT pick its branch is a rumour: the Temporal
provider tests passed locally and failed in CI because the CI image has no
`ext-grpc`. Nothing in this slice needs an extension, a network, a
credential or a clock, and nothing reads one:

- the **waiter** is an injected `callable(int): void` that RECORDS the
  seconds; no test ever sleeps (a 7200s `FLOOD_WAIT` is asserted in
  microseconds);
- the **transport** is a recording double (`tests/Notify/FakeUserScope.php`,
  and an anonymous `BotClient` subclass for the 429 arm) — no socket, no
  session string, no `api_id`/`api_hash`, no `test-token` beyond the
  existing `FakeBotClient` convention;
- the **rate-limit errors** are CONSTRUCTED (`new FloodWaitException(45,
  'FLOOD_WAIT_45', 420)`, a real `TelegramException` carrying the Bot API's
  own 429 wording), not captured from a live run;
- the **classification** (`isRateLimit()` / `demandedWait()`) is a pure
  static table asserted directly, including the digit-strict rejections
  (`FLOOD_WAIT_-5`, `FLOOD_WAIT_ 5`, `FLOOD_WAIT_`) that `sscanf`'s `%d`
  alone would have read as a number to sleep.

Every branch is asserted on both sides — a known wait, an unreadable wait, a
wait over the cap, attempts exhausted, a non-rate-limit failure, a DC
migration with and without a rebuild factory — because a branch asserted on
only one machine is the exact failure mode the two commits describe.

## Honest limits

**What the tests prove.** That the policy does what this document says,
given errors shaped like Telegram's: the demanded seconds are the seconds
slept; the retry really re-dials the transport (asserted by counting the
double's calls, not by a mock expectation on the policy); an over-cap wait
is refused rather than slept; an unreadable wait still waits something
bounded; a non-rate-limit failure propagates untouched. That the
user-scope sender translates correctly, resolves lazily, memoizes, and
refuses loudly on six distinct misconfigurations. That the transport seam
is picked up by `NotificationSender` and that the bot path's existing
behaviour is unchanged.

**What they cannot prove, and no test in this repo ever could.**

- **No live Telegram run exists here.** The wire shapes follow the shipped
  `UserAccountScope`, `InputPeer` and `EntityParser` helpers (whose entity
  types are already MTProto constructor names with UTF-16 offsets), which is
  the strongest evidence available offline and no more than that. Nothing
  here is a capture of what Telegram actually sent.
- **The rate-limit error text is a guess about wording, deliberately made
  permissive.** Uppercased prefix + digit-strict tail, `retry after N`
  located case-insensitively anywhere in the message. A spelling this
  misses degrades to the bounded `unknownWaitSeconds` wait (enforcement, not
  a pass-through) — but "degrades safely" is not "was right".
- **The peer mapping is the host's job.** `chat_id → InputPeer` cannot be
  done offline: a bare int or `@username` needs an `access_hash` from a prior
  API call. The seam is shipped and tested; a real resolver is not.
- **The topic → MTProto mapping is an interpretation.** `message_thread_id`
  (Bot API forum topic) becomes `reply_to_msg_id`, because MTProto has no
  topic parameter and a topic is addressed by replying to its root service
  message. Whether a given account's topic row points at that root message
  is a live-run question.
- **The uploader seam ships empty.** `upload.saveFilePart` bookkeeping
  belongs to the account owner; until a host binds it, an attachment send on
  the user path refuses loudly instead of sending a caption and losing the
  report.
- **DC migration is a null seam.** `rebuild` is null by default (the
  previous `ResilientCall` in this sender also passed null), so a
  `USER_MIGRATE_x` rethrows exactly as it did before. Only a host that
  binds a rebuild factory gets the swap-and-retry.

## Gates (run, not claimed)

| Gate | Result |
| --- | --- |
| `php -l` on every added/changed file | clean |
| `vendor/bin/phpunit tests/Notify/` | 184 tests / 672 assertions OK (146 before this slice) |
| `vendor/bin/phpstan analyse --level=5 src/Teleframe/Notify/` | `[OK] No errors` |
| `grep -rn 'preg_' src/Teleframe/Notify/` | no hits (exit 1) |
| `php bin/standalone-smoke.php` | 105 ✓, 2 ✗ — both pre-existing `App\*` checks, identical at a clean `HEAD` export (see below) |
| Falsification: rate-limit wait not slept | 9 failures across both rate-limit suites |
| Falsification: unconfigured-scope guard → silent no-op | 2 failures (direct call + through the sender) |

**On the two smoke failures:** `bin/standalone-smoke.php` fails
`App\AppCallSpec builds the app-call-{name} install payload` and
`App\AppRuntime registers + runs a call + installs calls`. Both are in
`src/Teleframe/App/`, which this slice does not own and does not touch. A
clean `git archive HEAD` export (no working-tree changes at all) produces
the identical two failures and the identical 105 passes, so the failure is
pre-existing on `main` and not caused by this slice. Every `Notify\*` check
passes.

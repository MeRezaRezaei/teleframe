Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## YOUR SLICE: the notify module's MTProto user-scope sender + real rate-limit enforcement (goal V1.1)

You own EXACTLY: `src/Teleframe/Notify/` (new files are yours), `tests/Notify/` (new files are yours), ONE new date-prefixed file in `docs/superpowers/specs/`.
DO NOT touch `src/Laravel/` (you may READ `src/Laravel/NotifyServiceProvider.php` to see how senders are bound, but NOT edit it), `src/Teleframe/Store/` (another agent is working there RIGHT NOW), `src/Teleframe/Passport/`, `CHANGELOG.md`, `docs/verbatim*`. DO NOT `git add -A`. DO NOT commit. DO NOT push. DO NOT run the full `composer verify` — the full gate runs on GitLab.

## The gap
The Version One scoring in `docs/verbatim-goals.md` (`Version One` table, row V1.1) scores the notification/logger core **93/100** and names the two deferred items: **the MTProto user-scope sender** and **rate-limit enforcement**. Read that row, the `Cycle 10` entry in the same file, and the user's own words at `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-36` — note especially *"the temporral shcedlul can be userd to notify in case the update related to back up did not come in time"*, which is why the silence detector matters as much as the sender.

Read first: all of `src/Teleframe/Notify/`, and the existing `tests/Notify/` suite. `NoShowWatchdog`, `Psr3NotifyBridge` and `HtmlAttachment` already exist and work — do not rebuild them.

## The goal
1. **The MTProto user-scope sender.** The notify core sends through a bot session today. Make the user-account (MTProto) path a real first-class sender: scope-injected, resolving the account scope LAZILY through the existing scope seam, never dialing at construction, and refusing LOUDLY (never a silent no-op) when unconfigured. Match the exact posture of the other lazy scope-resolved senders in this repo.
2. **Rate-limit enforcement.** Telegram's constraints (FLOOD_WAIT / SLOWMODE_WAIT and friends) must be HONOURED, not merely counted. Grep first for `FLOOD_WAIT`, `ResilientCall`, `RetryPolicy` in `src/`; there is a `ResilientCall` in `src/Teleframe/Store/` you may READ but not edit. Enforce a real, observable policy: honour the server-supplied wait, cap it, and make it visible in the send result/status. A rate limit that is logged and ignored is not enforcement.

## The rule this repo just learned the hard way — apply it
GitLab CI (pipeline #206) proved that a test which lets the ENVIRONMENT pick its branch is not a test, it is a rumour. A test must assert through an INJECTED SEAM, never against whatever PHP extensions the machine happens to have. If any part of your slice needs an extension or a network, inject the seam and prove the assertion holds on both branches. Read the message of commits `ee21e334` and `97413884` for the full reasoning.

## Definition of done (run these yourself, report the output)
1. `php -l` clean on everything you add.
2. New tests in `tests/Notify/`: a user-scope sender via the repo's existing plain-PHP fakes (find the pattern in `tests/` — NEVER require real credentials, never a session string); a rate-limit test proving the wait is honoured AND the retry actually happens; an unconfigured-scope loud-refusal test; a no-dial-on-construct test.
3. `vendor/bin/phpunit tests/Notify/` green.
4. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Notify/` → `[OK] No errors`.
5. `grep -rn 'preg_' src/Teleframe/Notify/` shows no NEW hits.
6. `php bin/standalone-smoke.php` still exits 0.
7. **Falsify your own tests** and report the counts: break the rate-limit wait, confirm failures, restore; break the scope guard, confirm failures, restore.
8. PHPDoc states the honest limit: what tests prove vs what would need a live Telegram run (none exists in this repo, and no fixture is evidence of what Telegram actually sends).

If genuinely blocked, say exactly what and why — do not fake green.

Report concisely: files added/changed, sender + rate-limit design in 3 lines, test output lines, falsification counts, honest remaining limits.

I'll start by reading the key context files.

Now let me clean up the exhaustion path to carry the real previous throwable:

Now rewire `NotificationSender`:

Now update `NotifyService::handle()` to use the receipt and log the rate-limit record:

Now the spec doc:

Final full gate run, all outputs quoted:

Slice complete. Nothing staged, nothing committed.

## Files

**Added — `src/Teleframe/Notify/`**: `NotificationTransportContract.php`, `BotApiTransport.php`, `UserScopeTransport.php`, `RateLimitPolicy.php`, `RateLimitOutcome.php`, `SendReceipt.php`
**Changed**: `NotificationSender.php` (+163/-…, transport seam, `sendWithReceipt()`, `lastRateLimit()`, `transportName()`, `ResilientCall` → `RateLimitPolicy`, `$maxFloodWaitSeconds`→`$maxWaitSeconds`, `?BotClient $bot = null`), `NotifyService.php` (+21/-…, receipt-aware `handle()` logging)
**Added — `tests/Notify/`**: `FakeUserScope.php` (double), `UserScopeSenderTest.php` (19), `RateLimitPolicyTest.php` (12), `RateLimitedSendTest.php` (7)
**Spec**: `docs/superpowers/specs/2026-09-27-notify-user-scope-sender-and-rate-limit.md`
`src/Laravel/NotifyServiceProvider.php` untouched and still correct (nullable unbound param → `Container::resolveClass` default; proven by `ZeroConfigBootTest` + `NotifyServiceProviderTest` green).

## Design (3 lines each)

**Sender** — (1) scope arrives as an injected `callable(): object`, resolved on the FIRST send, memoized, never at construction; unconfigured ⇒ `NotifyException` at first use. (2) The contract carries Bot-API method/param names; `UserScopeTransport` alone translates to `messages.sendMessage` (`peer`/`message`/`reply_to_msg_id`/`entities`) — one `NotificationSender`, one plan build, two transports. (3) The two facts MTProto won't let you invent are seams, both refused loudly when absent: `peerResolver` (an `access_hash` needs a prior API call) and `uploader` (`upload.saveFilePart`; without it a report would degrade to a caption).

**Rate limit** — (1) The demanded seconds are read from all three shapes: typed `FloodWaitException`, wire `SLOWMODE_WAIT_x`/`FLOOD_WAIT_x`/`FLOOD_PREMIUM_WAIT_x` (sscanf + digit-strict tail), Bot-API 429 `retry after N` — the last two were **never handled at all** before (`BotClient` raises a plain `TelegramException`; `RpcExceptionResolver` has no `SLOWMODE_WAIT` typed case). (2) Inside the cap: sleep the exact demanded seconds and retry (bounded attempts); outside it: refuse loudly and hand the demanded seconds to the queue; an unreadable wait still waits a bounded `unknownWaitSeconds` and records `known_wait=false`. (3) Visible via `SendReceipt` (send result), `lastRateLimit()` (throwing/deferred case, where no receipt exists) and the PSR-3 record from `NotifyService::handle()`.

## Gate output

```
php -l × 12                      No syntax errors detected  (×12)
phpunit tests/Notify/            OK (184 tests, 672 assertions)      [was 146/525]
phpstan --level=5 src/…/Notify/  [OK] No errors
grep -rn 'preg_' src/…/Notify/   no hits
bin/standalone-smoke.php         exit=1, 105 ✓, 2 ✗
```
The 2 smoke failures are `App\AppCallSpec` / `App\AppRuntime` — another agent's dirty file (`M src/Teleframe/App/AppCallSpec.php`). Proof they are not mine: a clean `git archive HEAD` export (zero working-tree changes) gives the **identical** 2 failures and 105 passes. Every `Notify\*` check passes. Also green: `tests/Store/Backup/BackupNoShowAlertTest` (13), `tests/Laravel/Facades + Support` (15).

## Falsification counts

| Broken | Failures | Restored |
|---|---|---|
| `($this->sleep)($demanded)` → `($this->sleep)(0)` | **9** (6 in `RateLimitPolicyTest`, 3 in `RateLimitedSendTest` — incl. bot-429 and attachment arms) | yes, byte-identical (`diff -q` clean) |
| unconfigured-scope guard → `return new stdClass` (silent no-op) | **2** (direct call + through `NotificationSender`) | yes, byte-identical |

## Honest remaining limits (also in the spec + PHPDoc)

No live Telegram run exists in this repo and nothing here is a capture of one. The rate-limit text is a deliberately *permissive* guess about wording; a missed spelling degrades to the bounded fallback wait, not to a pass-through — safe ≠ right. `chat_id → InputPeer` cannot be done offline (a real resolver is the host's job); the topic mapping `message_thread_id → reply_to_msg_id` is an interpretation of how MTProto addresses a forum topic. The uploader seam ships empty (attachment sends on the user path refuse until a host binds it). `rebuild` stays null, so `USER_MIGRATE_x` rethrows exactly as before.

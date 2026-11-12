You are doing READ-ONLY evidence verification in the PHP repo /home/me/Documents/projects/teleframe (branch main, worktree is shared — do NOT modify ANY file, do NOT run git write commands, do NOT commit).

GOAL: re-derive, from the CODE ONLY, the honest completion score and the CURRENT remaining blocker for "Version One" capability **V1.1 — Notification / logger core**. The owner's words: *"it's the first thing and it's too important also it's the core"*, and the full intent (from docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-36, read it yourself) is: topic-per-log-level in a channel/group, queue-shaped sending, Telegram's message-length and file limits managed, long content split into file + message context, files rendered in a browser like a Laravel exception.

The goals index currently records V1.1 = **93/100** with the blocker: "Nothing structural. NoShowWatchdog, Psr3NotifyBridge, HtmlAttachment and the reportable-callback binding (src/Laravel/NotifyServiceProvider.php:327-343) are all real... What keeps it off 100 is scope the owner named but the design deferred: the MTProto user-scope sender and rate-limit enforcement are wave-3 items, recorded in the Cycle 10 entry as 'NOT part of the done-terms'." Blocker type recorded: WORDING.

An independent audit proposed **96**, arguing the recorded blocker was factually WRONG: it claimed `UserScopeTransport` was unreachable in any shipped install (one grep hit, no config key, no production peer/uploader seams) — and commit 4190089a then made it reachable from a config value. Two other commits claim to close the rate-limit and forum-topic gaps: 237198e9 (notify user-scope sender + rate limits), d88e970c (SILENT forum-topic misdelivery), 442be577 (store channel wire bugs).

YOU MUST VERIFY EACH CLAIM AGAINST THE CODE. Specifically answer with file:line for every claim:

1. Does `UserScopeTransport` exist? Full path, class name, constructor signature, and how it is now REACHABLE from a shipped install. Is there a real config key in `src/Laravel/config/notify.php`? Is it read in `src/Laravel/NotifyServiceProvider.php`? Are there real production seams it needs (a peer resolver? a document uploader?) and are those seams bound in the provider, or are they still only test fakes? Show the binding lines.
2. Is rate-limit enforcement real code (flood-wait / flood control handling, or a limiter)? file:line. Is it wired to the send path?
3. Is the forum-topic (topic id) fix real — does a notification to a forum topic now carry the topic id end to end? file:line for the fix and for the test that guards it.
4. Verify each V1.1 sub-claim in the owner's intent individually with file:line: topic-per-log-level mapping; queue-shaped sending; message-length limit management; file size limit management; long-content split into file + message context; browser-rendered file (HtmlAttachment / any web view route).
5. Find the WORST remaining real defect or unstated limit in the V1.1 surface. Be adversarial: look for a gate that cannot fire, a path that throws, a config key declared but not read, a test that does not run, a silent default. Use `php -l` and grep, but do NOT run the full phpunit suite (forbidden). You may run SHORT focused suites with a hard timeout, e.g. `timeout -k 5 120 vendor/bin/phpunit tests/Notify/UserScopeTransportReachabilityTest.php`.
6. Read `docs/verbatim-goals.md` lines 1332-1460 (the Version One section you are re-deriving) and report what the CURRENT recorded V1.1 score and blocker say, verbatim-quoted, so a rewrite can be diffed against it.

HARD RULES: zero `preg_*` expectation is irrelevant to you (you write no code). Do not edit files. Every bash command must be wrapped in `timeout -k 5 <secs>`. Never run the full `vendor/bin/phpunit` or `composer verify`.

RETURN: a compact report with (a) the six V1.1 sub-claims each marked VERIFIED / PARTIAL / ABSENT with file:line; (b) the three commit claims each marked TRUE / PARTLY TRUE / FALSE with file:line proof; (c) your proposed score out of 100 and whether it RISES, STAYS or FALLS from 93, with reasoning; (d) the current blocker in one honest sentence plus its honest type (CODE / WORDING / DECISION); (e) anything you could not verify. No file edits.

I'll start by orienting in the repo and reading the owner's verbatim intent, then verify each claim against code.

All verification complete. No files were modified; every command ran under `timeout -k 5`.

---

# V1.1 — Notification / logger core: code-only re-derivation

**Baseline:** branch `main` @ `c536d77b`. Notify suite: `232 tests, 901 assertions, OK` (0.83s). `php -l` clean on all six touched V1.1 files.

---

## (a) The six owner-intent sub-claims

| # | Sub-claim (verbatim `:10-36`) | Verdict | Evidence |
|---|---|---|---|
| 1 | *"different topics as different predefined log levels"* | **VERIFIED** | `src/Laravel/config/notify.php:277-287` seeds 8 level topics → `thread_id` 1-8; provider merges them at `src/Laravel/NotifyServiceProvider.php:252-265`; `Level::defaultTopic()` `src/Teleframe/Notify/Level.php:52`; `Topic::topicFor()` `:83`, `threadId()` `:126`; the thread id reaches the wire as `message_thread_id` at `NotifyService.php:246-250` (job target) and `NotificationSender.php:198` |
| 2 | *"it's just like using a queue to queue sending"* | **VERIFIED** | `NotifyServiceProvider.php:605-647` driver selection (`auto` default, async-first), `:673-696` Laravel-queue, `:722-829` AMQP (`tframe.notify` + `tframe.notify.dl`), `:657-664` explicit `sync`; fallback warns loudly `:855-861`, `queue_fallback=throw` `:843-849` |
| 3 | *"telegram has limits for message length"* | **PARTIAL** | Table row `text_message` 4096 `CapabilityTable.php:114`; consulted `CapabilityCheck.php:29-40`, called on the **brief** only `NotifyService.php:137`. **The composed send text is never length-checked**: `NotifyService::handle()` builds it at `:233` via `composeMessage()` `:344-352` and applies `truncateTo` only when an attachment exists (`:243`, caption 1024). Without an attachment the only thing keeping it under 4096 is the *default* `inline_budget=800` — nothing validates that `2 × inline_budget + ~45 ≤ 4096`, and `inline_budget` is read raw at `NotifyServiceProvider.php:300` |
| 4 | *"and files"* (size limit) | **PARTIAL** | `CapabilityTable.php:117-118` (bot 50 MiB / mtproto 2 GiB ×2), `CapabilityCheck.php:75-89`, enforced at `NotifyService.php:191` and `:237` — but **the transport is hard-coded `'bot'` on both call sites**, so a `transport=user_scope` install is still gated at 50 MiB and refuses attachments MTProto could carry. Fail-safe, not a loss, but the wrong limit is consulted |
| 5 | *"separates into two sections… files and the message context"* | **VERIFIED** | `MessageSegmenter::split()` `src/Teleframe/Notify/MessageSegmenter.php:56-90`; file-only keys `:35`; brief truncation + UTF-8 back-off `:99-120`; metadata block `:134-161`; `needsFile()` `:170-187`; attachment becomes `sendDocument` `NotificationSender.php:201-206` |
| 6 | *"files should contain way that lets browser renders them like if it is laravel exception"* | **VERIFIED** | `HtmlAttachment::render()` `src/Teleframe/Notify/HtmlAttachment.php:45-66` writes `report-{date}-{topic}.html`; self-contained document `:107-124` (inline CSS `:225-282`, zero external refs, `htmlspecialchars` at `:74`). **No web route exists and none is needed** — the artifact *is* the browser-renderable HTML. Exception feed: `NotifyServiceProvider.php:160-166` → `:369-405` (redacted sink) → `:427-455` (`ExceptionHandler::reportable`), off by default (`notify.php:162`) |

---

## (b) The three commit claims

| Commit | Claim | Verdict | Proof |
|---|---|---|---|
| **237198e9** | "MTProto user-scope sender, and a rate limit that is enforced" | **TRUE** | Sender: `src/Teleframe/Notify/UserScopeTransport.php:103`, ctor `:132-141`, `call()` `:194-220`, loud refusals `:164-166 / :196-202 / :269-273 / :351-356`. Rate limit is real code, not a comment: `RateLimitPolicy::__invoke()` `src/Teleframe/Notify/RateLimitPolicy.php:145-231`, three shapes read (`FLOOD_WAIT_x`/`SLOWMODE_WAIT_x`/`FLOOD_PREMIUM_WAIT_x` `:294-316`, Bot-API 429 `retry after N` `:324-336`, typed `FloodWaitException` `:275-277`), cap-defer `:190-207`, unknown-wait fallback `:182-188`. **Wired to the send path**: `NotificationSender.php:97-104` (constructed in ctor), invoked at `:206` and `:214`; outcome on the receipt `:231-236` and on the throwing path `:225`; surfaced by `NotifyService.php:258` and `:269-275`. Separate, also-real client-side limiter: `NotifyService::guardBudgets()` `:387-424` |
| **d88e970c** | "forum-topic notifications were landing in General, silently" | **TRUE** | Fix: `UserScopeTransport::replyTo()` `:329-336` returns `['_'=>'inputReplyToMessage','reply_to_msg_id'=>$thread]`; applied on the text path `:243-246` and the **attachment** path `:287` (the third instance the commit names). Guard: `tests/Notify/UserScopeTopicWireTest.php` — registry-shape test `:76-94`, byte-level topic proof `:100-121` (`flags & 1 === 1`, `reply_to` present after `TLDecoder` round-trip, constructor id literally in the buffer), attachment-topic test `:134-174`, generalised undeclared-field guard `:182`. 48/48 pass. **Caveat carried honestly by the commit itself**: proven on the wire, not against Telegram's filing |
| **442be577** | "the store channel's two core paths threw on every single call" | **TRUE, but out of V1.1 scope** | Both are in `src/Teleframe/Store/TelegramStoreChannel.php` (`inputMediaDocument` shape + value type, `total_parts`). No V1.1 file is touched. It does not move V1.1 |
| **419008e9 → 4190089a** | "the MTProto user-scope sender is now reachable from a config value" | **TRUE** | See below — this is the one that falsifies the recorded blocker |

### Question 1 in full: `UserScopeTransport` reachability

- **Path / class:** `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php:103` — `final class UserScopeTransport implements NotificationTransportContract`
- **Ctor:** `:132-141` — `__construct(?callable $scopeResolver = null, ?callable $peerResolver = null, ?callable $uploader = null, ?LoggerInterface $logger = null)`
- **Real config key:** YES — `src/Laravel/config/notify.php:69` `'transport' => env('TELEFRAME_NOTIFY_TRANSPORT', 'bot')`, plus `:75` `user_scope.dialog_limit`
- **Read in the provider:** YES — `NotifyServiceProvider.php:492`; unknown value throws `:498-500`; unconfigured scope → transport built unconfigured so the first send throws `:511-513`; full construction `:517-530`; scope resolver `:544-563`
- **Production seams exist and are bound — not test fakes:**
  - peer resolver: `src/Teleframe/Notify/DialogPeerResolver.php:68`, real `messages.getDialogs` at `:152-158`; bound by default at `NotifyServiceProvider.php:519-525`
  - document uploader: `src/Teleframe/Notify/MtProtoDocumentUploader.php:48`, real `upload.saveFilePart` / `saveBigFilePart` loop at `:74-89` (512 KiB parts, >10 MiB big-file switch); bound at `NotifyServiceProvider.php:526-528`
  - scope: `src/Teleframe/Notify/LazyUserScope.php:47`, wired `:515-518`; falls back to the host's own `TeleframeClient::user()` `:558-560`, which returns a real `UserAccountScope` (`src/Laravel/Services/TeleframeClient.php:120-127`) that **does** expose `call(string, array): array` (`src/Core/Services/UserAccountScope.php:62`) — the `method_exists($scope,'call')` check at `UserScopeTransport.php:210` is satisfied
  - three host-override seams, all optional, all verbatim-win: `NotifyServiceProvider.php:118`, `:128`, `:138`
  - dead-config gate covers the new keys: `tests/Config/ConfigKeyRegistry.php:121-122`, count asserted `tests/Config/DeclaredKeyCoverageTest.php:141-147`
- **Verdict: the audit's factual claim was correct and 4190089a fixed it. `UserScopeTransport` is reachable from a config value with zero host code.**

---

## (c) Proposed score: **94 / 100 — RISES from 93, by less than it looks**

**Up (+4):** both items the recorded blocker names as the entire gap are shipped *and* reachable. The blocker said *"the MTProto user-scope sender and rate-limit enforcement are wave-3 items, recorded in the Cycle 10 entry as 'NOT part of the done-terms'"* — that sentence is now false on both counts (`4190089a`, `237198e9`). It also mis-credited a class (below).

**Down (−2):** the PSR-3 bridge — the *logger* half of "it's more like logger system" — is unreachable, and its one config-shaped route is a fatal.

**Down (−1):** message-length management has no check on the composed text (sub-claim 3), and the file cap is checked against the wrong transport (sub-claim 4).

**Against the audit's 96:** too generous. It correctly falsified the recorded blocker but did not hunt for a replacement, and it did not test the one config value a host would try for the bridge. Both remain live.

---

## (d) The current blocker, honestly

> **`Psr3NotifyBridge` — the class that makes this a *logger* rather than a notifier — has zero production peers, and the only config value a host could set to reach it (`TELEFRAME_LOGGER=…\Psr3NotifyBridge`) is a fatal, not a no-op.**

Type: **CODE.**

Proof:
- `src/Teleframe/Notify/Psr3NotifyBridge.php:47` exists, is a complete `Psr\Log\LoggerInterface`, and is tested (`tests/Notify/Psr3BridgeTest.php`).
- Repo-wide, the only non-vendor, non-doc, non-graphify references are: a **comment** in `src/Teleframe/Notify/NotificationLogger.php:17`, and its own test. **No provider imports it, no config key selects it, no facade exposes it, no container key holds it.** (`NotificationLogger` is the same shape: `grep -rn NotificationLogger src/` outside its own file returns nothing.)
- Its own docblock `:39-41` claims *"Inside Laravel the real service resolves from FacadeSupport::SERVICE_KEY"* — **no code performs that construction.** That sentence is decoration.
- The one route that *looks* real is a **path that throws**: `TeleframeServiceProvider.php:126-129` does `$logger = new $class;` against `Psr3NotifyBridge::__construct(NotifyService|\Closure $sink)` at `Psr3NotifyBridge.php:57` — **1 required parameter, 0 passed**. Verified by execution:
  ```
  required params: 1
  THROWS: ArgumentCountError: Too few arguments to function
          …\Psr3NotifyBridge::__construct(), 0 passed … and exactly 1 expected
  ```
  And it is not contained: `NotifyServiceProvider` itself resolves `LoggerInterface` at `:163-165`, `:302-303` and `:918`, so the fatal lands *inside* the `teleclient.notify.service` resolve — a host that tries the one documented-looking value loses the whole notify module, not just the bridge.

This is byte-for-byte the same defect class 4190089a just fixed one commit earlier for the transport ("a class, a contract, a test, and the capability was not there"), still live on the sibling class — and the goals index calls the bridge "real".

---

## (e) Secondary findings (real, lower blast radius)

1. **Record rot, already present:** the blocker cites `src/Laravel/NotifyServiceProvider.php:327-343` for the reportable-callback binding. Those lines are now `boot()`'s closing brace and `psr16()`. The real site is **`:427-455`** (`reportHostExceptions()`), sink at `:369-405`.
2. **A declared key with no relationship to the limit it feeds:** `teleframe.notify.inline_budget` (`notify.php:80`) is read raw (`NotifyServiceProvider.php:300`) and never validated against `text_message` 4096. `inline_budget ≥ 2050` makes `composeMessage()` (`NotifyService.php:344-352`) emit up to `2 × budget + ~45` chars, which Telegram rejects as `MESSAGE_TOO_LONG` — and that is *not* a rate limit, so `RateLimitPolicy::isRateLimit()` (`:250-266`) returns false and it propagates as a raw send failure. No test covers it.
3. **Stale comment:** `CapabilityCheck.php:94` still says rate-row *"Enforcement is wave 3 — this row ships the verdict the enforcement will honor; the checker only reports."* It is enforced at `NotifyService.php:387-424`.
4. **Reported, not fixed, by d88e970c itself:** `PremiumProbe.php:88` sends a bare int where `InputUser` is declared; the encoder refuses loudly, so it is caught at `:91` and degrades to `unknown()`. A masking problem, not a misdelivery one.
5. **Owner-visible DECISION, correctly documented in config** (`notify.php:126-129`): `per_chat_rate` ships at 1 msg/s and `budgets.enforce` defaults **true** (`notify.php:132`), so a logger throws `NotifyException` on the second notification to the same chat in the same second. Loud by design, but it means the shipped default of a *logger core* is one that can throw inside a host request.

---

## (f) Current recorded V1.1 entry — verbatim, for diffing

From `docs/verbatim-goals.md:1350` (the six-capability table) and `:1376` (the scoring table):

> **V1.1** | **Notification / logger core** — *"it's the first thing and it's too important also it's the core"*; topic-per-log-level in a channel/group, queue-shaped sending, Telegram's message-length and file limits managed, long content split into file + message context, files rendered in a browser like a Laravel exception | `:10-36` | **93 / 100** | scored

> | V1.1 | **93** | Nothing structural. `NoShowWatchdog`, `Psr3NotifyBridge`, `HtmlAttachment` and the reportable-callback binding (`src/Laravel/NotifyServiceProvider.php:327-343`) are all real and the exception path is now genuinely fed, not decorative. What keeps it off 100 is scope the owner named but the design deferred: the MTProto user-scope sender and rate-limit enforcement are wave-3 items, recorded in the Cycle 10 entry as "NOT part of the done-terms". | **WORDING** (the done-terms excluded them; the goal was met as specified) |

---

## (g) What I could NOT verify

- **Anything against live Telegram.** No user-scope or bot send has ever run here (`config/notify.php:64-67`, `UserScopeTransport.php:90-101`, `UserScopeTopicWireTest.php:51-55` all say so). Every transport claim is proven at the encode/decode boundary only — in particular "the notification lands in topic 3" and "Telegram accepts the peer `DialogPeerResolver` returns".
- **The `premium_probe` live path** (`notify.php:102-109`, `NotifyServiceProvider.php:304-307`) is real code but needs a host binding `teleclient.notify.premium.transport`; I verified the wiring, not an answer.
- **Whether `messages.getDialogs` is sufficient** for a chat the account has never opened — the code says it is not, and that is documented, but it is unproven offline.
- I did not run the full `phpunit` suite or `composer verify` (forbidden). My runs were `tests/Notify/UserScopeTransportReachabilityTest.php`, `UserScopeTopicWireTest.php`, `PeerResolverSeamTest.php`, `ScopeSeamTest.php` (48 tests) and `tests/Notify` (232 tests), plus `php -l` on six files. I did not touch `tests/Config/DeclaredKeyCoverageTest.php` at runtime — I read the registry and the asserted counts (`ConfigKeyRegistry.php:121-122`, `DeclaredKeyCoverageTest.php:141-147`) and the two key names match the reader sites, but that gate's green/red state is unconfirmed by execution.

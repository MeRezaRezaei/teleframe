# Research: Rate limits, quotas, FloodWait and ban risk

**Date:** 2026-10-17
**Domain:** Telegram MTProto + Bot API — what a client library must do about limits, quotas, throttling and bans.
**Method:** requirements inventory built **only** from captures already on disk in `.firecrawl/`, plus three targeted gap-fills (below). No claim here is asserted without a capture or an official URL.

---

## 0. Provenance, and an honest note on the pre-existing captures

### Captures read for substance (31)

`core-errors.md`, `L3-errors.md`, `tg-errors.json.md`, `core-bot-faq.md`,
`core.telegram.org-bots-faq.md.md`, `bot-features.md`, `bot-api.md`, `core-files.md`,
`core-config.md`, `core-premium.md`, `core-method-sendMessage.md`, `core-sendMedia.md`,
`core-entities.md`, `core-datacenter.md`, `core-block.md`, `core-reportSpam.md`,
`tg-faq-spam.md`, `official-spamfaq.md`, `official-terms.md`, `official-apiid.md`,
`tos-bot-dev.md`, `L3-transports.md`, `L3-mtproto-spec.md`, `lib-telethon-faq.md`,
`lib-pyrogram-faq.md`, `iss-telethon.txt`, `iss-ptb.txt`, `iss-aiogram.txt`,
`iss-telegraf.txt`, `d-holtman.md`, `bot-webhooks.md`

### A finding that changes how this document must be read

**Fourteen of the named captures are empty.** They are not rate-limit content — they are
`core.telegram.org` 404 pages ("Page not found / The page has not been saved") that a
scraper saved verbatim. I verified each one:

| Capture | Size | Actual content |
| --- | --- | --- |
| `core-flood.md` | 1212 B | 404 body |
| `L3-flood.md` | 1537 B | 404 body |
| `core-rate-messages.md` | 1212 B | 404 body |
| `core-sendBroadcast.md` | 1270 B | 404 body |
| `core-spam.md` | 1212 B | 404 body |
| `ct-api-spam.md` | 1212 B | 404 body |
| `ct-api-report.md` | 1212 B | 404 body |
| `L3-request.md`, `L3-req2.md`, `L3-req3.md` | 1553 B | 404 body |
| `L3-sendrecv.md`, `L3-unreliable.md`, `L3-tdlib-update.md` | ~1.5 KB | 404 body |
| `tg-flood.md`, `tg-flood2.md`, `tg-m-sendBroadcast.md`, `tg-m-sendBroadcasts.md` | ~1.2–1.5 KB | 404 body |
| `tg-api-slowmode.md`, `tg-api-messages.md`, `tg-api-input-media.md` | 1212 B | 404 body |
| `map-flood.json` | 54 B | `{"success": true, "data": {"links": []}}` |

### Gap-fills run for this document (3, all narrow)

`core.telegram.org` returns **HTTP 200 with a "Page not found" body** for dead URLs, so an
HTTP status check alone does not distinguish a real page from a dead one. Both Firecrawl
`scrape` and raw `curl` reproduce the dead body, which means the earlier scrapes were not
malformed — **the URLs are genuinely dead.** Verified live (2026-10-17):

```
404-BODY  https://core.telegram.org/api/flood
404-BODY  https://core.telegram.org/api/broadcasts
404-BODY  https://core.telegram.org/api/messages
404-BODY  https://core.telegram.org/api/method/messages.sendBroadcast
404-BODY  https://core.telegram.org/api/method/messages.sendBroadcasts
404-BODY  https://core.telegram.org/mtproto/errors
OK        https://core.telegram.org/api/errors
OK        https://core.telegram.org/api/files
OK        https://core.telegram.org/api/config
OK        https://core.telegram.org/api/premium
OK        https://core.telegram.org/api/datacenter
OK        https://core.telegram.org/bots/api
OK        https://core.telegram.org/bots/faq
```

Gap-fills actually obtained: (1) the **live** Bots FAQ broadcast numbers, which exist in
`core-bot-faq.md` even though the older `core.telegram.org-bots-faq.md.md` capture has them;
(2) the **live** Paid Broadcasts section of the Bot API manual; (3) the live 404 verification
above, which is itself the evidence for §5.

**Consequence for the consumer:** this inventory's "documented" numbers for **Bot API
broadcasting** come from the *current* `bots/faq` + `bots/api` pages. Its "documented"
numbers for **MTProto user-account broadcasting** do not exist, because the pages that used to
hold them have been deleted. That is the single most important structural fact in this
document.

---

## 1. THE FLOODWAIT CONTRACT

### R1 — `420 FLOOD` is a wait instruction, not an error to log and drop

**What:** `core.telegram.org/api/errors#420-flood` defines code 420 as: *"The maximum allowed
number of attempts to invoke the given method with the given input parameters has been
exceeded."*
**Why it exists:** 420 is the only error code that carries a **recovery duration**. Dropping it
means the caller retries immediately and makes the condition worse (§R5).
**Correct behaviour:** surface it as a first-class, typed condition with the wait attached, so
that a caller's `catch` can make a decision. Never fold it into a generic `TelegramException`.
**Source:** `core-errors.md` / `L3-errors.md`; https://core.telegram.org/api/errors#420-flood

### R2 — The wait is carried as a `%d` **inside the error string**, and must be parsed out

**What:** MTProto's `rpc_error` has no numeric field for the wait. The wire form is the string
`FLOOD_WAIT_37`, and the machine-readable database supplies the description with the printf
placeholder:

> `"FLOOD_WAIT_%d": "Please wait %d seconds before repeating the action."`
> `"FLOOD_PREMIUM_WAIT_%d": "Please wait %d seconds before repeating the action, or purchase a Telegram Premium subscription to remove this rate limit."`
> `"SLOWMODE_WAIT_%d": "Slowmode is enabled in this chat: wait %d seconds before sending another message to this chat."`
> `"USER_BANNED_IN_CHANNEL": "You're banned from sending messages in supergroups/channels."`

**Why it exists:** a library that reports "FloodWaitError" without the seconds has told the
caller nothing actionable, and the caller will invent its own delay — usually too short.
**Correct behaviour:** a dedicated parser keyed on the `FLOOD_WAIT_` / `FLOOD_PREMIUM_WAIT_` /
`SLOWMODE_WAIT_` / `*_WAIT_*` prefixes that extracts the integer and exposes it as a typed
property. Telethon's shape (`errors.FloodWaitError` with `e.seconds`) is the reference
de-facto; the Bot API's equivalent is a JSON integer.
**Source:** `tg-errors.json.md` (`descriptions`); `lib-telethon-faq.md`; `L3-errors.md`

### R3 — `FLOOD_WAIT_%d` is attached to **no methods at all**, so it must be handled everywhere

**What:** in `errors.json`, the method list for `FLOOD_WAIT_%d` under code 420 is an **empty
array**. Per `L3-errors.md`, an empty list means *"can be emitted by any method"*.
**Why it exists:** a library that switches on method name to decide whether a 420 is retryable
has no table to switch on. Every call site is a flood candidate.
**Correct behaviour:** treat 420 as universally retryable-after-wait. Method-specific
switching is impossible by design.
**Source:** `tg-errors.json.md` (`errors.420.FLOOD_WAIT_%d == []`); `L3-errors.md`

### R4 — Honour the **whole** number of seconds, and add client margin

**What:** the docs say *"Please wait %d seconds before repeating the action"* — a floor, not a
target. Real observed values are large: Telethon issue **#3875**: *"FloodWait Error: A wait of
3600 seconds is required (caused by `InvokeWithLayerRequest(InitConnectionRequest(GetConfigRequest))`)"*; **#3985** *"A wait of 3540 seconds is required"*; Telegraf **#1390** *"429: Too Many Requests: retry after 73414"*.
**Why it exists:** retrying at `X - 1` produces a second 420 and a new, often larger, timer.
**Correct behaviour:** sleep `X` plus a small positive margin; never subtract elapsed-time
optimisation that can round below `X`.
**Source:** `iss-telethon.txt`, `iss-telegraf.txt`, `core-errors.md`

### R5 — A naive retry loop **worsens** the limit. This is the central behavioural requirement.

**What:** retrying inside the window does not merely fail — the server re-issues the wait.
**Why it exists:** the failure this prevents is a self-inflicted ban escalation. The escalation
is documented on the human side: *"Repeated offences will result in longer periods of being
blocked. If you keep writing unwanted messages to strangers, you may lose the ability to do so
forever."* And globally: *"If you use the Telegram API for flooding, spamming, faking
subscriber and view counters of channels, you will be banned forever."*
**Correct behaviour:** never wrap a rate-limited call in an unbounded/short-delay retry loop.
The correct retry is exactly one, at the server-specified time (§R4), and the queue must be
held, not spun.
**Source:** `tg-faq-spam.md`; `official-apiid.md`

### R6 — `FLOOD_PREMIUM_WAIT_X` is a *different* error with a *different* remedy

**What:** for file upload and download it is explicitly a **speed** quota, not an attempt
quota: *"Indicates that upload speed is limited because the current account does not have a
Premium subscription, and that **the query must be automatically repeated by the client after X
seconds**."*
**Why it exists:** conflating it with `FLOOD_WAIT_X` produces a wrong UI (an error instead of
a progress bar) and a wrong remedy (a user cannot fix an attempt-rate problem by subscribing).
**Correct behaviour:** treat as auto-retryable *and* surface the premium remedy, gated on
`upload_premium_speedup_notify_period` — *"The Premium modal shown when receiving
`FLOOD_WAIT_PREMIUM_X` errors during file uploads/downloads should be shown at most every
`upload_premium_speedup_notify_period` seconds."* The docs also require the modal be shown only
if the upload is *visible to the user*, and deferred otherwise.
**Source:** `core-files.md`; `core-config.md` (`upload_premium_speedup_*`)

### R7 — `SLOWMODE_WAIT_%d` is a per-chat peer cooldown, **not** a flood. Never retry-loop it.

**What:** 420 also carries `SLOWMODE_WAIT_%d`, emitted by `messages.forwardMessages`,
`messages.sendInlineBotResult`, `messages.sendMedia`, `messages.sendMessage`,
`messages.sendMultiMedia`.
**Why it exists:** a slowmode is a property of the chat configured by its admins. It does not
increase and it does not indicate abuse. A client that treats it as a flood and retries hard
turns a normal group setting into an enforcement signal. There is also a hard stop on
multi-message paths: `SLOWMODE_MULTI_MSGS_DISABLED` → *"Slowmode is enabled, you cannot forward
multiple messages to this group."*
**Correct behaviour:** surface slowmode separately from flood. It is a deferral with a known
expiry, and multi-message forward must not be attempted at all when it is set.
**Source:** `tg-errors.json.md`; `core-errors.md`

### R8 — Bot API `429` is the same condition, carried as `parameters.retry_after`

**What:** `ResponseParameters` is documented with exactly two fields, and one of them is the
whole contract:

> `retry_after` | Integer | _Optional_. **In case of exceeding flood control, the number of seconds left to wait before the request can be repeated**

**Why it exists:** Bot API responses put the wait in a structured field, so a Bot API client
that ignores `parameters` and only parses `description` loses the number.
**Correct behaviour:** read `parameters.retry_after` when present. Note the general disclaimer on
`error_code`: *"An Integer 'error_code' field is also returned, but its contents are subject to
change in the future"* — so `429` itself may not stay `429`.
**Source:** `bot-api.md` (`ResponseParameters`, "Making requests")

### R9 — Treat `retry_after` as a **floor**, not a schedule

**What:** the field means *"seconds left to wait"* — a remaining time, not a suggested delay.
**Why it exists:** a client that treats it as a delay hint and retries early converts a
known-good wait into a second 429, and each cycle re-rolls the timer.
**Correct behaviour:** `sleep(retry_after + margin)` and suppress the call until that instant.
**Source:** `bot-api.md`

### R10 — Add jitter to every retry. (Engineering requirement; not Telegram-documented.)

**What:** when N workers all receive `retry_after = 60`, they will all wake at `t+60` and
re-hit together.
**Why it exists:** the thundering herd is self-inflicted — it converts one limit breach into
N simultaneous breaches on the retry, which is exactly the pattern §R5 describes as
escalating.
**Correct behaviour:** full jitter over the wait window, not a fixed offset. The
distribut-systems literature is in the captures: *"Timeouts, retries, and backoff with jitter"*
(Amazon Builders' Library, via `d-holtman.md`) and Kleppmann's *"Timeouts, retries and
backoff with jitter"* — both linked from `d-holtman.md`.
**Source:** `d-holtman.md`. **UNSOURCED as a Telegram rule** — this is a general-systems
requirement applied to a Telegram-specific condition, and Telegram does not document it.

### R11 — Rate-limit budgets must be keyed **per chat**, never global

**What:** the documented caps are structurally per-chat and per-group: 1 msg/s in a single
chat; 20 msg/min **in a group**; ~30 msg/s **in bulk**.
**Why it exists:** a single global token bucket is simultaneously *too permissive* (it lets a
library burst 30/s into one chat, which is the 429 case) and *too restrictive* (it throttles
1000 unrelated chats to one chat's rate). It cannot be made correct with any single number.
**Correct behaviour:** maintain independent budget state keyed by chat id, plus a separate
global budget for bulk, so that one hot chat never consumes another's headroom.
**Source:** `core-bot-faq.md`; `bot-api.md`

### R12 — Increasing parallelism makes FloodWait arrive **sooner**. This is stated outright.

**What:** Telethon's own maintainers state: *"the library does _not_ download or upload files
in parallel, which can also help with the speed of downloading or uploading a single file...
The reason why this is not built-in is because the limiting factor in the long run are
`FloodWaitError`, and using parallel download or uploads only makes them occur sooner."*
**Why it exists:** the intuitive optimisation (parallelise to go faster) is the direct cause of
the throttle. This is the clearest community-library statement of the anti-goal.
**Correct behaviour:** parallelism must be a *tuned, bounded* value chosen against the flood
budget, never an unbounded concurrency setting. Telegram independently documents the bound
for downloads (§R42).
**Source:** `lib-telethon-faq.md`

### R13 — FloodWait is **not** confined to send paths. Read paths flood too.

**What:** documented and reported occurrences on non-send methods:
- `InvokeWithLayerRequest(InitConnectionRequest(GetConfigRequest))` — Telethon **#3875**, **#3670**
- `GetParticipantsRequest` — Telethon **#3710** (*"A wait of 30 seconds is required"*), **#3708** (*"FloodWaitError on GetParticipants out of nowhere"*), **#3718**
- `client.download_media` — Telethon **#1426**
- `upload.getFile` — carries `FLOOD_PREMIUM_WAIT_%d` in `errors.json`
- `GetUpdates` — aiogram **#1401** (*"Flood control exceeded on method 'GetUpdates'"*), Telegraf **#1563**
**Why it exists:** the failure a library must prevent is treating the flood handler as
send-only, so that `getParticipants` loops throw unhandled exceptions and kill a sync job.
**Correct behaviour:** the flood/backoff layer sits **underneath** the transport, not inside a
send helper. Every RPC goes through it.
**Source:** `iss-telethon.txt`, `iss-aiogram.txt`, `iss-telegraf.txt`, `tg-errors.json.md`

---

## 2. BROADCAST AND GROUP-SEND CAPS (Bot API — the documented numbers)

### R14 — Single chat: **1 message per second**

**Status: OFFICIALLY DOCUMENTED.** *"In a single chat, avoid sending more than one message per
second. We may allow short bursts that go over this limit, but eventually you'll begin receiving
429 errors."*
**Why it exists:** the burst clause is what makes naive "just go faster" implementations fail
*eventually* rather than immediately — they pass a smoke test and fail in production.
**Correct behaviour:** pace at 1/s per chat with a token bucket; accept that bursts are
tolerated but do not rely on them.
**Source:** https://core.telegram.org/bots/faq#my-bot-is-hitting-limits-how-do-i-avoid-this
(`core-bot-faq.md`)

### R15 — Group: **20 messages per minute**

**Status: OFFICIALLY DOCUMENTED.** *"In a group, bots are not able to send more than 20 messages
per minute."*
**Why it exists:** 20/min is **3× more permissive** than the 1/s single-chat rate. A library
that applies one global "1 msg/sec" limiter is needlessly slow in groups; one that applies one
global "20/min" limiter is **6× too fast** in private chats. This single fact is the strongest
argument for R11.
**Correct behaviour:** per-chat-type budgets, at minimum distinguishing private from group.
**Source:** `core-bot-faq.md`

### R16 — Bulk broadcast: **~30 messages per second**

**Status: OFFICIALLY DOCUMENTED, and deliberately approximate.** Two wordings on official
pages: *"bots are not able to broadcast more than **about** 30 messages per second"* (FAQ) and
*"all bots are able to broadcast up to **30 messages** per second"* (Bot API). And restated:
*"The API will not allow bulk notifications to more than **~30** users per second – if you go
over that, you'll start getting 429 errors."*
**Why it exists:** the tilde is load-bearing. A library that paces at exactly 30.000/s sits on
the boundary and gets 429s. A library that treats 30 as a hard guarantee is wrong by the
server's own wording.
**Correct behaviour:** pace **below** the documented figure; treat 30 as the ceiling of a
budget, not a target rate.
**Source:** `core-bot-faq.md`; `bot-api.md` (Paid Broadcasts)

### R17 — Enforcement is `429`, and it is **asynchronous** to the burst

**Why it exists:** *"We may allow short bursts... but eventually you'll begin receiving 429
errors."* A client that treats every send as synchronous-and-confirmed is not wrong, but a
client that pipelines thousands of sends at 30/s will discover the limit only after the burst
has already been made — which is the input to R5's escalation.
**Correct behaviour:** bulk sends must be paced by the client, because the server's signal
arrives too late to be the control mechanism.
**Source:** `core-bot-faq.md`

### R18 — Paid Broadcasts: **1000 msg/s** for **0.1 Stars per message** above the free 30/s

**Status: OFFICIALLY DOCUMENTED, on both pages.** *"allows a bot to broadcast up to **1000
messages per second**. Each message broadcasted over the free amount of 30 per second incurs a
cost of **0.1 Stars per message**."* The Bot API repeats it: *"allowing their bot to broadcast
**up to 1000 messages** per second... incurs a cost of 0.1 Stars per message."*
**Why it exists:** this is the only officially documented, purchasable relief from a rate
limit in the entire domain. Everything else is folklore or server-side config.
**Correct behaviour:** expose it; do not enable it by default — it spends a real balance.
**Source:** `core-bot-faq.md`; `bot-api.md`

### R19 — ⚠️ **The two official pages contradict each other on the eligibility threshold.**

This is a live, unresolved inconsistency in Telegram's own documentation and the single most
important thing in this section for a library author:

| Source | Stated requirement to enable Paid Broadcasts |
| --- | --- |
| **Bots FAQ** (`/bots/faq#how-can-i-message-all-of-my-bot-39s-subscribers-at-once`) | *"a bot must have at least **100,000 Stars** on its balance **and** at least **100,000** monthly active users"* |
| **Bot API** (`/bots/api#paid-broadcasts`) | *"a bot must have at least **10,000 Stars** on its balance"* — **no MAU clause** |

Both are live official pages on the same domain, same day. The figures differ by 10×, and the
Bot API version omits the MAU requirement entirely.
**Why it exists (the failure):** a library that hardcodes either number produces a confidently
wrong capability check — telling a developer their 10,000-Star bot is eligible (FAQ says no) or
that a 10,000-Star bot is not (Bot API says yes).
**Correct behaviour:** do **not** encode either threshold. Expose paid-broadcast enablement as a
delegated operation (drive `@BotFather`) or as a pass-through flag, and if a threshold is
surfaced at all, cite both figures with both URLs.
**Source:** `core-bot-faq.md`; `bot-api.md`

### R20 — The bypass is **per-request and opt-in**, not a session setting

**What:** `allow_paid_broadcast` (Bot API) appears as an explicit Boolean parameter on every
send method in the manual — `sendMessage`, `sendPhoto`, `sendMediaGroup`, `copyMessage`,
`forwardMessage`, and each `send*` variant (~14 occurrences in `bot-api.md`). The MTProto
equivalent is the flag on the method constructors themselves:
`messages.sendMessage#... allow_paid_floodskip:flags.19?true` and
`messages.sendMedia#... allow_paid_floodskip:flags.19?true`, documented as: *"Bots only: if set,
allows sending up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1
Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance."*
**Why it exists:** a library that turns it on globally spends the account's Stars on every send,
including sends that were inside the free 30/s and would have cost nothing.
**Correct behaviour:** default `false`; pass through only what the caller asked for; **bots
only** — it is not a user-account facility.
**Source:** `bot-api.md`; `core-method-sendMessage.md`; `core-sendMedia.md`

### R21 — Only **successfully broadcast** messages are charged

**Status: OFFICIALLY DOCUMENTED**, and stated identically on both pages: *"Bots with increased
limits are only charged for messages that are broadcasted successfully."*
**Why it exists:** this makes the accounting depend on delivery the client cannot see
immediately — a `429`'d or failed send must not be billed. It is also the reason a paid-broadcast
sender still needs correct backoff (R5): burning Stars on messages the server then rejects is
pure loss.
**Correct behaviour:** never pre-charge; never retry a paid broadcast without honouring the wait.
**Source:** `core-bot-faq.md`; `bot-api.md`

### R22 — Telegram's own instruction: **do not hardcode limit values**

**Status: OFFICIALLY DOCUMENTED — this is the most load-bearing sentence in the domain.**

> *"**Flood limits** are not raised in the test environment, and may at times be stricter. To
> minimize how this impacts your bot, you should make sure that it handles errors with retry
> policies and **does not depend on hardcoded limit values**."*

**Why it exists:** it converts the entire numeric-limits question from a specification into a
*responsiveness* question. Telegram is telling implementers that the numbers are not a contract
and may move — and that the correct engineering is to be driven by the server's signals.
**Correct behaviour:** treat every number in §2 as a **default pacing hint**, overridable, and
never as a correctness boundary. The server's 429 is the only authority.
**Source:** `bot-features.md` (Bot features / test environment)

### R23 — The **test environment is not a valid calibration target**

**Status: OFFICIALLY DOCUMENTED** (same sentence as R22.) *"Flood limits are not raised in the
test environment."*
**Why it exists:** a developer who tunes against `api.telegram.org` test DC and ships to
production ships untested pacing. It is also explicitly "completely separate": you need a new
user account and a new bot via `@BotFather`.
**Correct behaviour:** state in docs that test-environment behaviour does not validate
production pacing; make pacing configurable so it can be corrected without a redeploy.
**Source:** `bot-features.md`

---

## 3. BAN, RESTRICTION AND ENFORCEMENT

### R24 — `USER_DEACTIVATED_BAN` is the terminal signal; `USER_DEACTIVATED` is *not* a ban

**What:** the error database distinguishes them, and the descriptions are precise:
- `USER_DEACTIVATED_BAN` → *"The current account was deleted and banned by Telegram's antispam system."*
- `USER_DEACTIVATED` → *"The current account was deleted by the user."*
**Why it exists:** a library that maps both to "account gone" makes an unrecoverable enforcement
action look like a routine logout, and the application will not surface the appeal path or stop
the worker.
**Correct behaviour:** model ban as a distinct, terminal, non-retryable state. Attempting any
RPC after it is wasted traffic.
**Source:** `tg-errors.json.md`

### R25 — Spam restriction is **behavioural**, not numeric — so no rate limiter prevents it

**What:** a limited account *"can send messages to people who have their number saved as a
**contact**. You can also always **reply** to anyone who messages you first."*
**Why it exists:** this is the constraint that rate limiting cannot address. A library can keep
every documented numeric budget and still produce a banned account, because the trigger is
*messaging strangers*. The triggers are named: unsolicited messages to strangers, unsolicited
advertisements, links, invite links, random photos, *"and, above all, anything related to
**commerce** or **online popularity**"* — and, separately, adding people to unwanted groups and
channels, which *group admins can also report*.
**Correct behaviour:** a package must expose the **contact/reply precondition** to the caller,
because only the caller knows whether a recipient is a contact. Silently retrying a send to a
non-contact is exactly the behaviour that converts a restriction into a permanent ban.
**Source:** `tg-faq-spam.md`; `official-spamfaq.md`

### R26 — Enforcement escalates: days → longer → permanent

**What:** *"If this happened to you for the first time (and you are not an industrial scale
spammer), most likely your account will be limited for a few days or so... Repeated offences will
result in longer periods of being blocked. If you keep writing unwanted messages to strangers,
you may lose the ability to do so forever."*
**Why it exists:** it means the *second* offence is materially more expensive than the first,
and it means a FloodWait that has already escalated into a restriction must never be retried.
**Correct behaviour:** once a restriction error is observed, stop. There is no correct backoff
for `CHAT_RESTRICTED` — it is not a timing condition.
**Source:** `tg-faq-spam.md`

### R27 — Fresh accounts, and reused / VOIP numbers, are pre-flagged

**What:** *"Some numbers may trigger an overly harsh response from our system, either due to
their previous owners' activities or due to them being certain virtual/VOIP numbers."*
**Why it exists:** a restriction can arrive **with no offending action by the current owner**.
A library that retries in that state generates offences that did not previously exist.
**Correct behaviour:** treat a first-action-ever restriction as potentially spurious — surface
it, do not act on it. The documented remedy is `@SpamBot`, and Telegram explicitly concedes
*"even the best systems, algorithms and well-trained people can make mistakes sometimes."*
**Source:** `tg-faq-spam.md`

### R28 — **Every** unofficial-API account is under permanent observation

**What:** *"Due to excessive abuse of the Telegram API, **all accounts** that log in using
unofficial Telegram API clients are automatically put **under observation**."*
**Why it exists:** this reframes ban risk. There is no low-risk user account; the account is
already in the review population before it does anything. It is also why Telethon's maintainers
refuse to circumvent: *"There is no point in Telethon trying to circumvent this. Even if it
succeeded, spammers would then abuse the library again, and the cycle would repeat."*
**Correct behaviour:** a library must not include evasion features. Delay, pacing and honesty are
the only levers.
**Source:** `official-apiid.md`; `lib-telethon-faq.md`

### R29 — Named permanent-ban offences

**What:** *"If you use the Telegram API for flooding, spamming, faking subscriber and view
counters of channels, you **will be banned forever**."*
**Why it exists:** "flooding" is named first. This is the ToS counterpart of R5 — the retry
storm is not merely a bad experience, it is a listed permanent-ban offence.
**Correct behaviour:** treat the no-retry rule as a hard architectural constraint, not a tuning
parameter.
**Source:** `official-apiid.md`

### R30 — Recovery is manual, human-reviewed, and punishes automation

**What:** *"write to `recover@telegram.org`... **Please note that emails are checked by a human,
so automatically generated emails will be detected and banned.**"* The equivalent for restrictions
is `@SpamBot`. And: *"I know I was wrong, please release me sooner! — We're sorry, but this is
impossible."*
**Why it exists:** an application cannot self-heal a ban. A library must not expose an
"auto-appeal" affordance, and must not template an appeal.
**Correct behaviour:** surface the recovery address and stop. Nothing else.
**Source:** `official-apiid.md`; `tg-faq-spam.md`

### R31 — Sharing one `api_id` across accounts / reusing the sample id is itself fatal

**What:** *"all API client libraries are strictly monitored"*; *"for the moment each number can
only have one api_id connected to it"*; and using the shipped sample id *"will result in the
`API_ID_PUBLISHED_FLOOD` error for your users."*
**Why it exists:** `API_ID_PUBLISHED_FLOOD` is in the error database under **400** — an ordinary
bad-request — yet it affects *all users of the app*, not one call. It is the multi-tenant failure
mode: one misconfigured deployment harms every account behind it.
**Correct behaviour:** make api_id/api_hash a first-class, per-deployment credential; never
default to the sample; never share one across tenants.
**Source:** `official-apiid.md`; `tg-errors.json.md`

### R32 — Restriction errors are **chat-scoped, permanent, and must not be retried**

**What:** the 400/403 buckets separate these cleanly:

| Error | Description |
| --- | --- |
| `CHAT_RESTRICTED` | *"You can't send messages in this chat, you were restricted."* |
| `CHAT_WRITE_FORBIDDEN` | *"You can't write in this chat."* |
| `CHAT_GUEST_SEND_FORBIDDEN` | (403, on `messages.sendMessage`/`sendMedia`/`forwardMessages`) |
| `CHAT_SEND_PLAIN_FORBIDDEN` | *"You can't send non-media (text) messages in this chat."* |
| `USER_BANNED_IN_CHANNEL` | *"You're banned from sending messages in supergroups/channels."* |
| `MESSAGE_DELETE_FORBIDDEN` | (403) |
| `CHAT_ADMIN_REQUIRED` | *"You must be an admin in this chat to do this."* |

There is additionally a fine-grained `CHAT_SEND_{PLAIN,MEDIA,PHOTOS,VIDEOS,AUDIOS,DOCS,GIFS,STICKERS,VOICES,POLLS,ROUNDVIDEOS,GAME,INLINE,WEBPAGE}_FORBIDDEN` family, each mapped to specific methods.
**Why it exists:** these are **permissions**, not timings. A generic "retry any Telegram
exception" policy will hammer a chat the account may never write to again, generating exactly
the abuse signal of R29.
**Correct behaviour:** classify restriction/permission errors as terminal-per-chat, cache that
fact, and stop targeting the chat. Retry-on-4xx must not exist.
**Source:** `tg-errors.json.md`

### R33 — Login/auth is the most flood-sensitive surface, and it has its own error family

**What:** auth methods carry flood and restriction errors distinct from messaging:
`PHONE_NUMBER_FLOOD`, `PHONE_PASSWORD_FLOOD`, `PHONE_NUMBER_BANNED`,
`PHONE_NUMBER_APP_SIGNUP_FORBIDDEN`, `API_ID_PUBLISHED_FLOOD`, plus 420's
`2FA_CONFIRM_WAIT_%d` (*"Since this account is active and protected by a 2FA password, we will
delete it in 1 week for security purposes... you'll be able to reset your account in %d
seconds"*) and `FRESH_RESET_AUTHORISATION_FORBIDDEN` (406).
**Why it exists:** `PHONE_NUMBER_BANNED` is emitted by `auth.sendCode` — a *login attempt* has
permanently poisoned the number. This is the highest-consequence state in the whole domain, and
it is reached by something as ordinary as a scripted re-auth loop.
**Correct behaviour:** auth needs the strictest possible discipline: one attempt, honour the
wait, never loop, never run login concurrently.
**Source:** `tg-errors.json.md`; `L3-errors.md`

### R34 — `406 AUTH_KEY_DUPLICATED` is a **session** error that permanently invalidates the key

**What:** *"the **main** connection to a non-media DC normally permits only a **single** MTProto
session: opening additional parallel main sessions... is what triggers this error."* And:
*"If the client receives an `AUTH_KEY_DUPLICATED` error, the session was already invalidated by
the server and **the user must generate a new auth key and login again**."*
**Why it exists:** this looks like a throttle (406, not 420) and is often mistaken for one — so
it gets "retried", which can never succeed. The failure it prevents is forcing users through a
full re-login because the library opened one connection too many.
**Correct behaviour:** treat 406 `AUTH_KEY_DUPLICATED` as terminal-until-reauth. Do not retry.
**Source:** `core-errors.md`; `L3-errors.md`; `core-datacenter.md`

### R35 — Parallel main sessions are capped by a **server-advertised** value (`tmp_sessions`)

**What:** *"the number of parallel sessions a client may open to the main connection of its home
DC is advertised by the server through the `tmp_sessions` field"*; *"when the field is absent or
`≤ 1`, a single main session must be used"*; *"The client **must not** open more concurrent
sessions towards the home DC than the number specified in `tmp_sessions` (which defaults to `1`
if the flag is absent)"*. When `tmp_sessions > 1`, *"the client **must** enable Perfect Forward
Secrecy for all of its sessions."*
**Why it exists:** the cap is **not** a constant — it is read from `config`. A library that
hardcodes `1` is safe but slow; a library that hardcodes `>1` triggers R34 and logs users out.
**Correct behaviour:** read `tmp_sessions` from `config` and enforce it exactly. Media-DC file
sessions are the documented exemption: *"only file transfer sessions on media DCs may always be
opened in parallel, regardless of the value of `tmp_sessions`."*
**Source:** `core-datacenter.md`; `core-errors.md`

### R36 — Parallel main sessions do **not** multiply your rate limit

**What:** when `tmp_sessions > 1`, *"the client may open up to that many simultaneous sessions to
its home DC and distribute outgoing API calls among them to increase throughput"* — but this is
described as **transport** parallelism. *"each update will be delivered via only **one** of the
currently active sessions, chosen randomly."*
**Why it exists:** the failure is a library author reading "distribute outgoing API calls among
them to increase throughput" and concluding the flood budget multiplies. It does not — the
limit is server-side per account. Spreading the same calls over N connections hits the same 420
N times as fast, which is R5's escalation triggered by a well-intentioned optimisation.
**Correct behaviour:** separate connection count from rate budget in the API surface so the two
cannot be conflated.
**Source:** `core-datacenter.md`

### R37 — API Terms of Service: automation without consent is a breach with a 10-day cure

**What:** §1.4 forbids *"making actions on behalf of the user without the user's knowledge and
consent"*, *"tampering with the 'read' statuses of messages (e.g. implementing a 'ghost mode')"*,
and *"preventing typing statuses from being sent/displayed"*. §4.1/4.2: breach is notified to the
responsible Telegram account, and *"If you do not update the app to fix the highlighted issues
within **10** days, we will have to discontinue your access to Telegram API and contact the app
stores."*
**Why it exists:** this is enforcement at the **app** level, not the account level — it kills the
`api_id`, which kills every user of the app at once (cf. R31). It is invisible to per-account
monitoring.
**Correct behaviour:** no silent side-effect actions, no read-receipt tampering, no typing-status
suppression. These are compliance requirements on the library's default behaviour.
**Source:** `official-terms.md` (https://core.telegram.org/api/terms)

### R38 — Bot Developer Terms: circumventing rate limits and credential-sharing are forbidden

**What:** *"(f) Your TPA must not attempt to circumvent or otherwise undermine Telegram rate
limits and moderation. Without limiting the foregoing and by way of example, your TPA must not
operate by proxy (i.e., using Bot API credentials supplied by other users) in an attempt to
circumvent bans or content moderation."* And §7: credentials *"are intended solely for the
operation of the products and services you offer... **any actions taken by others who
authenticate using your credentials will be deemed as taken by you**."*
Also: *"(b) Your TPA must not harass or spam users with unsolicited messages"*, and violation
may *"lead to the immediate and permanent ban of your TPA and your account."*
**Why it exists:** this forecloses the two most common "solutions" to rate limits — rotating
tokens and distributing sends across borrowed accounts. Both are documented violations.
**Correct behaviour:** one credential set per operator; no rate-limit circumvention affordances;
per-user unsubscribe as a first-class feature, not an afterthought.
**Source:** `tos-bot-dev.md` (https://telegram.org/tos/bot-developers)

### R39 — Bot quality gating is a **rate-limit input**, and is measured in 5-minute windows

**What:** BotFather monitors *"the number of replies and the _request/response_ conversion rate
for popular bots (~300 requests per minute, this value may change in the future)."* Enforcement:
*"**Too few replies to incoming private messages**. - Your bot is not replying to all messages
that are being sent to it (the request/response conversion rate for your bot was too low for at
least two of the last three 5-minute periods)."* Sanction: *"'Mute for 8h/1w'"*, with the explicit
warning *"**We do not recommend** using this option since your users may migrate to a more stable
bot."*
**Why it exists:** a bot that batches replies to dodge its own rate limits lowers its conversion
rate and gets muted. **Pacing naively is itself an enforcement risk.** The two requirements pull
in opposite directions and both must be satisfied simultaneously.
**Correct behaviour:** pacing must preserve reply latency to inbound private messages — queue
depth must not become visible to users as silence. Rate limiting that defers a *reply* far enough
to trip the conversion gate is a failed design.
**Source:** `bot-features.md`

---

## 4. MESSAGE LENGTH, CAPTION AND ENTITY CAPS

### R40 — Bot API text: **1–4096 characters after entities parsing**

**Status: OFFICIALLY DOCUMENTED.** *"Text of the message to be sent, 1-4096 characters after
entities parsing."* Applies to `sendMessage`, `editMessageText` (*"1-4096 characters after entity
parsing"*), and the internal-message variant.
**Why it exists:** the failure is a hard 400 (`MESSAGE_TOO_LONG`) after the caller has already
done all the work — and, for a paid broadcast, after the balance was already touched.
**Correct behaviour:** validate client-side **before** the wire call; offer truncation or
splitting. `MESSAGE_EMPTY` (*"The provided message is empty"*) is the other edge — 1 is the
floor, so an empty send is a 400 too.
**Source:** `bot-api.md`

### R41 — Bot API caption: **0–1024 characters after entities parsing**

**Status: OFFICIALLY DOCUMENTED**, repeated on every media method: *"Caption of the photo to be
sent, 0-1024 characters after entities parsing"* — for animation, audio, document, live photo,
photo, video, voice, and on every `editMessageCaption` / `copyMessage` variant (≈25
occurrences in `bot-api.md`).
**Why it exists:** the asymmetry is the trap. **Text allows 4096; a caption allows 1024** — a
quarter. A library with one "message length" validator built from the `sendMessage` doc will
silently under-validate media and let the caller eat `MEDIA_CAPTION_TOO_LONG`. Note the floor
differs too: caption may be **0**, text may not.
**Correct behaviour:** two distinct limits, with two distinct floors, in the validation layer.
**Source:** `bot-api.md`; MTProto side: `core-sendMedia.md` (`MEDIA_CAPTION_TOO_LONG`)

### R42 — "Characters" means **UTF-16 code units**. This is the most-missed measurement rule.

**What, officially:** *"UTF-16 is used when computing the length and offsets of entities in the
MTProto and bot APIs, by **counting the number of UTF-16 code units (not code points)**."*
> * Code points in the BMP (`U+0000` to `U+FFFF`) count as **1**, because they are encoded into a single UTF-16 code unit
> * Code points in all other planes count as **2**, because they are encoded into two UTF-16 code units (also called surrogate pairs)

**Why it exists:** the failure is exact and silent in the common case. A length check written as
`mb_strlen($text)` (bytes) or `mb_strlen($text)` (code points) passes a string that the server
rejects — or worse, **splits an emoji in half**, producing an entity-offset error or a mojibake
message. Astral-plane characters (most emoji) are exactly the payloads users send.
**Correct behaviour:** count UTF-16 code units, not bytes and not code points, in every length
check *and* every entity offset/length computation. The docs give the efficient non-converting
method; the naive-but-correct method is *"converting the text to UTF-16, and then taking the byte
length divided by 2."*
**Source:** `core-entities.md` (https://core.telegram.org/api/entities#utf-16)

### R43 — Entity offsets and lengths are in UTF-16 units, and are validated server-side

**What:** `ENTITY_BOUNDS_INVALID` → *"A specified entity offset or length is invalid, see here »
for info on how to properly compute the entity offset/length."* And `ENTITIES_TOO_LONG` → *"You
provided too many styled message entities."* The docs warn: *"Special care must be taken to
consider the length of strings when generating message entities as the number of UTF-16 code
units..."*
**Why it exists:** a formatter that slices with byte offsets produces a 400 *and* a rejected
message. This is the single most common real bug in Telegram libraries, and it is a direct
consequence of R42.
**Correct behaviour:** compute every entity offset/length in UTF-16 units from the same unit
system as the length check, and validate bounds locally before sending.
**Source:** `core-entities.md`; `core-method-sendMessage.md`; `tg-errors.json.md`

### R44 — Entity-count and entity-span limits exist as separate, named failures

**What:** beyond length, three more entity rules are documented and each has its own error:
`ENTITIES_TOO_LONG` (count), `ENTITY_DATE_TOO_LONG` (`messages.sendMessage`), and the
`date` entity span cap: *"The maximum text span that can be covered by a date entity is **31
UTF-16 code units if any of the date formatting flags is set, or 127 UTF-16 code units
without**."* A concrete `appConfig` value: `group_call_message_length_limit: 128`,
`stargifts_message_length_max: 128`.
**Why it exists:** a formatter that handles only the 4096/1024 length cap will still 400 on a
valid-looking caption that carries 200 entities, or a date entity spanning 200 characters.
**Correct behaviour:** validate entity count and date-entity span as distinct rules; read
`appConfig` values from the server rather than hardcoding them (they are server-pushed and
change).
**Source:** `core-entities.md`; `core-config.md`; `tg-errors.json.md`

### R45 — MTProto's own length caps are **server config, with no published number**

**What:** the `config` constructor carries `caption_length_max:int` and `message_length_max:int`
— the caps exist and are server-advertised — but **no numeric value is published in the
documentation.**
**Why it exists:** a library that hardcodes 4096 for MTProto is encoding a Bot API number onto a
different API. The server's value is authoritative and can differ.
**Correct behaviour:** read `message_length_max` / `caption_length_max` from `config`; use 4096 /
1024 only as the fallback for the Bot API path, and document the provenance of each number.
**Source:** `core-config.md` (`config#cc1a241e` schema); `core-datacenter.md`

### R46 — Bulk message errors are distinct and must not be confused with single-send errors

**What:** `MULTI_MEDIA_TOO_LONG` (`messages.sendMultiMedia`), `REPLY_MARKUP_TOO_LONG`,
`REPLY_MESSAGES_TOO_MUCH`, `SCHEDULE_TOO_MUCH` (*"There are too many scheduled messages."*),
`OPTIONS_TOO_MUCH`, `QUIZ_CORRECT_ANSWERS_TOO_MUCH`, `TODO_ITEMS_TOO_MUCH`.
**Why it exists:** a batch-send validator built from `sendMessage`'s rules will fail on albums,
scheduled sends and quiz content.
**Correct behaviour:** per-method validation; the album path has its own cap (see §5).
**Source:** `tg-errors.json.md`

---

## 5. MEDIA, FILE AND UPLOAD CAPS

### R47 — Bot API official: **50 MB upload, 20 MB download**

**Status: OFFICIALLY DOCUMENTED**, and unchanged in wording for years: *"Bots can currently send
files of any type of up to 50 MB in size, so yes, very very large files won't work for now.
Sorry. This limit may be changed in the future."* Per-type repeats it for audio, video,
animation and voice. On download: *"For the moment, bots can download files of up to 20MB in
size."*
**Why it exists:** the direction matters and is routinely inverted — **you may upload 50 MB but
you can only download 20 MB.** A library that lets a user accept a 40 MB inbound download will
fail at `getFile`.
**Correct behaviour:** separate upload and download caps; validate inbound size before
`getFile`, not after.
**Source:** `bot-api.md` (`getFile`, each `send*`); `core-bot-faq.md`

### R48 — Remote-sourced media has **two different, smaller** caps than multipart

**Status: OFFICIALLY DOCUMENTED.** Telegram fetches the file itself in one of two ways:
1. *"Provide Telegram with an HTTP URL for the file to be sent... **5 MB max size for photos and 20 MB max for other types of content.**"*
2. *"Post the file using multipart/form-data... **10 MB max size for photos, 50 MB for other files.**"*
**Why it exists:** passing a URL does not bypass the size limit — it imposes a **different,
often smaller** one. Passing a 30 MB photo as a URL fails (limit 5 MB) while the same file as
multipart fails too (limit 10 MB), and both differ from the 50 MB "send files" figure people
quote.
**Correct behaviour:** three distinct size rules — URL-sourced, multipart, and file_id/upload —
selected by *how* the media is supplied.
**Source:** `bot-api.md`

### R49 — Local Bot API server: **unlimited download, 2000 MB upload**

**Status: OFFICIALLY DOCUMENTED.** Official table:

| API | Max File Download | Max File Upload | WHook URL | WHook Port | WHook Max Connections |
| --- | --- | --- | --- | --- | --- |
| **Official** | 20MB | 50MB | HTTPS | 443, 80, 88, 8443 | 1-100 |
| **Local** | Unlimited | 2000MB | HTTP | Any port | 1-100000 |

**Why it exists:** an application that develops against the official endpoint and deploys
against a local server has a **40× different upload limit and no download limit at all**. Code
that validates at 50 MB is correct for one and pointlessly restrictive for the other; code that
validates at 2000 MB breaks in production.
**Correct behaviour:** make the cap a property of the **endpoint**, resolved at runtime, not a
constant. Also note *"All limits may be subject to change in the future"*.
**Source:** `bot-features.md`; `bot-api.md` (Using a Local Bot API Server)

### R50 — MTProto uploads: **512 KB parts**, part count from `appConfig`, and the size is *derived*

**What, officially:**
- part cap: `FILE_PART_TOO_BIG` → *"The size limit (512 KB) for the content of the file part has
  been exceeded"*
- part count: *"The following appConfig fields specify the maximum number of uploadable file
  parts: `upload_max_fileparts_default` (non-Premium) / `upload_max_fileparts_premium`
  (Premium)."* Live values in the config dump: **`upload_max_fileparts_default: 4000`**,
  **`upload_max_fileparts_premium: 8000`**.
- *"the total file size limit can only be reached with the biggest possible **part_size** of
  512KB, which is actually the recommended part_size to avoid excessive protocol overhead."*
**Why it exists:** **there is no `max_file_size` field.** The cap is a *product* of two
server-advertised numbers. A library that invents a 2 GB constant will be wrong whenever
`upload_max_fileparts_*` changes — and Premium and non-Premium accounts differ 2×.
**Correct behaviour:** compute the ceiling as `parts × part_size` from `appConfig`; do not
hardcode; use 512 KB parts.
**Source:** `core-files.md`; `core-config.md`

### R51 — Part-size structural rules produce four distinct 400s

**What:** `FILE_PARTS_INVALID` (*"Invalid number of parts. The value is not between
`1..upload_max_fileparts_*`"*), `FILE_PART_INVALID`, `FILE_PART_SIZE_INVALID` (*"512KB cannot be
evenly divided by part_size"*), `FILE_PART_SIZE_CHANGED` (*"The part size is different from the
size of one of the previous parts in the same file"*), `FILE_PART_EMPTY`, `FILE_PART_TOO_BIG`.
Each `file_part` must be *"a value ranging from `0` to the value of the appropriate config
parameter minus 1"*, and only *"the last part does not have to satisfy these conditions,
provided its size is less than part_size."*
**Why it exists:** a chunker that varies its chunk size on the final chunk (a natural
implementation) produces `FILE_PART_SIZE_CHANGED`. A chunker using 512 KB + 1 produces
`FILE_PART_TOO_BIG`.
**Correct behaviour:** exactly one part size for the whole file, an exception only for the
final short part, and 0-indexed part numbers.
**Source:** `core-files.md`

### R52 — Upload method selection has a documented threshold, and parts expire

**What:** *"Use `upload.saveBigFilePart` in case the full size of the file is more than **10 MB**
and `upload.saveFilePart` for smaller files."* And: *"The storage life of each portion of data is
between several minutes and several hours (depending on how busy the storage area is). After
this time, the file part will become unavailable."*
**Why it exists:** the expiry is the subtle one — a slow upload that takes longer than the part
retention window loses parts and produces `FILE_PART_X_MISSING`, which looks like a corruption
bug rather than a timing one.
**Correct behaviour:** choose the method by the 10 MB rule; treat `FILE_PART_X_MISSING` as
possibly-temporary; document the retention window as an upper bound on upload duration.
**Source:** `core-files.md`

### R53 — Download part requests have hard alignment constraints

**What:** *"If **precise** flag is not specified... `offset` must be divisible by 4 KB; `limit`
must be divisible by 4 KB; 1048576 (1 MB) must be divisible by limit."* With `precise`:
divisible by 1 KB, and *"**limit** must not exceed 1048576 (1 MB)."* In both cases: *"the
requested part should be within one 1 MB chunk from the beginning of the file"*.
**Why it exists:** a generic ranged-download implementation will produce `LIMIT_INVALID`
(*"The limit value is invalid"*) and, worse, will read *past* a chunk boundary and corrupt the
file — a data-integrity failure that looks like a server bug.
**Correct behaviour:** enforce the alignment rules in the chunk planner, not at the call site.
**Source:** `core-files.md`

### R54 — Download parallelism has a **server-advertised bound**, split at 20 MB

**What:** *"When downloading multiple files in parallel from the same DC, clients should limit
the parallelism to download at most `small_queue_max_active_operations_count` /
`large_queue_max_active_operations_count` files in parallel when downloading files
smaller/bigger than 20MB."*
**Why it exists:** this is R12 (parallelism makes FloodWait arrive sooner) stated as an official,
config-driven bound — and it is **two separate knobs** chosen by file size. A single concurrency
constant is wrong for both halves.
**Correct behaviour:** read both values from `appConfig`; select by size at 20 MB. This is the
documented answer to "how parallel should downloads be" — do not hardcode.
**Source:** `core-files.md`; `core-config.md`

### R55 — Premium raises file transfer speed **10×**, and the notice is rate-limited

**What:** `upload_premium_speedup_upload: 10`, `upload_premium_speedup_download: 10`,
`upload_premium_speedup_notify_period: 3600`. And: the Premium modal *"should only be shown
**at most** every `upload_premium_speedup_notify_period` seconds"*, and only *"if the file that
is being uploaded is currently visible to the user; if it isn't, the modal should be displayed
once the loading/already loaded media becomes visible."*
**Why it exists:** a naive implementation nags. The 3600 s gate is a documented product rule.
**Correct behaviour:** gate the upsell on the notify period and on media visibility.
**Source:** `core-files.md`; `core-config.md`

### R56 — Premium limits are a **server-pushed catalogue**, and the catalogue is the API

**What:** `core-premium.md` states *"Telegram Premium offers a set of additional features and
**raised limits**: clients should be aware of the current subscription status to accordingly
modify client behavior."* Each raised limit is a *pair* of config keys —
`double_limits__channels` → `channels_limit_premium` / `channels_limit_default`;
`double_limits__saved_gifs`; `double_limits__stickers_faved`; `double_limits__dialog_filters`;
`double_limits__dialog_filters_chats` — and the feature identifier carries a sub-identifier for
the case where the user subscribes *after* hitting the limit.
**Why it exists:** there is no fixed list of "Premium-raised limits". It is a config-driven
mapping with a UI contract attached (which modal, which sub-identifier). A hardcoded "Premium
doubles your file limit" is folklore.
**Correct behaviour:** treat `appConfig` + the premium-limits mapping as the source of truth, and
keep it extensible for keys the server adds later.
**Source:** `core-premium.md`; `core-config.md`

### R57 — Two operational caps with hard windows

**What:**
- `logOut` → *"The method will return **error 429 in the first 10 minutes** after the bot is
  launched."* This is a 429 with a **deterministic** window — it is not a real flood.
- Ephemeral messages → *"Any bot can send an ephemeral message to a user within **15 seconds** of
  the incoming eligible action."*
**Why it exists:** the `logOut` 429 is the clearest case in the domain of a 429 that a backoff
policy handles correctly but a *user-facing* library must explain. "Bot restarting, try again in
N minutes" is not an error state. The 15-second window is a hard deadline, not a rate.
**Correct behaviour:** distinguish deterministic 429s from measured flood 429s, and express the
ephemeral window as a deadline the caller can query.
**Source:** `bot-api.md`

### R58 — Webhook connection ceiling differs by deployment (100 vs 100000)

**What:** official webhook accepts `max_connections` in **1–100**; a local Bot API server accepts
up to **100000**. Plus the local server's own extras: HTTP URLs, any local IP, any port, and
uploading by **local path / `file://` URI**.
**Why it exists:** a webhook consumer sized for 100 concurrent connections will queue
gratuitously against a local server; one sized for 100000 will be rejected by the official one.
Same class of failure as R49.
**Correct behaviour:** endpoint-derived, configurable.
**Source:** `bot-features.md` (table); `bot-api.md`

---

## 6. LIMITS PEOPLE BELIEVE BUT THAT ARE NOT DOCUMENTED

This section is load-bearing, not filler. Most of what circulates about Telegram rate limits is
either **deleted**, **moved to the server**, or **an anecdote**. A library built on folklore
breaks silently.

### B1 — "Telegram documents user broadcast limits on `core.telegram.org/api/flood`." — **FALSE, the page is deleted.**

`https://core.telegram.org/api/flood` returns **HTTP 200 with a "Page not found / The page has
not been saved" body.** So do `/api/broadcasts` and `/api/messages`. The captures
`core-flood.md`, `L3-flood.md`, `core-rate-messages.md`, `core-sendBroadcast.md` are all
1.2–1.5 KB of that 404 page. Verified live 2026-10-17 (§0).

**There is no longer an official numeric page for MTProto user-account broadcast limits.** Any
library, blog or LLM that cites it is citing a page that does not exist.

### B2 — "`FLOOD_WAIT` is returned by a fixed, known list of methods." — **FALSE, and provably so.**

`errors.json` gives `FLOOD_WAIT_%d` an **empty** method array, which `L3-errors.md` defines as
"can be emitted by any method" (R3). There is no list to consult.

### B3 — "`PEER_FLOOD` is the anti-spam error you get for messaging strangers." — **STALE / effectively dead as a signal.**

`PEER_FLOOD` exists in `errors.json` **under code 400, with an empty method list** — not under
420. It is not in the current FloodWait family and not in any current method's error table.
Community libraries still surface a `PeerFloodError` (Telethon FAQ: *"you should notice this by
getting errors like `PeerFloodError`, which means you're limited, for instance, when sending a
message to some accounts but not others"*; Telethon issue **#1399** is literally titled
"PeerFloodError"). Treat `PEER_FLOOD` as a legacy name, not a current contract.

### B4 — "There is a fixed per-account send rate like '30 messages/minute' for user accounts." — **FOLKLORE.**

I found **no** officially documented numeric rate for MTProto user accounts. The Bot API's
30/s is bot-specific (R16); the MTProto pages that once carried user numbers are gone (B1). Any
specific user-account figure you have seen — 20/min, 30/min, 10/s, "1 per 30 seconds" —
**LABEL IT FOLKLORE.** The only documented per-account numbers are the *Premium-raised config
limits* (R56), which are different in kind.

### B5 — "Bot group limit is 20 messages per minute, so group sending is 20× slower than private." — **TRUE BUT MISLEADED.**

20/min (group) is *more permissive* than 1/s (private) — group is the looser limit. People
carry this backwards. The trap is assuming one global number for both (R11/R15).

### B6 — "Message length is 4096 characters." — **TRUE for Bot API text, FALSE as a general rule.**

- Bot API **text**: 1–4096 after entities parsing ✅ (R40)
- Bot API **caption**: 0–1024 ✅ (R41) — 4× smaller
- MTProto: server-config `message_length_max` / `caption_length_max`, **no published number**
  (R45)
- "Characters" = **UTF-16 code units**, not code points and not bytes (R42) — so "4096
  characters" is wrong for emoji payloads in a way that produces real 400s.

### B7 — "The Bot API file limit is 50 MB." — **TRUE and INCOMPLETE.**

Three different numbers depending on *how* the file is supplied: 50 MB upload / 20 MB download
(official), and for Telegram-fetched media 5 MB (URL photo) / 20 MB (URL other) / 10 MB
(multipart photo) (R47, R48). Against a local server: 2000 MB up, unlimited down (R49).

### B8 — "MTProto files can be up to 2 GB." — **DERIVED, NOT DOCUMENTED, AND PREMIUM-DEPENDENT.**

There is no 2 GB field. It falls out of `upload_max_fileparts_default: 4000` × 512 KB. Premium
gets `upload_max_fileparts_premium: 8000` — **double**. So the folklore "2 GB" is really
"4000 × 512 KB, for non-Premium accounts, as of the config captured on 2026-10-17", and is wrong
for every Premium account. Compute it (R50).

### B9 — "FloodWaits are per-chat." — **HALF TRUE, and the wrong half is dangerous.**

The documented *broadcast pacing* limits are per-chat and per-group (R11). But `FLOOD_WAIT_X` is
attached to no methods (R3) and has been observed on `GetConfig`, `GetParticipants`,
`download_media` and `GetUpdates` (R13) — surfaces with no chat at all. And `PHONE_NUMBER_FLOOD`
is per-*number*. There is no single "the limit is per-chat" rule; the scope varies by method,
and the library cannot derive it.

### B10 — "A 429 means I hit a rate limit, so I should retry with backoff." — **INCOMPLETE, and in two ways.**

1. **`429` is not always a flood.** `logOut` returns 429 for the first 10 minutes by design
   (R57). Retrying with a short backoff against that is a guaranteed failure loop.
2. **`406 AUTH_KEY_DUPLICATED`** is the exhaustion error people misclassify as a throttle — and it
   is **unrecoverable without re-login** (R34). A generic retry-on-4xx policy would spin forever.

Also note `error_code`'s own disclaimer: *"its contents are subject to change in the future"*
(R8) — so even the numeric code is not a stable contract.

### B11 — "Rate limiting protects you from being banned." — **FALSE, and the most costly myth here.**

The documented ban triggers are **behavioural**: unsolicited messages to strangers, advertisements,
invite links, commerce links, adding people to unwanted groups, spam in groups — and *anyone can
report you*, including group admins (R25). A perfect rate limiter still produces a banned account.
Conversely Telegram names *"flooding"* as a permanent-ban offence (R29) — so an *over*-aggressive
retry policy is itself listed as ban-worthy. The two error directions are symmetric, and neither
is fixed by pacing.

### B12 — "Every unofficial-API account is treated the same until it does something wrong." — **FALSE.**

*"all accounts that log in using unofficial Telegram API clients are automatically put **under
observation**"* (R28), and some numbers are flagged before any action at all — previous owners'
activity, or *"certain virtual/VOIP numbers"* (R27). Accounts start in different risk strata.

### B13 — "Premium raises your rate limits." — **UNSOURCED AS STATED for send rates; documented for specific config-paired limits.**

What *is* documented: Premium raises **file transfer speed 10×** (R55) and a **catalogue of
paired config limits** (R56), and unlocks the `FLOOD_PREMIUM_WAIT_X` escape for transfer speed.
What is **not** documented anywhere in these captures: Premium raising *messaging* flood limits.
The Bots FAQ's "increased message limits" link points to a **blog post**
(`telegram.org/blog/dynamic-video-quality-and-more#increased-message-limits-for-bots`), i.e.
**bot** limits paid for in Stars — a different mechanism from Premium. Do not conflate them.

### B14 — "The documented numbers are a contract you can code against." — **FALSE, by Telegram's own instruction.**

*"you should make sure that it handles errors with retry policies and **does not depend on
hardcoded limit values**"* (R22). Every number in §2 is a pacing hint. Telegram has deleted the
MTProto numbers entirely (B1) and contradicts itself on paid-broadcast eligibility (R19) — both
are proof that the numbers are not a contract.

### B15 — "There's one documented threshold for Paid Broadcasts." — **FALSE; the official pages contradict each other.**

10,000 Stars (Bot API) vs 100,000 Stars **and** 100,000 MAU (Bots FAQ) — R19. A 10× discrepancy
between two live official pages on the same day. **Do not encode either.**

---

## 7. WHAT A PACKAGE MUST THEREFORE GUARANTEE TO A CONSUMING DEVELOPER

Falsifiable promises. Each is checkable by writing a test that asserts the opposite.

**About limits and where numbers come from**

1. **Every hard number in our public API is traceable to a named source.** Each limit constant
   carries the URL or capture filename it came from and whether it is `DOCUMENTED`,
   `SERVER-CONFIGURED` (read at runtime), or `DEFAULT` (our choice). *Falsifiable: grep our
   codebase; every numeric limit appears in our constants table with a source field.*

2. **We ship no MTProto user-account broadcast constant, because none is documented.** We do not
   publish 30/min, 20/min, or any user-send rate. We treat the absence of documentation as the
   specification. *Falsifiable: our limits table contains no user-account send-rate entry.*

3. **Every server-configurable limit is read from `config` / `appConfig` at runtime, with a
   documented fallback.** `upload_max_fileparts_*`, `upload_premium_speedup_*`,
   `small_queue_max_active_operations_count` / `large_queue_max_active_operations_count`,
   `message_length_max`, `caption_length_max`, `tmp_sessions`. *Falsifiable: change
   `upload_max_fileparts_default` on the server; our derived max upload size changes with it.*

4. **We resolve the file-size cap from the endpoint, not from a constant.** Official and local
   Bot API servers, and MTProto, each get their own upload/download ceiling. *Falsifiable: point
   the same code at a local server and the limit changes to 2000 MB / unlimited.*

5. **We surface Telegram's own documented contradiction instead of guessing.** We do not encode
   the Paid Broadcasts eligibility threshold; we cite both figures with both URLs. *Falsifiable:
   no 10,000 or 100,000 Stars threshold exists in our source.*

**About the flood contract**

6. **Every 420 carries the server's exact wait as a typed integer.** `FLOOD_WAIT_%d`,
   `FLOOD_PREMIUM_WAIT_%d`, `SLOWMODE_WAIT_%d` and `*_WAIT_*` are parsed from the error string
   and exposed as a numeric property. *Falsifiable: given `rpc_error<FLOOD_WAIT_37>`, our
   exception exposes `seconds === 37`.*

7. **We wait at least as long as we are told, and never less.** Sleep = `retry_after` + positive
   margin, re-evaluated at call time. *Falsifiable: with `retry_after = 60`, no request is issued
   before `t+60`.*

8. **We never retry a rate-limited call without the wait.** There is no short-delay, bounded, or
   "best-effort" retry path for 420/429 anywhere in our send, read, auth or file code. *Falsifiable:
   a test that provokes a 429 asserts exactly one retry, at the server-specified instant.*

9. **Retries are jittered.** Concurrent workers receiving the same wait do not wake together.
   *Falsifiable: 100 workers released from one `retry_after` produce 100 distinct wake instants.*

10. **Slowmode is not a flood.** `SLOWMODE_WAIT_%d` and `FLOOD_WAIT_%d` are distinct types with
    distinct handling; multi-message forward is refused outright under
    `SLOWMODE_MULTI_MSGS_DISABLED`. *Falsifiable: our exception hierarchy has two separate
    branches, and slowmode never enters the flood retry path.*

11. **The flood layer sits under the transport, not in the send helpers.** `getConfig`,
    `getParticipants`, `getUpdates`, `download_media` and `auth.*` are all covered. *Falsifiable:
    a flood injected on a read method is handled identically to one on a send.*

12. **Restriction, permission and session errors are never retried.**
    `CHAT_RESTRICTED`, `CHAT_WRITE_FORBIDDEN`, `CHAT_GUEST_SEND_FORBIDDEN`, the
    `CHAT_SEND_*_FORBIDDEN` family, `USER_BANNED_IN_CHANNEL`, `USER_RESTRICTED`,
    `PHONE_NUMBER_BANNED`, `AUTH_KEY_DUPLICATED`, `USER_DEACTIVATED_BAN` are terminal.
    *Falsifiable: there is no retry path that treats any 4xx as retryable.*

13. **A chat-level prohibition is remembered, not re-probed.** Once `CHAT_*_FORBIDDEN` is observed
    for a chat, we stop targeting it for that capability. *Falsifiable: after one failure, the
    next 10 attempts issue zero requests to that chat.*

**About pacing and budgets**

14. **Budgets are per-chat, per-chat-type, and per-bulk.** No single global rate can be correct.
    *Falsifiable: saturating one chat leaves a second chat's send latency unchanged.*

15. **Every documented rate is a default, overridable, and never a correctness boundary.** Per
    Telegram's own instruction, we do not depend on hardcoded limit values. *Falsifiable: setting
    the rate to zero stops sends without raising an exception.*

16. **We do not increase parallelism to escape a rate limit, and we ship a documented
    parallelism bound for downloads** taken from
    `small/large_queue_max_active_operations_count`, split at 20 MB. *Falsifiable: raising our
    concurrency setting cannot raise our effective request rate past the budget.*

17. **Paid broadcasts are off by default, are bots-only, and are charged only on success.** We
    never pre-charge and never spend a balance without an explicit caller opt-in. *Falsifiable:
    with `allow_paid_broadcast` unset, a balance of 0 is unaffected by a full broadcast run.*

18. **A deterministic 429 is distinguishable from a measured flood.** `logOut`'s first-10-minutes
    429 is reported as a restart window, not as a throttle, and is not retried in a loop.
    *Falsifiable: calling `logOut` within 10 minutes of launch produces a distinct, non-retrying
    error.*

**About validation — refusing locally what the server would reject**

19. **Length is measured in UTF-16 code units everywhere — every validator and every entity
    offset.** *Falsifiable: a 4096-unit string of astral-plane emoji is rejected locally; the same
    string measured in code points is accepted, proving the rule is enforced as UTF-16.*

20. **Text and caption are validated as different limits with different floors** (1–4096 vs
    0–1024, and their MTProto counterparts read from config). *Falsifiable: a 2000-character
    caption is accepted while the same 2000 characters as text are accepted too, but a
    2000-character caption against a 1024 config is rejected locally — and a 1,024-character
    caption is accepted where 1,025 is not.*

21. **Entity count, entity bounds, and date-entity span are validated as three separate rules**,
    with byte-slice-safe UTF-16 offsets. *Falsifiable: a caption at the length cap carrying 200
    entities is rejected locally with an entity-count diagnosis, not a length one.*

22. **We never let a caller hit a documented 400 by omission.** `MESSAGE_EMPTY`,
    `MESSAGE_TOO_LONG`, `MEDIA_CAPTION_TOO_LONG`, `MULTI_MEDIA_TOO_LONG`, `REPLY_MARKUP_TOO_LONG`
    and `SCHEDULE_TOO_MUCH` are all reachable before the wire. *Falsifiable: each has a local
    validation that fires first.*

23. **Upload chunking is structurally guaranteed** — one fixed part size for the whole file, an
    exception only for the final short part, 0-indexed parts, `saveBigFilePart` above 10 MB,
    `512 KB` maximum, count bounded by `appConfig`. *Falsifiable: chunking a 30 MB file never
    produces `FILE_PART_SIZE_CHANGED`, `FILE_PART_TOO_BIG` or `FILE_PARTS_INVALID`.*

24. **Download chunk planning enforces the documented alignment rules** (4 KB / 1 KB
    divisibility, 1 MB chunk containment, `limit ≤ 1 MB`), so downloads are correct, not merely
    accepted. *Falsifiable: no download ever reads across a 1 MB boundary; no `LIMIT_INVALID`.*

25. **Download and upload size ceilings are selected by how the media is supplied** — URL,
    multipart, upload, `file_id` — because they are four different documented numbers.
    *Falsifiable: a 30 MB photo sent by URL is rejected locally with the 5 MB URL-photo reason.*

**About bans and account safety**

26. **Ban is a distinct, terminal, non-retryable state**, separate from self-deletion, and it
    stops all traffic. *Falsifiable: after `USER_DEACTIVATED_BAN`, zero further requests are
    issued, and `USER_DEACTIVATED` does not produce that state.*

27. **We surface the contact/reply precondition for outbound first contact**, because restriction
    is behavioural and no rate limiter prevents it. *Falsifiable: our API can express "this
    recipient is not a contact", and nothing in our code retries a restricted account.*

28. **We ship no evasion, rotation or circumvention affordance** — no borrowed-credential
    operation, no per-request IP rotation marketed as flood avoidance, no automated appeal. *Falsifiable:
    no such capability exists in the public surface; and we cite the Bot Developer Terms clause
    that forbids it.*

29. **We make no silent side-effect action and no read/typing-status tampering**, per API ToS
    §1.4 — because breach is enforced against the **app**, killing every user's access at once,
    not against one account. *Falsifiable: we never write a read receipt the caller did not ask
    for, and never suppress typing status.*

30. **We never ship or default to the sample `api_id`**, and credentials are per-deployment.
    *Falsifiable: our test suite fails if the published sample id appears in any configuration
    path; `API_ID_PUBLISHED_FLOOD` cannot be caused by our defaults.*

31. **Pacing preserves reply latency to inbound private messages**, because the conversion-rate
    gate (measured over three consecutive 5-minute windows) punishes exactly the batching that
    naive rate limiting introduces. *Falsifiable: a flood-pacing test still answers an inbound
    private message within the latency budget, without exceeding the send rate.*

32. **We make bans and restrictions observable to the operator** — the `retry_after`, the
    restriction reason, and the `@SpamBot` / `recover@telegram.org` recovery path are surfaced.
    We do not auto-appeal, because *"emails are checked by a human, so automatically generated
    emails will be detected and banned."* *Falsifiable: the recovery path is displayed; no
    automated message is ever sent.*

**About what we refuse to assert**

33. **We label every limit in our documentation as `DOCUMENTED` / `SERVER-CONFIGURED` /
    `DEFAULT`, and we never cite `core.telegram.org/api/flood`, `/api/broadcasts` or
    `/api/messages` as a source, because those pages return "Page not found".**
    *Falsifiable: every source URL in our docs returns real content, verifiable by fetch.*

34. **We do not ship folklore as constants.** The commonly repeated user-account send rates are
    absent from our codebase and are listed in our docs as folklore, with the reason each is
    unverifiable. *Falsifiable: our folklore table (§6) maps each belief to a source or to
    "no official source exists".*

---

## 8. Source index

**Official, guaranteeing (primary):**
- https://core.telegram.org/api/errors — error codes, 420 FLOOD, `FLOOD_WAIT_X`, quality-of-life checks (`core-errors.md`, `L3-errors.md`)
- https://core.telegram.org/api/errors.json — 780 descriptions, layer 227, per-method error mapping (`tg-errors.json.md`)
- https://core.telegram.org/bots/faq#my-bot-is-hitting-limits-how-do-i-avoid-this — 1/s, 20/min, ~30/s, paid broadcasts (`core-bot-faq.md`)
- https://core.telegram.org/bots/api#paid-broadcasts — 30/s default, 1000/s, 0.1 Stars, 10,000 Stars (`bot-api.md`)
- https://core.telegram.org/bots/api#responseparameters — `retry_after`, `migrate_to_chat_id` (`bot-api.md`)
- https://core.telegram.org/api/entities#utf-16 — UTF-16 code-unit measurement (`core-entities.md`)
- https://core.telegram.org/api/files — 512 KB parts, chunk rules, `FLOOD_PREMIUM_WAIT_X` (`core-files.md`)
- https://core.telegram.org/api/config#client-configuration — `upload_max_fileparts_*`, speedup, queue counts (`core-config.md`)
- https://core.telegram.org/api/premium — raised limits as config pairs (`core-premium.md`)
- https://core.telegram.org/api/datacenter#parallel-sessions — `tmp_sessions`, media session exemption (`core-datacenter.md`)
- https://core.telegram.org/api/obtaining_api_id — observation of all unofficial clients, ban offences, recovery (`official-apiid.md`)
- https://core.telegram.org/api/terms — §1.4 consent, §4 10-day cure (`official-terms.md`)
- https://telegram.org/tos/bot-developers — (f) no rate-limit circumvention, credential sharing, sanctions (`tos-bot-dev.md`)
- https://telegram.org/faq_spam — restriction mechanics, escalation, fresh/VOIP numbers, `@SpamBot` (`tg-faq-spam.md`, `official-spamfaq.md`)
- https://core.telegram.org/bots/features — test-env flood limits, local vs official table, BotFather conversion-rate gate (`bot-features.md`)
- https://core.telegram.org/bots/api#using-a-local-bot-api-server — 2000 MB / unlimited / 100000 connections (`bot-api.md`)
- https://core.telegram.org/method/messages.sendMessage, /method/messages.sendMedia — `allow_paid_floodskip` (`core-method-sendMessage.md`, `core-sendMedia.md`)
- https://core.telegram.org/mtproto/transports — explicit acks, resend, duplicate suppression (`L3-transports.md`)
- https://core.telegram.org/method/messages.reportSpam (`core-reportSpam.md`)
- https://core.telegram.org/api/block (`core-block.md`)

**Community (labelled as such — behaviour and anecdote, not guarantees):**
- https://docs.telethon.dev/en/stable/quick-references/faq.html — no parallel file I/O *because* it makes FloodWait arrive sooner; libraries cannot evade bans (`lib-telethon-faq.md`)
- https://docs.pyrogram.org/faq/how-to-avoid-flood-waits.html (`lib-pyrogram-faq.md`)
- Telethon #3875, #3985, #3710, #3708, #1426, #1399, #1409, #3861 (`iss-telethon.txt`)
- python-telegram-bot #4774, #4722, #3950 (`iss-ptb.txt`)
- aiogram #1401, #70 (`iss-aiogram.txt`)
- Telegraf #1390, #1563, #1921 (`iss-telegraf.txt`)
- https://aws.amazon.com/builders-library/timeouts-retries-and-backoff-with-jitter/ (`d-holtman.md`) — general-systems, **not** a Telegram rule

**Verified dead (must not be cited as sources):**
`core.telegram.org/api/flood` · `/api/broadcasts` · `/api/messages` · `/api/method/messages.sendBroadcast` · `/api/method/messages.sendBroadcasts` · `core.telegram.org/mtproto/errors` — all return HTTP 200 with a "Page not found" body as of 2026-10-17.
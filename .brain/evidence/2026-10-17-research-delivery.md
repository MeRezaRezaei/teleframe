# Research: Update delivery, ordering, gaps, duplicates and exactly-once

**Date:** 2026-10-17
**Domain:** Telegram MTProto (`core.telegram.org/api/updates`) + Bot API (`core.telegram.org/bots/api`) — what a client library must guarantee about delivery, ordering, gap repair and duplicate suppression, and what it must tell the consuming developer to expect.
**Method:** requirements inventory built **only** from captures already on disk in `.firecrawl/`, plus four targeted gap-fills. Every claim below cites a capture filename or a URL. Anything I could not source is marked **UNSOURCED**.

**Reading convention used throughout.** Every requirement carries a tag:

- **[G]** — *documented guarantee*. Telegram's own documentation makes the claim. Safe to promise.
- **[P]** — *observed practice / folklore*. Observed in the wild, in a library's source, or in a third-party write-up. Real, but not something Telegram promises and not a contract.
- **[U]** — *UNSOURCED*. I believe it, I could not source it here.

---

## 0. Provenance, and an honest note about the pre-existing captures

### 0.1 Captures read for substance (46 files)

**Telegram core (`core.telegram.org`):** `L3-updates.md` (= `tg-updates.md`, byte-identical), `core-updates.md`, `core.telegram.org-api-updates.md.md`, `L3-offsets.md` (= `tg-offsets.md` = `authsess/core-api-offsets.md`), `tg-updates.getState.md`, `tg-updates.getDifference.md`, `bot-api.md` (= `tg-botsapi.md` = `probe-scrape.md` etc.), `bot-webhooks.md` (= `gap/bots-webhooks.md`), `core.telegram.org-bots-api-methods-setwebhook.md.md`, `core-datacenter.md`, `core-errors.md` (= `L3-errors.md` = `tg-errors.md`), `core-bot-faq.md` (= `authsess/bots-faq.md`), `bot-features.md` (= `bot-features2.md`), `L3-mtproto-spec.md`, `authsess/core-mtproto.md`, `authsess/telethon-botapi-vs-mtproto.md`.

**Exactly-once theory:** `a-kreps-confluent.md` (Jay Kreps, *The Exactly-Once Semantics of Apache Kafka*), `a-kafka-docs.md`, `b-idempotent-consumer.md`, `c-outbox.md`, `_kleppmann-index.md`, `_msio-index.md`.

**Client implementations (source, read as code):** `ptb-1.md` (python-telegram-bot `Updater`), `ptb-2.md`, `ptb-3.md`, `aio-1.md` (aiogram `Dispatcher`), `aio-2.md`, `mt-1.md` (Telethon `TelegramBaseClient`), `mt-3.md` (Telethon `UserMethods._call`), `mt-6.md` (Pyrogram `Client`).

**Client documentation:** `gap/grammy-advanced-reliability.md`, `gap/grammy-plugins-runner.md`, `gap/grammy-plugins-auto-retry.md`, `lib-telethon-faq.md`, `lib-pyrogram-faq.md`.

**Primary-source maintainer statement:** `gap/tgbotapi-126.md`.

### 0.2 Dead captures in the on-disk set (checked, found empty)

These are named in the brief but contain no content. `core.telegram.org` answers **HTTP 200 with a "Page not found" body** for dead URLs, so a status check alone will not catch them; the body must be matched.

| Capture | Size | Actual content |
| --- | --- | --- |
| `L3-tdlib-update.md` | 1490 B | 404 body |
| `L3-flood.md`, `L3-req2.md`, `L3-req3.md`, `L3-request.md`, `L3-sendrecv.md`, `L3-unreliable.md` | 1.5–1.6 KB | 404 body |
| `core-flood.md`, `core-rate-messages.md`, `core-spam.md`, `core-sendBroadcast.md` | 1.2–1.3 KB | 404 body |
| `gap-flood.md` | 465 B | 404 body |
| `gap-broadcasts.md` | 55 B | `404 Not Found: no markdown version exists at this URL.` |
| `api-webhooks.md`, `tg-webhooks-api.md` | 55–67 B | `{"ok":false,"error_code":404,"description":"Not Found"}` |
| `telegraf-1.md` … `telegraf-4.md`, `telegraf-pkg.md` | 14 B each | `404: Not Found` |
| `b-kleppmann.md` | 290 B | S3 `NoSuchKey` — `martin.kleppmann.com/2017/06/23/please-stop-calling-databases-distributed.html` no longer exists |
| `c-idempotent-receiver.md`, `c-inbox.md` | 284 B / 620 B | `NoSuchKey` / GitHub Pages 404 |
| `_brooker-index.md` | 146 B | empty site |
| `a-naef.md` (= `a-narkhede.md`) | 51935 B | **not empty but useless** — pure Confluent site chrome, zero article body |
| `lib-pyrogram-faq.md` | 6279 B | table of contents only; every FAQ body is client-side rendered and was not captured |

Two of these matter to this domain specifically: **`core.telegram.org/api/flood` does not exist** (confirmed by the sibling document `2026-10-17-research-limits-bans.md`, and I re-confirmed the 404 body myself), so there is **no official FloodWait semantics page** — FloodWait is documented only in fragments (the RPC error database, and the Bot API FAQ). And **Kleppmann's own writing on exactly-once was never captured**; the theory section below therefore rests on Kreps, microservices.io, and Telegram's own maintainer, which is a stronger basis anyway.

### 0.3 Gap-fills run for this document (4, all narrow)

| Gap | Action | Result |
| --- | --- | --- |
| `tdlib/telegram-bot-api` issue **#126** — the canonical maintainer statement on why a Telegram bot cannot have exactly-once, referenced *by name* in grammY's own docs | `firecrawl scrape` | ✅ `gap/tgbotapi-126.md`, 14808 B, full thread |
| `core.telegram.org/mtproto/description` — retransmission / ack / `msg_id` dedup rules, referenced *by name* in every MTProto reference implementation | `firecrawl scrape` | ✅ `gap/mtproto-description.md`, 24881 B |
| `core.telegram.org/api/flood` — presumed FloodWait semantics page | `firecrawl scrape` | ❌ genuine 404 body, 1537 B. Not a usable source; FloodWait is sourced from §G-21 instead. |
| Telegraf `plugins/inputs/telegram` + Telethon `telethon/_updates.py` | `firecrawl scrape`, `curl`, developer-index | ❌ all 404 / unauthorised. See the two gaps declared in §8. |

---

## 1. The distinction that governs the whole domain

This is the most valuable thing in the document, so it comes before any requirement.

### 1.1 What Telegram's documentation actually GUARANTEES

| # | Guarantee, in Telegram's own words | Source |
| --- | --- | --- |
| **A** | "In order to apply all updates in precise order and to guarantee that no update is missed or applied twice there is `seq` attribute in `Updates` constructors, and `pts` (with `pts_count`) or `qts` attributes in `Update` constructors. The client must use those attributes values in combination with locally stored state to correctly apply incoming updates." | `core.telegram.org/api/updates` · `L3-updates.md` |
| **B** | "each update will be delivered via only **one** of the currently active sessions, chosen randomly." — for parallel MTProto sessions | `core.telegram.org/api/updates`, `core.telegram.org/api/datacenter#parallel-sessions` |
| **C** | "Bot API guarantees that an update about the same event will be received with a fixed `update_id` until its delivery isn't confirmed." | `levlam` (Contributor, `tdlib/telegram-bot-api`) · `gap/tgbotapi-126.md` |
| **D** | "the server will resend not-yet acknowledged content-related messages to a new connection if the current connection is closed and then re-opened" | `core.telegram.org/mtproto/description#content-related-message` · `gap/mtproto-description.md` |
| **E** | "In case of an unsuccessful request (a request with response HTTP status code different from `2XY`), we will repeat the request and give up after a reasonable amount of attempts." | `core.telegram.org/bots/api#setwebhook` · `bot-api.md` |
| **F** | "Incoming updates are stored on the server until the bot receives them either way, but they will not be kept longer than 24 hours." | `core.telegram.org/bots/api#getting-updates` · `bot-api.md` |
| **G** | "An update is considered confirmed as soon as `getUpdates` is called with an `offset` higher than its `update_id`." | `core.telegram.org/bots/api#getupdates` · `bot-api.md` |
| **H** | "Update identifiers … increase sequentially … **If there are no new updates for at least a week, then identifier of the next update will be chosen randomly instead of sequentially.**" | `core.telegram.org/bots/api#update` · `bot-api.md` |
| **I** | "`random_id` is also used by the server to deduplicate method calls … from any session of the current account at any time in the past (used `random_id`s stored by the server do **not** expire)" | `core.telegram.org/api/updates` · `L3-updates.md` |
| **J** | "All boxes are completely independent, and each pts sequence is tied to just one box." | `core.telegram.org/api/updates#message-related-event-sequences` · `L3-updates.md` |
| **K** | "Each session is identified by its own randomly generated 64-bit `session_id` … the server treats every `(auth_key_id, session_id)` pair as a separate session, with its own message identifier and sequence number space" | `core.telegram.org/api/datacenter#parallel-sessions` · `core-datacenter.md` |

### 1.2 What is merely OBSERVED PRACTICE

| # | Observation | Why it is not a guarantee |
| --- | --- | --- |
| **a** | Reordering happens; a gap is often just a reordered packet. | Telegram only *hints* at this: "it may be useful to wait **up to 0.5 seconds** … as the missing updates may have been simply reordered by the server". It says *may*, gives no bound, and states no ordering guarantee exists. `L3-updates.md` |
| **b** | Webhook timeouts are ~60 s. | **Not on `core.telegram.org` at all.** The 60 s figure is aiogram's own runtime warning (`gap/` — `aio-1.md`): "Telegram is waiting for response only first 60 seconds and then re-send update." Library folklore. The documented condition is only "does not respond with `OK` in time" (`grammy.dev/advanced/reliability`). |
| **c** | Flood limit values (1 msg/s per chat, 20 msg/min per group, ~30 msg/s broadcast). | Documented as guidance, explicitly soft: "We **may** allow short bursts that go over this limit". `core.telegram.org/bots/faq` · `core-bot-faq.md` |
| **d** | Flood limits are stable enough to hardcode. | Telegram explicitly forbids the assumption: "you should make sure that it handles errors with retry policies and **does not depend on hardcoded limit values**", and "Flood limits are not raised in the test environment, and may at times be stricter." `core.telegram.org/bots/features` · `bot-features.md` |
| **e** | A 500 after a successful send. | Documented as a possibility, not a contract: "A similar issue may occur if an internal (i.e. 500) RPC error is generated by a method before the response is generated, but after the message is successfully sent to the destination." `L3-updates.md` |
| **f** | What a CDN, WAF, load balancer or reverse proxy in front of a webhook endpoint does to the POST. | **UNSOURCED.** `core.telegram.org/bots/webhooks` documents only the Telegram→origin half: IPv4, subnets `149.154.160.0/20` and `91.108.4.0/22`, ports 443/80/88/8443, TLS 1.2+, CN/SAN match, complete intermediate chain. It says nothing about intermediaries that terminate TLS, buffer, retry, or coalesce. See R-34. |

### 1.3 The one-line version

> **Telegram guarantees the *bookkeeping*, not the *delivery*.** It gives you `pts`/`qts`/`seq`/`update_id`/`msg_id`/`random_id` so you can *detect* a duplicate and *detect* a gap, and it guarantees that a retransmission keeps the same identifier. It guarantees **nothing** about how many times a message reaches your handler, in what order, or how long it will be retained. Every exactly-once claim in this space is therefore a claim about **your** code, not about Telegram's.

---

## 2. What each sequence number *is*, and what it *guarantees*

| Sequence | Scope | Is a gap detectable? | Is a duplicate detectable? | Is ordering guaranteed? | Source |
| --- | --- | --- | --- | --- | --- |
| **`seq`** — top-level `Updates` sequence, carried on `updates`/`updatesCombined` (`seq_start` … `seq`) | Account-wide, one sequence | ✅ `local_seq + 1 < seq_start` | ✅ `local_seq + 1 > seq_start` → ignore | ⚠️ **Not a delivery order.** `seq_start === 0` is "a special case for updates that aren't ordered and should just be applied immediately", and `updateShort` events are "normally … of lower priority and are broadcast to a large number of users". | `L3-updates.md` |
| **`pts` / `pts_count`** — per message-box event sequence | **One sequence per message box.** Common box (all private chats + basic groups of one user); one box per channel/supergroup | ✅ `local_pts + pts_count < pts` | ✅ `local_pts + pts_count > pts` → "the update is skipped because we've already handled this update (in fact, our current `local_pts` was set by this same update, and **it was resent twice** due to network issues or other issues)" | ⚠️ Within one box only. **Nothing across boxes.** | `L3-updates.md` |
| **`qts`** — secondary/secret sequence (secret chats, certain bot + business updates) | One common secondary box, account-wide | ✅ same rule | ✅ same rule (`qts_count` is always 1 and is not on the wire) | ⚠️ Within the secondary box only | `L3-updates.md` |
| **`version`** — basic groups, group calls | Per chat | ✅ "used similarly to `pts`/`qts` values" | ✅ same | ⚠️ per chat | `L3-updates.md` |
| **`next_offset`** — e2e conference blockchain | Per blockchain | ✅ "used similarly to `pts` values" | ✅ same | ⚠️ per blockchain | `L3-updates.md` |
| **`date`** — Unix time on `Updates` | Per packet | ❌ | ❌ | ❌ Not a sequence. | `L3-updates.md` |
| **`msg_id`** — MTProto wire-level message identifier | **Per session** (`(auth_key_id, session_id)`) | — | ✅ "if a message comes in with `msg_id` lower than all or equal to any of the stored values, the message is to be ignored" — keep last N | ⚠️ "Client message identifiers must increase monotonically (within a single session)" and a response "is not necessarily returned through the same connection that carried the original query" | `gap/mtproto-description.md` |
| **`msg_seqno`** — per-session 32-bit seqno | Per session | — | — | ⚠️ Sequence space is **per session**, so seqno is **not comparable across parallel sessions**. | `gap/mtproto-description.md`, `core-datacenter.md` |
| **Message `id`** | Common box (private + basic groups, per account); per channel/supergroup (globally stable across accounts) | ❌ **Must not be used for gap detection** | ✅ excellent primary key | ✅ "Message IDs are also used to order messages in chats (except for secret chat messages)" | `L3-updates.md` |
| **`random_id`** — outgoing-call identifier | Account-wide, peer-scoped, **never expires server-side** | — | ✅ **server-side** dedup of method calls | — | `L3-updates.md` |
| **`update_id`** — Bot API | Bot-wide, monotonic **except** after a week of silence | ✅ via `getUpdates offset` | ✅ **per Bot API's own guarantee, until confirmed** | ⚠️ "restore the correct update sequence, should they get out of order" — implies it *can* get out of order | `bot-api.md` · `gap/tgbotapi-126.md` |

### 2.1 The three traps in that table

1. **`msg_id` / `msg_seqno` are per-*session*, but `pts`/`qts`/`seq` are per-*account*.** Parallel sessions share one `pts`/`qts`/`seq` space but have disjoint `msg_id`/`msg_seqno` spaces. Conflating the two layers is the single most common MTProto client bug. **[G]** — `core.telegram.org/api/datacenter#parallel-sessions` · `core-datacenter.md`.
2. **A message-`id` gap is not a delivery gap.** Telegram is explicit: with normal `getDifference` gap filling "there's no need to worry if gaps in the message ID sequence are encountered in the local message database, as it's guaranteed that `getDifference` will deliver all relevant updates needed to fill the message database, and **message ID gaps are caused (for example) by deleted messages, and must not be 'filled'**." **[G]** — `L3-updates.md`.
3. **`update_id` is not monotonic over the lifetime of a bot.** After **a week with no new updates**, "identifier of the next update will be chosen randomly instead of sequentially." A dedup or watermark design keyed on `update_id > last_seen` silently breaks after one idle week and starts discarding a whole new range of updates. **[G]** — `core.telegram.org/bots/api#update` · `bot-api.md`. This is the single most-missed fact in the domain; see §7.

---

## 3. Requirements — state acquisition and resumption

### R-01 — Treat the local update-state tuple as one atomic unit **[G]**
**What:** `pts`, `qts`, `date`, `seq` from `updates.State` (`updates.state#a56c2a3e pts:int qts:int date:int seq:int unread_count:int`) plus one `pts` **per message box** (common, and one per channel/supergroup).
**Why it exists:** `updates.getState` is the only documented way to bootstrap, and the per-box `pts` is *not* in it. Splitting this across a crash produces a client that is simultaneously ahead on one box and behind on another, and every later gap check is then meaningless.
**Correct behaviour:** store the tuple and the per-box map in **one** durable record; write them together or not at all. On startup, treat the record as valid only if it is complete.
**Source:** `core.telegram.org/type/updates.State`, `core.telegram.org/method/updates.getState` · `tg-updates.getState.md`; `core.telegram.org/api/updates#fetching-state` · `L3-updates.md`.

### R-02 — On first login, fetch state, and never trust "initial" state **[G]**
**What:** a `updates.getState` call is mandatory on first login.
**Why it exists:** "a call to `updates.getState` has to be made to store the latest update state (**which will not be the absolute initial state, just the latest state at the current time**)."
**Correct behaviour:** call it, persist the result, and start gap filling from it. Do not synthesise a zero/initial state.
**Source:** `core.telegram.org/api/updates#fetching-state` · `L3-updates.md`.

### R-03 — On restart, call `getDifference` — and only `getDifference` **[G]**
**What:** on startup, fetch what accrued offline with `updates.getDifference`, "preferably with some flags to reduce server load".
**Why it exists:** `updates.getChannelDifference` "**does not** have to be manually called for all channels on startup"; it is triggered for you by `updateChannelTooLong` updates returned *by* the `getDifference` call. Calling it per-channel at boot is thousands of pointless RPCs.
**Correct behaviour:** one `getDifference` at boot; handle the `updateChannelTooLong` updates it returns, and only then call `getChannelDifference` for those boxes.
**Source:** `core.telegram.org/api/updates#recovering-gaps` · `L3-updates.md`.

### R-04 — On restart, also honour the 15-minute silence rule **[G]**
**What:** "Long period without updates: no updates for **15 minutes** or longer" is a documented trigger for manual difference fetching.
**Why it exists:** a silently stalled stream looks exactly like an idle chat. Telegram is telling you that idleness is not proof of sync.
**Correct behaviour:** if no update has been received for ≥15 min, run the difference path regardless of any sequence check.
**Source:** `core.telegram.org/api/updates#recovering-gaps` · `L3-updates.md`.

### R-05 — Persist the offset/pts **atomically with the work, not before it **[P]**
**What:** the accepted pattern is durable state that advances only after the effect is committed.
**Why it exists:** the official Bot API maintainer states it directly: "If the bot doesn't crash while waiting response for a request to the Bot API, **it can store state of the update handling** to avoid both issues" (both duplication and loss). Kleppmann/Richardson give the same shape: insert the message ID **inside the same transaction** as the business update, so the `INSERT` fails on a duplicate. Telethon persists per-entity update state into the session file (`mt-1.md` imports `SessionState`, `ChannelState`, `MessageBox` from `.._updates`), which is the MTProto analogue.
**Correct behaviour:** `BEGIN; apply effects; record dedup key / advance pts|offset; COMMIT;`
**Source:** `gap/tgbotapi-126.md` (levlam); `microservices.io/patterns/communication-style/idempotent-consumer` · `b-idempotent-consumer.md`; `mt-1.md`.

---

## 4. Requirements — gap detection

### R-06 — Implement the exact three-way `pts` comparison **[G]**
**What:** given local state `local_pts`, incoming `pts` and `pts_count`:
- `local_pts + pts_count === pts` → **apply**, set `local_pts = pts`
- `local_pts + pts_count > pts` → **ignore**, already applied
- `local_pts + pts_count < pts` → **gap**, repair

**Why it exists:** `pts` is "the server state **after** the new events are generated", so `pts - pts_count` is the state *before*. Any other comparison rule is wrong; e.g. `local_pts === pts` silently drops every update that carries events.
**Correct behaviour:** implement the rule verbatim. Do not "simplify" it to `pts > local_pts`.
**Source:** `core.telegram.org/api/updates#pts-checking-and-applying` · `L3-updates.md`.

### R-07 — Apply the identical rule to `qts`, `version` and `next_offset` **[G]**
**What:** `qts` uses the same algorithm with `qts_count` always 1 (and absent from the wire). `version` and `next_offset` are "used similarly to `pts`/`qts` values to deduplicate/update outdated information".
**Why it exists:** each is a dedup key for a different domain (secret/bot updates; basic groups & group calls; conference blockchain). Omitting any one leaks duplicates in that domain.
**Correct behaviour:** one shared comparator, four call sites, three different state slots.
**Source:** `core.telegram.org/api/updates#qts-secret-chats-amp-bots`, `#version-checking-and-applying`, `#next_offset-checking-and-applying` · `L3-updates.md`.

### R-08 — Implement the four-way `seq` comparison, including the `seq_start === 0` case **[G]**
**What:** `seq_start === 0` → apply immediately (explicitly "a special case for updates that aren't ordered"); `local_seq + 1 === seq_start` → apply; `local_seq + 1 > seq_start` → ignore; `local_seq + 1 < seq_start` → gap.
**Why it exists:** two failure modes if missed. Skipping `seq_start === 0` makes the client permanently out of sync with every `updateShort` packet. Treating `seq_start === 0` as a gap sends the client into an infinite repair loop.
**Correct behaviour:** apply immediately, and still record `date`; update local state with `seq` "unless it's 0".
**Source:** `core.telegram.org/api/updates#seq-checking-and-applying` · `L3-updates.md`.

### R-09 — Wait 0.5 s before declaring a gap **[G]**
**What:** on a detected gap, wait up to **0.5 seconds** for a reordered update to fill it before entering the manual repair path.
**Why it exists:** Telegram names the cause: "the missing updates may have been **simply reordered by the server**, and may arrive shortly after, filling the gap." Repairing immediately on a reordered packet converts a phantom gap into real API load and can re-order the stream you were trying to protect.
**Correct behaviour:** on gap detection, buffer and wait ≤0.5 s; proceed only "if the gap is not filled within 0.5 seconds by another incoming update".
**Caveat — [P]:** the 0.5 s is the only ordering-adjacent number Telegram publishes, and it is advisory. Do not treat it as a latency SLA.
**Source:** `core.telegram.org/api/updates#recovering-gaps` · `L3-updates.md`.

### R-10 — Detect gaps at the **transport** layer too **[G]**
**What:** MTProto clients must keep the last N received `msg_id`s and drop anything "lower than all or equal to any of the stored values"; must ignore `msg_id` more than 30 s in the future or 300 s in the past.
**Why it exists:** these are the replay-protection and out-of-order rules, stated as obligations on the receiver. They are the only *wire-level* duplicate filter Telegram documents, and they are the reason a raw `Client` still needs its own receive-side dedup even when `pts` dedup is implemented.
**Correct behaviour:** implement the last-N `msg_id` ring; implement the ±30/300 s window; verify `msg_key` and `msg_id` parity on every inbound message.
**Source:** `core.telegram.org/mtproto/description#important-checks` · `gap/mtproto-description.md`.

### R-11 — Time-sync before judging a gap **[G]**
**What:** if client clock diverges from server time, "a server may start ignoring client messages, or vice versa, because of an invalid message identifier"; the server sends a correction containing the correct time and a salt, and "the client first performs a time synchronization … and then verifies the message identifiers for correctness."
**Why it exists:** a wrong clock manufactures spurious `msg_id` rejections that look exactly like a network fault. Without sync-first, the client retries a broken path forever.
**Correct behaviour:** handle the time-correction service message, apply the offset, **then** re-evaluate identifiers. If a correction was neglected, generate a new session "to assure the monotonicity of message identifiers".
**Source:** `core.telegram.org/mtproto#time-synchronization` · `L3-mtproto-spec.md`; `gap/mtproto-description.md`.

### R-12 — Honour `updatesTooLong` / `updateChannelTooLong` as an instruction, not an error **[G]**
**What:** both mean "the number of queued updates for a message box is too large to be delivered passively through the socket" — and, importantly, they do "**not** necessarily indicate the message box size limit was reached".
**Why it exists:** conflating these two conditions is expensive. A queued-too-many condition is a normal `getDifference` call; a box-overflow condition is unrecoverable history loss with a totally different repair.
**Correct behaviour:** `TooLong` → ordinary difference fetch. `differenceTooLong` / `channelDifferenceTooLong` → §5 R-14.
**Source:** `core.telegram.org/api/updates#recovering-gaps-for-very-old-messages` · `L3-updates.md`.

---

## 5. Requirements — gap repair

### R-13 — Paginate `getDifference` on `differenceSlice` using `intermediate_state` **[G]**
**What:** `updates.differenceSlice` carries `intermediate_state`; save it and repeat with it as the current state until a non-slice result.
**Why it exists:** a large gap cannot be returned in one response. Re-calling with the *original* pts loops forever; the client must adopt the server's own intermediate watermark.
**Correct behaviour:** persist `intermediate_state` as you go — the process can die mid-pagination — and keep calling until `difference`/`differenceEmpty`.
**Source:** `core.telegram.org/api/updates#recovering-gaps`, `core.telegram.org/type/updates.Difference` · `L3-updates.md`, `tg-updates.getDifference.md`.

### R-14 — Handle `differenceTooLong` as permanent history loss, not a retry **[G]**
**What:** message boxes have a fixed size — "the exact size of message boxes is a server-side implementation detail that clients should not rely on, but it is usually very large, **100000 for channels and 5000000 for the common message box**". Below `latest_pts − size`, updates are gone forever.
**Why it exists:** the failure mode here is **silent data loss**, and the wrong response (retrying, or raising) hides it. Because the exact size is explicitly *not* a contract, the client must treat the threshold as opaque.
**Correct behaviour:** on `TooLong`, re-fetch the latest state for that box, restart from it, and emit a **loud, named** loss event with the abandoned range. Only then backfill history via `messages.getMessages`/`channels.getMessages` (≤200 ids per call), and track known-contiguous id ranges so a later real hole is distinguishable from a deleted message.
**Source:** `core.telegram.org/api/updates#recovering-gaps-for-very-old-messages` · `L3-updates.md`.

### R-15 — Never fill a message-ID gap with `getDifference`; use `getMessages` **[G]**
**What:** the docs draw the distinction sharply. Normal gap filling: "message ID gaps … **must not be 'filled'**", because they are caused by deletions and `getDifference` is guaranteed to deliver everything relevant. Edge-case filling: `messages.getMessages` / `channels.getMessages`, which are "**not** limited by the … message box size".
**Why it exists:** using the wrong tool either fabricates messages or loops. `messages.getHistory` "**cannot** be used to fill gaps in channels/supergroups, as it is also limited by the channel message box size."
**Correct behaviour:** one repair path for sequence gaps, a different one for id holes, and never `getHistory` for channel holes.
**Source:** `core.telegram.org/api/updates#recovering-gaps-for-very-old-messages` · `L3-updates.md`.

### R-16 — Serialize per-sequence repair; buffer socket updates during it **[G]**
**What:** "Implementations also have to take care to **postpone updates received via the socket while filling gaps** in the event and Update sequences, as well as **avoid filling gaps in the same sequence**."
**Why it exists:** concurrent repair against a moving server state is the classic lost-update race: the repair returns state that the concurrent socket stream then overwrites, or vice-versa.
**Correct behaviour:** per-sequence lock; hold updates for that sequence while repairing it; let other sequences proceed. Telegram names two reference implementations: **tdlib** and **MadelineProto** (the latter using background loops instead of locks).
**Source:** `core.telegram.org/api/updates#example-implementations` · `L3-updates.md`.

### R-17 — Honour `pts_total_limit` / `limit`, and the pagination caps **[G]**
**What:** "a limit equal to `10-100` for channels and `1000-10000` otherwise". Critically: the limit "does **not** limit the total number of updates that can be fetched … it just limits the number of updates returned by each individual `getDifference` call while paginating". `pts_total_limit` makes the server return `differenceTooLong` instead of a huge diff; "If the remote pts is too big (> ~4000000), this field will default to 1000000".
**Why it exists:** omitting the limit returns multi-megabyte diffs; treating the limit as a total is the more common error and produces a client that "catches up" on paper while its database is still months behind.
**Correct behaviour:** pass the limit, and loop until a non-slice result. Interpret `differenceTooLong` as an answer, not a failure.
**Source:** `core.telegram.org/api/updates#recovering-gaps`, `core.telegram.org/method/updates.getDifference` · `L3-updates.md`, `tg-updates.getDifference.md`.

### R-18 — Do not re-poll a `final` channel difference **[G]**
**What:** "Do not re-invoke `updates.getChannelDifference` if the returned difference is `final`", except when the user is actively viewing the channel — and then re-invoke after `timeout` seconds (or 1 s if the flag is absent). Cap short-polling at **10** channels.
**Why it exists:** an unbounded `final` re-poll is a self-inflicted flood-wait generator (§7), and the server may respond by *withholding* updates: "the API **may** continue emitting passive updates **only** if the user is a member."
**Correct behaviour:** respect `final`, respect `timeout`, respect the cap of 10.
**Source:** `core.telegram.org/api/updates#recovering-gaps`, `#subscribing-to-updates-of-channels-supergroups` · `L3-updates.md`.

---

## 6. Requirements — duplicate suppression ("it arrived twice")

### R-19 — Treat Telegram's delivery as **at-least-once**, and say so **[G]**
**What:** the documented retransmission is explicit. On the MTProto side: "the server will **resend** not-yet acknowledged content-related messages to a new connection if the current connection is closed and then re-opened", and any content-related message "**must** be acknowledged". On the Bot API side: a webhook POST that does not return 2XY "we will **repeat** the request and give up after a reasonable amount of attempts". And the maintainer: Bot API "will receive with a fixed `update_id`" until confirmation — i.e. the *same* update is deliberately re-sent.
**Why it exists:** duplicates are not a bug in your code, they are the designed failure mode of a retrying transport. Kleppmann's framing applies exactly: "if after consuming a message successfully you rewind your Kafka consumer to a previous offset, you will receive all the messages from that offset to the latest one, all over again."
**Correct behaviour:** the library's own contract must state at-least-once. Anything else is a false promise.
**Source:** `gap/mtproto-description.md`, `bot-api.md`, `gap/tgbotapi-126.md`, `a-kreps-confluent.md`.

### R-20 — Deduplicate on the **documented key**, per surface **[G]**
**What:**
- **MTProto inbound updates:** the `pts`/`qts`/`seq` arithmetic (R-06…R-08). A retransmitted update carries the *same* `pts`, so `local_pts + pts_count > pts` identifies it — Telegram says so outright: "it was resent twice due to network issues or other issues".
- **MTProto wire:** the `msg_id` last-N ring (R-10).
- **Bot API:** `update_id`. Bot API's own guarantee is that the id is stable "until its delivery isn't confirmed" — that stability *is* the dedup guarantee.
**Why it exists:** each surface has exactly one stable key, and they are not interchangeable. There is no universal "Telegram message id" for dedup: channel message ids are stable across accounts, common-box ids are not; secret-chat messages have no monotonic id at all (`random_id` + `seq_no`).
**Correct behaviour:** pick the right key per surface, and document which one you picked.
**Source:** `L3-updates.md`, `gap/mtproto-description.md`, `gap/tgbotapi-126.md`.

### R-21 — Mark the dedup key **after** success, never before **[G]**
**What:** the write of the dedup key must be in the same commit as the effect, and that commit must follow successful processing.
**Why it exists:** marking before processing turns every crash into silent data loss; marking in a separate transaction after processing turns every crash into a duplicate. Richardson's formulation is the exact shape: after starting the transaction, insert the message ID — "the `INSERT` will fail if the message has been already processed successfully", so the rollback is automatic. Kleppmann's outbox gives the same answer for the outbound side: "if the database transaction commits then the messages must be sent. Conversely, if the database rolls back, the messages must not be sent."
**Correct behaviour:** `BEGIN → effects → dedup-key insert → COMMIT`. A unique constraint on the key is the mechanism; an in-memory set is not.
**Source:** `b-idempotent-consumer.md`, `c-outbox.md`, `gap/tgbotapi-126.md`, `a-kreps-confluent.md`.

### R-22 — Make handlers **idempotent**, because "arrived twice" cannot be eliminated upstream **[G]**
**What:** "a consumer must be idempotent: the outcome of processing the same message repeatedly must be the same as processing the message once."
**Why it exists:** dedup catches the *second* copy, but only if the dedup store survived. If the dedup store is in memory, in a cache, or in a transaction that rolled back, the duplicate reaches the handler. And the handler's side effects are frequently irreversible: the Bot API maintainer is explicit that Telegram will not dedup them for you — "these calls can consist from a lot of other calls, which use a lot of other calls, any of which may fail. Telegram clients are able to deduplicate only message sending itself."
**Correct behaviour:** design every handler so running it twice is indistinguishable from running it once. Where that is impossible, the handler must own a durable idempotency key.
**Source:** `b-idempotent-consumer.md`, `gap/tgbotapi-126.md`.

### R-23 — Carry a **stable** idempotency key for outbound effects **[G]**
**What:** `random_id` is Telegram's own answer, and it is strong: "if the client attempts invoking a method passing a `random_id` which was already used by a previous method call … towards the same peer, from any session of the current account at any time in the past (used `random_id`s stored by the server do **not** expire), the method call will simply **return the messages generated by the previous method call, instead of sending a new message**". In-flight duplicates get `RANDOM_ID_DUPLICATE`.
**Why it exists:** this is the one place where exactly-once *is* available end-to-end, and it is deliberately narrow: send-level only, peer-scoped, and the maintainer warns that "incorrect use of this feature can lead to much worse consequences than a very-very rare message duplication."
**Correct behaviour:** derive `random_id` deterministically from `(update identity, effect ordinal)` — KnorpelSenf's own proposal in the issue — persist it with the dedup key, and never regenerate on retry. Note the one carve-out: "live drafts … `random_id`s **can** and often **must** be reused"; and `messages.requestEncryption` always errors on a duplicate.
**Source:** `core.telegram.org/api/updates` · `L3-updates.md`; `gap/tgbotapi-126.md`.

### R-24 — Resolve the lost-response case with `updateMessageID`, not with guessing **[G]**
**What:** if the MTProto session dies between a method call and its response, "the method call response is lost and cannot be recovered … the client won't be able to mark the `messages.sendMessage` as successfully executed, and will (wrongly) mark the message as not sent (even if the actual message is delivered, **leading to two copies of the same message** appearing in the chat, one successfully sent, and one marked as not sent)". `updateMessageID#4e90bfd6 id:int random_id:long` closes this: it is "delivered as a normal update, and even if the method response that generated it gets lost, it will eventually be re-delivered using the update handling logic".
**Why it exists:** the canonical double-message bug. The `random_id`→message-id map must survive session loss; `updateMessageID` is the mechanism, and it is itself an update subject to gap repair (R-13).
**Correct behaviour:** persist the `random_id`→`updateMessageID` mapping, and reconcile it after any session-loss event rather than re-sending.
**Source:** `core.telegram.org/api/updates` · `L3-updates.md`.

### R-25 — Reconcile `updateMessageID` **before** acting on any resend intent **[G]**
**What:** on recovery, look for a pending `updateMessageID` matching your `random_id` before deciding the send failed.
**Why it exists:** the same paragraph documents the second failure mode: "A similar issue may occur if an internal (i.e. 500) RPC error is generated by a method before the response is generated, but after the message is successfully sent to the destination."
**Correct behaviour:** on any 5xx from a send, defer the "did it send?" decision to the reconciliation pass rather than resending immediately.
**Source:** `L3-updates.md`.

---

## 7. Requirements — ordering

### R-26 — Do not claim ordering across chats, and do not claim it at all for Bot API **[G]**
**What:** `seq` orders the *account-wide* `Updates` sequence; `pts` orders within **one message box**. Telegram's own words: "**All boxes are completely independent**, and each pts sequence is tied to just one box", and the docs list a separate `pts` per box as the required invariant. For `updateShort`, `seq_start === 0` means "updates that aren't ordered and should just be applied immediately"; for `updateShortMessage`/`ChatMessage`/`SentMessage`, the docs say these are "redundant but help significantly reduce the transmitted message size for **90% of the updates**" — i.e. an explicitly different, lower-fidelity path. Bot API says only that `update_id` "allows you to **restore** the correct update sequence, **should they get out of order**" — an admission that they can.
**Why it exists:** "in order" is the most over-claimed word in this domain. A library that promises "messages arrive in order" is promising something Telegram does not, at any layer, for anything spanning more than one chat.
**Correct behaviour:** promise per-chat ordering **only if you construct it**, and label it as your own guarantee, not Telegram's.
**Source:** `L3-updates.md`; `bot-api.md`.

### R-27 — Construct per-chat ordering explicitly, on a constraint key you choose **[P]**
**What:** grammY ships `sequentialize` as a first-class middleware and is candid that ordering is a client construct: "Most likely, you want to be guaranteed that messages from the same chat are processed in order … it also makes sure that your bot does not confuse the order of messages in the same chat." The constraint function returns identifier strings, and can return several — constraining by `(chat, user)` gives you "if Alice sends message in a group, and then sends a message to your bot in the private chat, then these two messages are ordered correctly."
**Why it exists:** with concurrent handlers, Telegram's `seq` order is the order you *received* them, not the order you *finish* them. Without an explicit sequencer, two handlers in one chat can commit in reverse.
**Correct behaviour:** provide an ordering primitive with an explicit, documented default constraint key (chat), allow extending it, and be explicit that it is an application-level guarantee that holds only as long as one sequencer instance is alive.
**Source:** `grammy.dev/plugins/runner` · `gap/grammy-plugins-runner.md`.

### R-28 — Remember that `msg_seqno` is not comparable across sessions **[G]**
**What:** the server gives each `(auth_key_id, session_id)` pair "its own message identifier and sequence number space".
**Why it exists:** a client that orders by `msg_seqno` across two parallel sessions is comparing two independent counters. This is invisible in single-session testing and produces rare, unreproducible reordering in production.
**Correct behaviour:** order at the `pts`/`seq` layer (account-wide), never at the `msg_seqno` layer, when more than one session exists.
**Source:** `core.telegram.org/api/datacenter#parallel-sessions` · `core-datacenter.md`; `gap/mtproto-description.md`.

### R-29 — Do not exceed `tmp_sessions`, or you destroy the account **[G]**
**What:** the server advertises `tmp_sessions`; "The client **must not** open more concurrent sessions towards the home DC than the number specified in `tmp_sessions` … otherwise the server will terminate all sessions [with an] `AUTH_KEY_DUPLICATED` error, **which will also invalidate the authorization key, forcing the user to log in again**." With PFS on, each concurrent session needs its own temporary key.
**Why it exists:** this is the worst failure in the whole domain — a throughput optimisation that logs the user out and invalidates credentials. And because updates are randomly assigned to sessions (guarantee **B**), a wrong session count also silently splits your update stream across connections you may not all be reading.
**Correct behaviour:** read `tmp_sessions`, cap at it, default to 1, enable PFS when >1, and keep media-DC sessions (which "never carry updates") strictly separate.
**Source:** `core.telegram.org/api/datacenter#parallel-sessions` · `core-datacenter.md`.

### R-30 — Treat multi-session update assignment as non-deterministic **[G]**
**What:** with parallel sessions, "each update will be delivered via only **one** of the currently active sessions, **chosen randomly**".
**Why it exists:** a consumer that reads session A and a consumer that reads session B are each correct and each incomplete. A restart that closes one session does not cause the other to replay what it missed — Telegram believes it was delivered.
**Correct behaviour:** either one main session, or all sessions feeding one shared dedup+persist layer. Never split update consumption across independently-owned workers.
**Source:** `L3-updates.md`, `core-datacenter.md`.

### R-31 — Ignore updates arriving before the handshake completes **[G]**
**What:** "Make sure to **always ignore updates received from unencrypted connections** (i.e. before the handshake is completed)", and before login only a named allow-list may be handled (`updateLoginToken`, `updateSentPhoneCode`, `updateDcOptions`, `updateConfig`, `updateLangPack*`).
**Why it exists:** pre-handshake bytes are unauthenticated. In a `relay`/passthrough deployment this is a live injection surface, not a theoretical one.
**Correct behaviour:** hard-drop everything pre-handshake; allow-list the pre-auth update set; fail closed.
**Source:** `core.telegram.org/api/updates#subscribing-to-updates` · `L3-updates.md`.

### R-32 — Honour the documented `allowed_updates` lag **[G]**
**What:** "this parameter **doesn't affect updates created before the call** to the `setWebhook`, so unwanted updates may be received for a short period of time." Same sentence on `getUpdates`.
**Why it exists:** a handler that assumes `allowed_updates` is a hard filter will receive updates it has no handler for, immediately after a narrowing call. Telegram warns explicitly and then leaves the filtering to you.
**Correct behaviour:** treat post-change traffic as "may contain anything"; keep a catch-all sink so unknown update types are logged, not crashed on.
**Source:** `bot-api.md` (`setWebhook`, `getUpdates` `allowed_updates`).

### R-33 — Account for documented delivery **latency** on grouped update types **[G]**
**What:** for `message_reaction_count`, "The updates are grouped and can be sent with delay **up to a few minutes**". `poll` and `poll_answer` are filtered to bot-owned polls only.
**Why it exists:** a latency SLA inferred from `message` latency is wrong for some update types. If a consuming developer writes "handle within 1 second", that is a promise Telegram has already excluded.
**Correct behaviour:** per-update-type latency expectations in the docs; never promise a global real-time bound.
**Source:** `bot-api.md` (`Update` table).

---

## 8. Requirements — the delivery surfaces themselves

### R-34 — State webhook and long-polling guarantees as *different*, and know what a proxy breaks **[G]** / **[U]**
**What is documented [G]:**
- **Webhook:** HTTPS POST of a JSON-serialised `Update`; retry on non-2XY "and give up after a reasonable amount of attempts" (**E**); source subnets `149.154.160.0/20` and `91.108.4.0/22`; ports **443, 80, 88, 8443** only; IPv4 only ("IPv6 is currently not supported for webhooks"); TLS 1.2+; CN **or** SAN must match; complete intermediate chain required; `max_connections` 1–100, default 40.
- **Long polling:** `getUpdates` `limit` 1–100, default 100; `timeout` defaults to 0; updates retained "not … longer than **24 hours**" (**F**); confirmation is offset-based (**G**).
- **Mutual exclusion:** "You will not be able to receive updates using `getUpdates` for as long as an outgoing webhook is set up."

**What is NOT documented [U]:** anything about a CDN, WAF, load balancer, API gateway or reverse proxy in front of the webhook endpoint. `core.telegram.org/bots/webhooks` is entirely about the Telegram→origin leg. Buffering, body-size limits, TLS termination changing the certificate presented, retry-on-5xx from the proxy (which would multiply Telegram's own retries), and request coalescing are all **[U]** — I found no Telegram statement, and I am not going to assert one.

**Correct behaviour:** a webhook receiver must (a) validate `X-Telegram-Bot-Api-Secret-Token` **before** any parsing or side effect, (b) reply 2XY within the timeout, (c) be idempotent, and (d) survive arbitrarily many copies of the same body. Anything inserted in front of it must be declared to the operator as changing the retry topology.
**Source:** `bot-api.md`, `bot-webhooks.md`, `core.telegram.org-bots-api-methods-setwebhook.md.md`.

### R-35 — Use `secret_token` as an authentication boundary, not a formality **[G]**
**What:** `secret_token` (1–256 chars, `A-Z a-z 0-9 _ -`) is sent as `X-Telegram-Bot-Api-Secret-Token` "in every webhook request"; "The header is useful to ensure that the request comes from a webhook set by you."
**Why it exists:** the webhook URL is public knowledge to anyone who has seen your source, your config, or a proxy log. Without the header check, your endpoint accepts arbitrary attacker-supplied `Update` JSON.
**Correct behaviour:** reject on missing/mismatched header with 403 **first**, before JSON parsing. Constant-time compare. Document it as mandatory, not optional hardening.
**Source:** `core.telegram.org/bots/api#setwebhook` · `bot-api.md`, `core.telegram.org-bots-api-methods-setwebhook.md.md`.

### R-36 — Advance the `getUpdates` offset only after the batch is durably accepted **[G]**
**What:** "An update is considered confirmed as soon as `getUpdates` is called with an `offset` higher than its `update_id`", and the documented instruction is "**In order to avoid getting duplicate updates, recalculate `offset` after each server response.**"
**Why it exists:** this is a two-sided knife and the docs hand you the blade. Confirm too early → loss (Telegram forgets them; you never saw them). Confirm too late → duplication (you re-receive them). The word "confirmed" is the whole semantics of at-least-once.
**Correct behaviour:** `offset = max(received update_id) + 1`, computed after the batch is durably stored, and recomputed every response — never advanced speculatively for a batch you have not persisted.
**Source:** `bot-api.md` (`getUpdates` `offset` + Note 2).

### R-37 — Support negative offset deliberately, and warn about it **[G]**
**What:** "The negative offset can be specified to retrieve updates starting from `-offset` update from the end of the updates queue. **All previous updates will be forgotten.**"
**Why it exists:** a recovery tool that silently discards the queue is a data-loss button shaped like a recovery button. It is also the only documented way to bound a 24-hour-backlog fetch.
**Correct behaviour:** expose it; require explicit confirmation; never use it on a routine path.
**Source:** `bot-api.md`.

### R-38 — Acknowledge every content-related MTProto message, and expect resend **[G]**
**What:** "When receiving an MTProto message that is marked as content-related … the receiving party **must** acknowledge it in some way. When the receiving party is the client, this must be done through `msgs_ack` constructors." A client "**must always** mark all API-level RPC queries as content-related, or else a `bad_msg_notification` with `error_code=35` will be emitted", and must **never** mark `msgs_ack`/`msg_container`/`msg_copy`/`gzip_packed` as content-related (`error_code=34`).
**Why it exists:** failing to ack is what triggers Telegram's documented resend (guarantee **D**). A client that acks lazily has chosen at-least-once delivery by omission.
**Correct behaviour:** correct content-relatedness on every constructor, ack promptly, and treat resend as normal.
**Source:** `gap/mtproto-description.md` · `core.telegram.org/mtproto/description#content-related-message`.

### R-39 — Expose delivery health as first-class state **[G]**
**What:** `WebhookInfo` provides `pending_update_count`, `last_error_date`, `last_error_message`, `last_synchronization_error_date`, `ip_address`, `max_connections`, `allowed_updates`. `getWebhookInfo` "will return an object with the `url` field empty" when long-polling is in use.
**Why it exists:** a webhook that silently stopped delivering is indistinguishable from a quiet bot until a user complains. `last_synchronization_error_date` in particular reports a failure *inside Telegram's* delivery machinery, which no client log can see.
**Correct behaviour:** surface all seven fields; alert on `pending_update_count` growth and on non-null `last_error_*`; treat `url === ""` as an explicit mode indicator.
**Source:** `core.telegram.org/bots/api#webhookinfo` · `bot-api.md`.

### R-40 — Keep `random_id` reuse out of the ordinary path **[G]**
**What:** live drafts are the documented exception — "`random_id`s in **live drafts** can and often **must** be reused, in order to keep updating the same live draft"; and for `messages.requestEncryption`, "`RANDOM_ID_DUPLICATE` will **always** be emitted if a duplicate `random_id` is provided".
**Why it exists:** "must reuse" and "must never reuse" are both hard rules. Getting the second one wrong produces a user-visible duplicate; getting the first wrong silently breaks a streaming feature.
**Correct behaviour:** a per-method flag for reuse-permitted methods; `random_id` treated as a stable persisted identifier everywhere else.
**Source:** `L3-updates.md`.

---

## 9. Requirements — FloodWait / 429 interaction with gaps and resumption

### R-41 — Back off on `retry_after`, and never hardcode limits **[G]**
**What:** `FLOOD_WAIT_%d` is `"Please wait %d seconds before repeating the action."` (RPC error database). Bot API surfaces it as HTTP **429** with `parameters.retry_after`. Documented soft limits: "avoid sending more than one message per second" per chat ("We **may** allow short bursts"), 20 messages/minute per group, ~30 messages/second broadcast. And the explicit instruction: "you should make sure that it handles errors with retry policies and **does not depend on hardcoded limit values**", with "Flood limits are not raised in the test environment, and may at times be stricter."
**Why it exists:** `FLOOD_WAIT` is a *server-supplied duration*, not a class of error. Ignoring the number and retrying on your own schedule is both wasteful and a second flood risk. Hardcoding thresholds is forbidden by the docs.
**Correct behaviour:** sleep exactly `retry_after` (plus jitter), honouring server-supplied values only; distinguish `SLOWMODE_WAIT_%d` (per-chat slowmode — a different control) from `FLOOD_WAIT_%d`; never ship a rate constant that is not read from config.
**Source:** `core.telegram.org/api/errors` · `core-errors.md` (error database + `descriptions`); `core.telegram.org/bots/faq` · `core-bot-faq.md`; `core.telegram.org/bots/features` · `bot-features.md`. See `2026-10-17-research-limits-bans.md` for the full limits treatment.

### R-42 — Never let a FloodWait abort a gap repair **[G]** / **[P]**
**What:** the interaction is a documented collision, though the docs do not spell it out as a rule:
- `FLOOD_WAIT_%d` is emitted by essentially any method, including `messages.getHistory`, `channels.getMessages` and friends — i.e. **by the gap-repair methods themselves**.
- Bot API enforces the **10-channel short-poll cap** (R-18) precisely because over-polling is itself a flood risk.
- grammY's `auto-retry` documents the general shape: retry on `retry_after`, and on 5xx/network errors use "exponential backoff starting at 3 seconds and capped at one hour".
**Why it exists:** this is where delivery bugs hide. A repair loop that treats 429 as fatal aborts mid-pagination and leaves `intermediate_state` unpersisted → a gap that is never closed. A repair loop that treats 429 as retry-immediately makes the backlog worse.
**Correct behaviour:** gap repair is a **resumable, rate-limited job**: persist `intermediate_state` on every slice, sleep out every 429, resume from the persisted watermark on restart, and make the whole repair idempotent so re-running it is free.
**Source:** `core-errors.md`; `core.telegram.org/api/updates` · `L3-updates.md`; `grammy.dev/plugins/auto-retry` · `gap/grammy-plugins-auto-retry.md`. The "don't abort repair on 429" conclusion is **[P]** — assembled from the three, not stated by any one.

### R-43 — Distinguish a FloodWait from a slowmode wait, and from a 500 **[G]**
**What:** three distinct things live in the same numeric space: `FLOOD_WAIT_%d` ("Please wait %d seconds before repeating the action"), `SLOWMODE_WAIT_%d` ("Slowmode is enabled in this chat: wait %d seconds before sending another message **to this chat**"), and `2FA_CONFIRM_WAIT_%d`. All are RPC error code 420. Separately, a 500 "generated by a method before the response is generated, but after the message is successfully sent" is a **send** ambiguity, not a rate limit.
**Why it exists:** sleeping for `retry_after` is correct for all three, but the *recovery* differs — and treating a 500 as a clean failure produces the two-copies bug (R-24).
**Correct behaviour:** parse the error **type string**, not the numeric code; branch on type; and route 500-from-send through `updateMessageID` reconciliation rather than an immediate resend.
**Source:** `core-errors.md` (`descriptions` block); `L3-updates.md`; `gap/tgbotapi-126.md` (Telegram clients "are able to deduplicate only message sending itself").

### R-44 — Scope rate limiting per chat, not per account **[P]**
**What:** the documented Bot API limits are per-chat (1 msg/s), per-group (20/min) and account-wide (broadcast ~30/s). Telethon keys its suppression map by **constructor id**, not by chat (`r.CONSTRUCTOR_ID in self._flood_waited_requests`, with `flood_sleep_threshold` and the note "Flood waits below 3 seconds are 'ignored'" — `mt-3.md`).
**Why it exists:** a single global limiter throttles the whole account because one chat is hot. A per-constructor limiter (Telethon's approach) is the opposite error: it cannot model a per-chat limit at all.
**Correct behaviour:** keep at least two buckets — global (broadcast) and per-chat — and treat any client heuristic as advisory over the server's `retry_after`.
**Source:** `core-bot-faq.md`; `mt-3.md`. The two-bucket conclusion is **[P]**.

---

## 10. Requirements — the exactly-once question, answered

### R-45 — Do not offer exactly-once. Offer at-least-once plus idempotency **[G]**
**What Telegram says, in the maintainer's own words:**
> "Bot API guarantees that an update about the same event will be received with a fixed `update_id` until its delivery isn't confirmed. **A very complex update handling system is used in Bot API to achieve this and it is unlikely that all bot developers will be able to do something similar. In fact, most developers ignore even `update_id`, which allows to deduplicate updates.**"
> — `levlam`, Contributor, `tdlib/telegram-bot-api#126` · `gap/tgbotapi-126.md`

> "In essence, **bots cannot guarantee an _exactly once_ execution** of your middleware."
> — `grammy.dev/advanced/reliability` · `gap/grammy-advanced-reliability.md`

**The argument on the other side**, stated fairly: exactly-once *is* achievable, and Kafka proves it, but only by cooperation. Kreps: "it requires a cooperation between the messaging system itself and the application producing and consuming the messages … if after consuming a message successfully you rewind your Kafka consumer to a previous offset, you will receive all the messages from that offset to the latest one, all over again." The mechanisms are an idempotent producer ("each batch of messages sent to Kafka will contain a sequence number that the broker will use to dedupe any duplicate send … this sequence number is persisted to the replicated log") plus transactions that commit consumer offsets "in the same transaction along with the data you have processed". It works — and even then Kreps draws the boundary himself: "exactly-once semantics is guaranteed **within the scope of Kafka Streams' internal processing only**; for example, if the event streaming app written in Streams makes an RPC call to update some remote stores … the resulting side effects would not be guaranteed exactly once", because "they can only rewind their Kafka offset to reconsume and reprocess messages, but **cannot rollback the associated state in an external system**."

**Why exactly-once is unachievable here, in one sentence:** Telegram will not deduplicate your *effects*, only your *calls* (`random_id`, and only for message sending — R-23), and a bot's effects are HTTP requests to a server that has no transaction spanning them. Both authors of the framing agree: the reporter's original dilemma — "Either way, I have to decide between at-least once processing or at-most once processing of the updates" — is the real menu.

**Correct behaviour:** publish the honest contract — *at-least-once delivery, exactly-once effect* — and make the second half achievable by the consuming developer with a documented, durable dedup key that is committed with the effect. That is the pattern Telegram itself names: "it can **store state of the update handling** to avoid both issues."
**Source:** `gap/tgbotapi-126.md`; `a-kreps-confluent.md`; `gap/grammy-advanced-reliability.md`.

### R-46 — Name the non-determinism escape hatch honestly **[G]**
**What:** "The correct way to think of exactly-once guarantees for non-deterministic operations is to ensure that the output of a read-process-write stream processing operation **belongs to the subset of legal outputs** that would be produced by the combinations of legal values of the non-deterministic input."
**Why it exists:** for handlers that call out to the world (an LLM, a clock, a payment API, `time()`), replaying is not a bug — a *different legal answer* may be perfectly valid. Demanding bit-identical replay for such a handler is the wrong requirement and drives people to invent fake determinism.
**Correct behaviour:** classify handlers as deterministic-replayable vs externally-determined; for the latter, make replay **safe and detectable** (new dedup key per attempt, attempt recorded) rather than pretending replay is identity.
**Source:** `a-kreps-confluent.md`.

### R-47 — If you must offer transactional semantics, use the outbox **[G]**
**What:** store the message in the database as part of the transaction that updates the business entities; a separate relay publishes it. "If the database transaction commits then the messages must be sent. Conversely, if the database rolls back, the messages must not be sent."
**Why it exists:** and note the honest drawback, from the same source: "**The Message relay might publish a message more than once.** It might, for example, crash after publishing a message but before recording the fact that it has done so … **a message consumer must be idempotent**, perhaps by tracking the IDs of the messages that it has already processed."
**Correct behaviour:** outbox + at-least-once relay + idempotent consumer. The outbox does not remove the duplicate problem; it relocates it to a place where you can dedup on a key you control.
**Source:** `c-outbox.md`, `b-idempotent-consumer.md`.

### R-48 — Never let a handler failure be silent, and never let it be a retry storm **[P]**
**What:** the documented statement is Telegram's: "the server will also always prevent the user from doing illegal operations, by emitting an appropriate RPC error … as sometimes it is still possible to make an illegal operation, even if a local check *is* implemented", and it acknowledges "an (unavoidable!) race condition between the server sending the update and the client sending the query."
**Why it exists:** retries are the only defence, and unbounded retries become a flood-wait. `UpdateDispatcher`-style libraries resolve this by logging and continuing; grammY by "mak[ing] sure you always `await` all promises"; Telethon by `flood_sleep_threshold` and a per-constructor suppression map.
**Correct behaviour:** catch, log with the update's dedup key, continue; apply a bounded retry budget per update with backoff; never retry a webhook POST because your handler was slow — return 2XY, persist, process asynchronously.
**Source:** `core-errors.md` (Quality of life checks); `gap/grammy-advanced-reliability.md`; `mt-3.md`. The synthesis is **[P]**.

---

## 11. Client matrix — what each mature client actually does, and where it leaks

Read from source where available; library docs where not. **"Leak" = the case in which the framework hands your handler the same event twice, or hands you none.**

| Client | Mechanism | Sourced behaviour | Where it still leaks | Source |
| --- | --- | --- | --- | --- |
| **python-telegram-bot** | `Updater` polling loop; offset advanced per batch | `self._last_update_id = updates[-1].update_id + 1  # Add one to 'confirm' it`, executed **after** the whole batch is pushed onto `update_queue`. `_last_update_id` is in-memory (`self._last_update_id = 0` in `__init__`). On a non-`TelegramError` it logs "Received data was **not** processed!" and **returns without advancing the offset**, so the batch is re-fetched. Shutdown makes a final `get_updates` to confirm the queue; its own comment says "When polling for updates is restarted, updates may be fetched again." | **No dedup set at all** — it trusts offset alone. Crash between queueing and handling ⇒ **loss** (offset already advanced, queue in memory). Restart with a non-empty queue ⇒ **duplicates**, acknowledged in its own comments. Queue is unbounded in-memory, so a slow handler back-pressures into duplicates, not loss. | `ptb-1.md` (`telegram/ext/_updater.py`) |
| **aiogram** | `Dispatcher._listen_updates` async generator + `_polling` | `yield update` then `get_updates.offset = update.update_id + 1`. With `handle_as_tasks=True` (the default path) the handler is `asyncio.create_task(...)`'d and **not awaited** — so the offset advances when the task is *created*, not when it finishes. `feed_webhook_update` raises a `RuntimeWarning` if the webhook response is slow: "Telegram is waiting for response only first 60 seconds and then re-send update." | **Premature confirmation → loss**: kill the process while tasks are in flight and those updates are gone. **No `update_id` dedup** — relies on offset only. Webhook path duplicates on slow responses (60 s figure is aiogram's own, **[P]**). `tasks_concurrency_limit` bounds memory, not confirmation. | `aio-1.md` (`aiogram/dispatcher/dispatcher.py`) |
| **grammY** | `bot.start()` long-polling; `@grammyjs/runner` for concurrency | Documents the whole trade-off explicitly. Sequential: "you will never loose any updates, however, it may happen that you **re-process up to 100 updates** that you have seen before … **However, _at least once_ processing is guaranteed.**" Webhook: "**if you need to prevent processing duplicate updates, you should build your own de-duplication based on `update_id`. grammY does not do this for you.**" Runner: "the next `getUpdates` call is potentially performed before your middleware processes the first update of the current batch. Thus, the update offset is **confirmed prematurely** … up to 100 updates cannot be fetched again … **This leads to data loss**", and "the price of full concurrency is that **neither _at least once_ nor _at most once_ processing can be guaranteed**." | Leaks **by design and by documentation**, in both directions. It also documents the fix — a queue in front (two runners, source/sink) — while noting that recipe "has only been sketched but not implemented". `sequentialize` supplies per-chat ordering as an explicit user-level constraint. | `gap/grammy-advanced-reliability.md`, `gap/grammy-plugins-runner.md` |
| **Telethon** | MTProto; `telethon/_updates.py` state machine | Imports the full machinery: `from .._updates import MessageBox, EntityCache as MbEntityCache, SessionState, ChannelState`. Per-entity update state is persisted in the session file (`get_update_state`/`set_update_state`, `mt-4.md`). Flood suppression keyed by **constructor id** with `flood_sleep_threshold` and "Flood waits below 3 seconds are 'ignored'". | `_updates.py` itself was **not captured** (see §12), so the correctness of its gap machinery is **UNVERIFIED here** — the import list proves the components exist, not that they are right. Its flood suppression is per-constructor, not per-chat (R-44). | `mt-1.md`, `mt-4.md`, `mt-3.md` |
| **Pyrogram** | MTProto; forwards to `Dispatcher.updates_queue` | On receiving short constructors it *itself* calls `updates.GetDifference(pts=updates.pts - updates.pts_count, date=..., qts=-1)` — note the **`qts=-1`**, i.e. the secondary sequence is deliberately abandoned. `UpdateShortMessage` is expanded by constructing `UpdateNewMessage` from `diff.new_messages[0]`; when `diff.new_messages` is empty it falls back to `diff.other_updates[0]`. Has a `no_updates` mode that wraps calls in `InvokeWithoutUpdates`. | No `pts`/`qts` gap detection in this path — it computes `pts` arithmetic for expansion but forwards to the queue without maintaining a state machine. `qts=-1` means any secondary-sequence gap is never repaired here. | `mt-6.md` (`pyrogram/client.py`) |
| **telegraf** | `telegram` input plugin → `getUpdates` | — | **UNSOURCED.** All six telegraf captures on disk are 14-byte 404s (`telegraf-1..4.md`, `telegraf-pkg.md`) and both re-scrapes failed. Telegraf's plugin is not a Telegram client library and is not evidence for or against any guarantee. | — |

### 11.1 The pattern across all four real clients

**Nobody implements exactly-once. Two of the four lose data by design; one guarantees at-least-once and documents the duplicate cost; one pushes the decision onto you explicitly.** The state of the art is R-45: at-least-once plus idempotency, and the deduplication key is documented as the *consumer's* responsibility.

**Nobody implements it for you is not an excuse for anyone to get it wrong.** grammY says "grammY does not do this for you" and points at `update_id`. Telegram says "most developers ignore even `update_id`, which allows to deduplicate updates" and points at `random_id`. The gap is not knowledge, it is ergonomics.

---

## 12. Declared gaps — what I could NOT source

| Gap | Attempts | Consequence for this document |
| --- | --- | --- |
| **Telegraf's `telegram` input plugin source** | 5 existing captures all 404; `firecrawl scrape` of the raw URL and the tree URL returned chrome only / 14 bytes; `curl` to `raw.githubusercontent.com` returned HTTP 404 (no egress) | Row left **UNSOURCED**. No claim made about telegraf. |
| **Telethon `telethon/_updates.py`** (the actual gap/dedup engine) | Same as above, plus developer-index returned `401 Unauthorized` | Telethon's row cites only the import list and the session-state API. Its gap machinery is **asserted not verified**. |
| **`core.telegram.org/api/flood`** | Confirmed a genuine 404 by scrape; independently confirmed by sibling document `2026-10-17-research-limits-bans.md` | No official FloodWait page exists. R-41…R-44 are sourced from the RPC error database, the Bot API FAQ and Bot Features instead. **This is itself a finding:** Telegram's rate limiting is documented in fragments only, which is exactly why "do not depend on hardcoded limit values" is stated as an instruction rather than a table. |
| **Kleppmann's own EOS writing** | `_kleppmann-index.md` is his blog index (no article body); `b-kleppmann.md` is a 404 | Theory section rests on Kreps + Richardson + Telegram's maintainer, which is a stronger basis than a blog post. Noted, no action needed. |
| **Any Telegram statement about proxies/CDNs in front of a webhook** | Not present in `core.telegram.org/bots/webhooks` or anywhere else on disk | R-34 marked **[U]** for the intermediary half. I did not invent one. |
| **`lib-pyrogram-faq.md` bodies** | TOC-only capture; bodies are client-side rendered | Pyrogram's own guidance on multiple clients per account (highly relevant to R-30) is **not sourced**. Flagged as the single most valuable next capture for this domain. |

---

## 13. What a package must therefore guarantee to a consuming developer

**Falsifiable promises only.** Each is a claim you can test. If you cannot write a test for it, it is not a guarantee — it is a hope.

### 13.1 Delivery

1. **I deliver at-least-once.** Every update I hand you that Telegram considers delivered is eventually handed to your handler at least once. *Testable:* kill -9 the process at a random point in a soak test; no update is ever missing afterwards.
2. **I may hand you the same update more than once, and I will tell you when it happens.** Duplicates are a property of my transport, not a defect in your code. *Testable:* count `update_id`/`pts` occurrences across a soak; the count is documented, not zero.
3. **I never advance my confirmation state (`offset` / `pts` / `seq`) speculatively.** State advances only after the work is durably recorded. *Testable:* kill -9 between receipt and handler completion; nothing is lost.
4. **My 24-hour retention claim is Telegram's, and I surface it as an error, not a gap.** If I have been down longer, I raise a named, loud loss event. *Testable:* sleep 25 h, reconnect; you get an explicit loss report with the abandoned range.

### 13.2 Duplicates

5. **I give you a stable, documented dedup key, and it is stable *for the same event* for as long as Telegram keeps that event.** For MTProto that is the `pts`/`qts`/`seq` arithmetic; for Bot API it is `update_id`. *Testable:* replay any update I have emitted; your dedup key equals the original.
6. **I never filter on `update_id` as a monotonic watermark without handling the idle-week reset.** Telegram may choose the next `update_id` **randomly** after a week with no updates. *Testable:* idle 8 days, receive an update whose `update_id` is far below your last; it is **not** discarded. **This is the promise most packages make and cannot keep.**
7. **My dedup key is committed in the same transaction as your effect, after the effect succeeds.** Not before. Not in a separate write. *Testable:* throw an exception at the commit point; you get exactly one effect and one dedup record, or neither.
8. **For outbound sends, I give you a persistent, deterministic `random_id` and I reuse it on every retry of the same logical action.** Telegram's server then returns the original message instead of sending a second one. *Testable:* replay a send five times; the chat contains one message.
9. **I surface every `updateMessageID` so you can reconcile a lost send response instead of resending.** *Testable:* drop the response to a send; the message appears once, and reconciliation finds it.

### 13.3 Ordering

10. **I claim ordering within one chat only, and I label it as my guarantee rather than Telegram's.** Telegram orders `pts` within a message box and `seq` within an account-wide sequence; it explicitly marks some packets unordered (`seq_start === 0`). *Testable:* burst 1 000 updates in one chat; handler invocation order matches receive order.
11. **I claim no ordering across chats.** If you need it, you build it, with the constraint key you choose. *Testable:* no test asserts cross-chat order, because I make none.
12. **My per-chat ordering guarantee holds only while a single sequencer instance is alive**, and I tell you that. *Testable:* kill and restart mid-chat; the guarantee lapses and you are told it lapsed.

### 13.4 Gaps

13. **I detect a gap whenever Telegram's arithmetic says one exists, and I do it before applying anything.** *Testable:* inject a synthetic `pts` jump; a named gap event fires and nothing is applied out of order.
14. **I wait the documented 0.5 s before concluding a gap, because reordering is the common cause.** *Testable:* inject a reordering; no repair call is made.
15. **My gap repair is resumable.** State (`intermediate_state`, `pts`, offset) is persisted on every step, so a crash mid-pagination resumes instead of restarting or looping. *Testable:* kill -9 during a 100 000-update catch-up; it resumes and completes, with no duplicated rows.
16. **I distinguish the three gap classes and never confuse them:** sequence gap (→ `getDifference`), message-id hole (→ `getMessages`, and only then), and permanent history loss (→ loud loss event, never a retry). *Testable:* never fabricate a message for a deleted one; never loop on a `TooLong`.
17. **I distinguish the four triggers Telegram documents**, including the one nobody implements: 15 minutes of silence. *Testable:* idle 16 minutes with a pending offline gap; the gap is still found.

### 13.5 Rate limits and back-pressure

18. **I sleep for the server-supplied `retry_after` and I hardcode no limits.** Telegram forbids the alternative in writing. *Testable:* no rate constant exists in my source outside configuration.
19. **A FloodWait never aborts a gap repair and never corrupts repair state.** *Testable:* inject 429 during catch-up pagination; repair pauses, persists, and completes.
20. **I distinguish `FLOOD_WAIT`, `SLOWMODE_WAIT` and 5xx-from-send**, because the last one is a reconciliation problem, not a retry problem. *Testable:* inject each; each takes its documented path.

### 13.6 The promises I must explicitly NOT make

21. **Not exactly-once.** Telegram's own Bot API maintainer says the machinery is too complex for bot developers to reproduce and that "most developers ignore even `update_id`". grammY: "bots cannot guarantee an exactly once execution of your middleware."
22. **Not "no duplicates".** Telegram retransmits by design — MTProto resends unacked content-related messages on reconnect; the webhook retries non-2XY.
23. **Not "messages arrive in order".** Only within one chat, only by my own construction, only while a sequencer lives.
24. **Not "you will never miss an update".** 24-hour retention, and permanent history loss below `latest_pts − size`.
25. **Not "exactly-once for handlers with external effects."** Even Kafka draws this line: side effects outside its own transaction "would not be guaranteed exactly once", because you can rewind an offset but "cannot rollback the associated state in an external system".

### 13.7 The honest one-line contract

> **At-least-once delivery, per-chat ordering, and exactly-once *effect* — the last one only if you use the durable key I give you and commit it with your write.** Everything else is a promise I cannot make, and Telegram has told me so in writing.

---

## 14. Source index

**Primary — Telegram documentation (core.telegram.org):**
`core.telegram.org/api/updates` (L3-updates.md · tg-updates.md · core-updates.md) ·
`core.telegram.org/type/updates.State` · `core.telegram.org/method/updates.getState` (tg-updates.getState.md) ·
`core.telegram.org/method/updates.getDifference` (tg-updates.getDifference.md) ·
`core.telegram.org/api/offsets` (L3-offsets.md · tg-offsets.md · authsess/core-api-offsets.md) ·
`core.telegram.org/api/datacenter#parallel-sessions` (core-datacenter.md) ·
`core.telegram.org/bots/api` — `#getting-updates` · `#update` · `#getupdates` · `#setwebhook` · `#deletewebhook` · `#getwebhookinfo` · `#webhookinfo` (bot-api.md · core.telegram.org-bots-api-methods-setwebhook.md.md) ·
`core.telegram.org/bots/webhooks` (bot-webhooks.md · gap/bots-webhooks.md) ·
`core.telegram.org/bots/faq#broadcasting-to-users` (core-bot-faq.md · authsess/bots-faq.md) ·
`core.telegram.org/bots/features` — test environment, flood limits (bot-features.md) ·
`core.telegram.org/api/errors` — error database, `FLOOD_WAIT_%d` / `SLOWMODE_WAIT_%d` (core-errors.md) ·
`core.telegram.org/mtproto` (L3-mtproto-spec.md) ·
`core.telegram.org/mtproto/description` — `msg_id`, `msg_seqno`, content-related messages, important checks (**gap-fill** · gap/mtproto-description.md) ·
**dead, confirmed dead:** `core.telegram.org/api/flood` · `core.telegram.org/api/broadcasts` · `core.telegram.org/api/messages`

**Primary — Telegram maintainers:**
`github.com/tdlib/telegram-bot-api` issue **#126**, *Idempotence for method calls* — `levlam` (Contributor), 2021-04-28 (**gap-fill** · gap/tgbotapi-126.md) — *the single most authoritative statement in this domain*

**Exactly-once theory:**
Jay Kreps, *The Exactly-Once Semantics of Apache Kafka* (a-kreps-confluent.md) ·
`microservices.io/patterns/communication-style/idempotent-consumer` (b-idempotent-consumer.md) ·
`microservices.io/patterns/data/transactional-outbox` (c-outbox.md) ·
Apache Kafka design docs (a-kafka-docs.md — background only)

**Client implementations (source as evidence):**
python-telegram-bot `telegram/ext/_updater.py` (ptb-1.md · ptb-2.md · ptb-3.md) ·
aiogram `aiogram/dispatcher/dispatcher.py` (aio-1.md · aio-2.md) ·
Telethon `telethon/client/telegrambaseclient.py` · `users.py` · `sessions/memory.py` (mt-1.md · mt-3.md · mt-4.md) ·
Pyrogram `pyrogram/client.py` (mt-6.md)

**Client documentation:**
`grammy.dev/advanced/reliability` (gap/grammy-advanced-reliability.md) ·
`grammy.dev/plugins/runner` (gap/grammy-plugins-runner.md) ·
`grammy.dev/plugins/auto-retry` (gap/grammy-plugins-auto-retry.md) ·
`docs.telethon.dev/en/stable/quick-references/faq.html` (lib-telethon-faq.md) ·
`docs.pyrogram.org/faq/` (lib-pyrogram-faq.md — **TOC only, bodies not captured**)

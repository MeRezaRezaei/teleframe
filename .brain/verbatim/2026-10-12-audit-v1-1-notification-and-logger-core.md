You are a READ-ONLY audit lane in the PHP/Laravel package repo at /home/me/Documents/projects/teleframe (teleframe: an MTProto/Telegram mirror library for Laravel). This is a re-scoring audit of ONE Version-One capability against the CURRENT code. Do NOT modify, create, or delete ANY file. Do NOT git add/commit/push/stash/checkout. Instrument ONLY in /tmp.

## Context
The operator's Version One = SIX capabilities (V1.1-V1.6), recorded in `.brain/verbatim-goals.md` around line 1332-1450 ("Version One — the umbrella milestone"). The last scoring was 2026-09-27. Since then 386 commits landed, so the scores are STALE. Your job: determine V1.1's CURRENT honest score.

## Your capability: V1.1 — Notification / logger core
Ledger claim (V1.1 scored 93 -> 96 on 2026-09-27, Cycle 25). Its recorded state said:
- "Both named items SHIPPED and then had to be rescued twice." `237198e9` delivered the MTProto user-scope sender + real rate-limit enforcement (SLOWMODE_WAIT_x, Bot API 429 retry-after-N).
- An adversarial pass found the sender UNREACHABLE in any shipped install (grep UserScopeTransport src/ = one hit, its own class line; no config key; no production peerResolver/uploader). `4190089a` made it reachable from `teleframe.notify.transport` (default still `bot`).
- Topic misdelivery fixed: `d88e970c` found `reply_to_msg_id` sent where `reply_to:flags.0?InputReplyTo` is declared — silently dropped, so forum-topic notifications landed in General (making the topic-per-log-level registry decorative).
- What remains: "no live Telegram run, so the peer's access_hash staleness and the uploader's media shape are asserted against TLRegistry declarations and nothing else. PremiumProbe.php:88 is confirmed a DIFFERENT class — LOUD (cannot encode InputUser from scalar) and caught at :91, so it masks rather than misdelivers."

Relevant code: `src/Laravel/NotifyServiceProvider.php`, the `src/Teleframe/Notify/` (or similar) transport classes including `UserScopeTransport.php`, `src/Laravel/Notify/QueuedNotifyJob.php`, `src/Laravel/Notify/LaravelQueueNotificationQueue.php`, topic-per-log-level config, and config key `teleframe.notify.*` in `src/Laravel/config/teleframe.php`.

## What to do
1. VERIFY each ledger claim above against the CURRENT code (read the files; do not trust the ledger). For each, state VERIFIED-STILL-CLOSED / REGRESSED / CHANGED, with file:line evidence.
2. HUNT for NEW defects in the notification/logger path, in particular:
   - Any remaining silent-failure shape: a path that reports success but did nothing; a swallowed exception; a config key that exists but is never read; a class that is defined but unreachable from a shipped install (verify reachability by grepping for a real caller/config binding, not by the class line).
   - Topic-per-log-level: is every log level actually mapped to its own topic, or does any level silently collapse to General?
   - Rate limiting: is Bot API 429 `retry_after` and MTProto `SLOWMODE_WAIT_x` both actually honored, or only one? Is there an unbounded retry loop?
   - Message-length/file-size limits: are Telegram's limits actually enforced before send, or can a long message fail at the API?
   - Long content split into file + message context: does it exist and work?
   - Browser-renderable HTML: does the framework render exceptions in a browser?
3. For each defect you find, report: severity (data-loss / silent-wrong / unreachable / cosmetic), file:line, the falsifiable claim, and the MINIMAL concrete change that closes it.
4. Score V1.1 CURRENTLY on the same 0-100 scale the ledger uses, with your reasoning. If the honest score is lower than 96, say so and why.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*` (phpstan disallowedFunctionCalls).
- Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`).
- A claim you did not verify by reading code is NOT a finding. Distinguish VERIFIED (file:line) from UNVERIFIED.
- Do NOT run the full test suite (it takes ~75 min). Run only narrow targeted tests if needed, always with `timeout -k 5 <secs>`.

## Return
(1) A table: each ledger claim -> VERIFIED/REGRESSED/CHANGED + evidence; (2) each NEW defect with severity + file:line + minimal fix; (3) your CURRENT score for V1.1 out of 100 with reasoning; (4) anything you could NOT determine, stated plainly. Quote real code, never invent a line number.

I'll start by orienting in the repo and finding the notify/logger code.

`grep -n "notify" src/Laravel/config/teleframe.php` returned **nothing**. Let me verify that carefully — it's a major finding.

Config lives in a **separate** file `src/Laravel/config/notify.php`. Let me read the core files.

Now the critical reachability check — the service provider's `user_scope` transport branch:

Key finding forming. Let me verify the `PendingNotify` bypass and check remaining files.

Let me verify several suspected defects concretely with probes.

Found a significant shape. Let me verify the logger default and the offline path's queue interaction.

Let me verify a suspected high-severity issue on the attachment path.

Confirmed a likely high-severity defect. Let me verify precisely.

Let me verify several reachability and behavior questions.

Found a likely high-severity defect. Let me verify it precisely.

Let me verify the composed-message overflow claim with a runnable probe in /tmp.

Confirmed: composed message is 4844 chars > 4096 cap. Let me confirm the full path and check whether `handle()` truncates it.

Important — need to test the real `log()` path, not a hand-built job.

Found more. Let me verify the `PendingNotify` bypass and the caption-cap table bypass.

Two confirmed defects. Let me verify the caption-cap config-override bypass and the offline/return path.

Critical: verify the Bot API attachment wire shape — a local path is not uploadable.

Confirmed a major finding. Let me verify the tests are green (i.e. the defect is masked).

Let me clean up the caption-row test — my probe conflated two things.

I have everything I need. Let me confirm the file-cap hardcoding defect.

Audit complete. All findings below were verified by reading code and by executable probes in `/tmp/v11probe/` (read-only; no repo file was modified).

## (1) Ledger claims → current state

| # | Ledger claim (V1.1, Cycle 25) | Verdict | Evidence |
|---|---|---|---|
| 1 | `237198e9` shipped the MTProto user-scope sender | **VERIFIED-STILL-CLOSED** | `src/Teleframe/Notify/UserScopeTransport.php:103` implements the contract; `NotificationSender.php:94-95` builds it when a transport is injected |
| 2 | `237198e9` shipped real rate-limit enforcement — `SLOWMODE_WAIT_x` + Bot API 429 `retry_after` | **VERIFIED-STILL-CLOSED** | `RateLimitPolicy.php:100` (`WIRE_PREFIXES` includes `SLOWMODE_WAIT_`), `:264-265` (429 via code + `"[429]"`/`"too many requests"`), `:324-336` (`retryAfterSeconds`). Both honored, both bounded by `maxAttempts` (`:153`) — **no unbounded loop** |
| 3 | Adversarial pass: sender was UNREACHABLE (grep = one hit, no config key, no production resolver/uploader) | **CHANGED — now genuinely reachable** | `src/Laravel/config/notify.php:69` `'transport' => env('TELEFRAME_NOTIFY_TRANSPORT','bot')`; read at `NotifyServiceProvider.php:496`; `registerTransport()` at `:493-536` supplies real `DialogPeerResolver` (`:525`) and `MtProtoDocumentUploader` (`:532`) |
| 4 | Topic misdelivery: `reply_to_msg_id` sent where `reply_to:flags.0?InputReplyTo` is declared, silently dropped | **VERIFIED-STILL-CLOSED** | `UserScopeTransport.php:351-358` returns `['_' => 'inputReplyToMessage', 'reply_to_msg_id' => $thread]`; `TLEncoder.php:24-29` sets `flags.0` on presence. Both `sendMessage` (`:267`) and `sendMedia` (`:309`) carry it |
| 5 | Remains: no live Telegram run; peer `access_hash` staleness + uploader media shape asserted only against `TLRegistry` | **VERIFIED-STILL-CLOSED (still true)** | `DialogPeerResolver.php:56-62` and `MtProtoDocumentUploader.php:43-46` both state it in their own docblocks |
| 6 | `PremiumProbe.php:88` is a different class — LOUD, caught at `:91`, masks rather than misdelivers | **VERIFIED-STILL-CLOSED** | Probe: `TLEncoder::encodeObject('users.getFullUser', ['id'=>12345])` → `RuntimeException: TLEncoder: cannot encode InputUser from scalar`; caught at `PremiumProbe.php:91`, `probe()` returns non-premium |

The three historical rescues all held. **The ledger's *positive* findings are all still true.** The problem is what it never re-audited.

## (2) New defects

**D1 — Bot API attachment sends a bare local filesystem path. The attachment never arrives. Severity: data-loss (silent-wrong).**

`NotificationSender.php:202` puts `$params['document'] = $attachment['path']`, then `BotApiTransport.php:38` hands it to `BotClient::call()`, which posts it as **JSON** (`BotClient.php:67` → `->asJson()->post(...)`). Probe output:

```
method: sendDocument
  document => /tmp/v11probe/report-20261012-194836-app.error.html
  attach:// present in params? NO
```

Telegram's `sendDocument` accepts only a `file_id`, an HTTP URL, or `attach://<name>` **with `multipart/form-data`**. A local path is none of these; the API answers 400 and the report is lost. There is no multipart upload anywhere in the package (`grep -rn "attach://\|multipart" src/` → only schema/doc text). The MTProto path is unaffected — `MtProtoDocumentUploader` really uploads — so this hits **the default `bot` transport**, i.e. every shipped install.

The suite is green because `tests/Notify/FakeBotClient.php:51` does `file_get_contents($params['document'])`, which resolves a local path and silently models a capability the wire does not have.

*Minimal fix:* in `NotificationSender::sendWithReceipt()`, when no transport seam is present, post the attachment as multipart with the file under an `attach://` name — i.e. give `NotificationTransportContract` a `sendFile(string $method, array $params, string $path)` that `BotApiTransport` implements with `attach()`/`attach()`-style Laravel multipart and `UserScopeTransport` implements via the uploader.

**D2 — `PendingNotify` bypasses every gate: capability check, segmentation, and budget guard. Severity: silent-wrong.**

`NotifyService::to()` (`:163-172`) builds a `PendingNotify` carrying only the queue seam. `PendingNotify::send()` (`:77-83`) calls `queueContract()->enqueue($job)` directly. It never touches `CapabilityCheck`, `MessageSegmenter`, or `guardBudgets()`.

Probe, same service, same registry:
```
->to('app.error', str_repeat('x',10000))->send()
  method=sendMessage len=10047 OVER_4096=YES     <-- 10047 chars sent, cap is 4096
log() with the same 10000-char brief
  method=sendDocument len=1025                 <-- correctly split + capped
```
and:
```
pending->to() sent 5 messages to ONE chat with per_chat_rate=1/s and NO refusal
```

So the fluent surface — the one `docs/usage/notify.md:124` advertises as "Full control" — sends over-length messages that Telegram rejects, skips file+message splitting, and never enforces any rate budget. The documented budgets in `notify.php:113-120` ("enforced on every send") are false for this path.

*Minimal fix:* route `PendingNotify::send()` through `NotifyService::log()` (or extract `enqueue()`'s body into a shared method `PendingNotify` can call) so the checker, segmenter and `guardBudgets()` all run.

**D3 — Composed message exceeds Telegram's 4096 cap. Severity: silent-wrong (API rejection).**

`checkText` measures the **brief** (`NotifyService.php:137`), but `handle()` composes header + brief + metadata block (`:401-410`) and only truncates to `CAPTION_BUDGET` **when an attachment exists** (`:250`). With no attachment and metadata overflow, the composed text goes out over cap:

```
COMPOSED len=4844  (Bot API sendMessage cap = 4096)  OVER=YES
```

Reachable via `log()` when the segmenter yields no attachment but the metadata block still pushes past 4096.

*Minimal fix:* after `composeMessage()`, run `checkText($text)` and truncate to its `effective()` — or simply always truncate to the `text_message` cap, not only on the attachment branch.

**D4 — The `caption` capability row is dead config. Severity: cosmetic (silently ignored override).**

`checkCaption()` has **zero callers** (`grep` over `src/` returns nothing). `handle()` truncates to `NotifyService::CAPTION_BUDGET`, a hardcoded `1024` const (`:42`, `:250`). A host merging `['feature'=>'caption','base'=>4096,...]` sees no effect:

```
caption len with DEFAULT table (caption row = 1024): 1025
caption len with host-RAISED caption row (4096):     1025   <-- identical
```

`checkAlbum()` is likewise unused, and `media_album` is never enforced (the module sends no albums, so that one is inert rather than wrong). The `capabilities` config block documented at `notify.php:302-311` therefore has one row that provably does nothing.

*Minimal fix:* replace the `CAPTION_BUDGET` const at `:250` with `$this->checker->checkCaption($text, $status)->effective()`.

**D5 — File cap hardcoded to `'bot'` regardless of transport. Severity: cosmetic (over-restrictive).**

`NotifyService.php:191` and `:244` both call `checkFile($bytes, $status, 'bot')`. On `transport=user_scope` the applicable row is `file_upload_mtproto` (2 GiB, ×2 premium), so a legitimate 60 MiB report is refused against the bot's 50 MiB row. `transportName()` already exists (`:249`) to answer this.

*Minimal fix:* derive the transport argument from the sender (`$this->sender->transportName() === 'bot-api' ? 'bot' : 'mtproto'`), or pass it into `NotifyService` at resolve time.

**D6 — The offline marker is ACKed, not failed. Severity: silent-wrong.**

`NotifyService.php:298-307` logs at error then **`return`s** — no throw. Probe: `log() RETURNED job id 'tf-…' — no exception`. On every async driver (`LaravelQueueNotificationQueue::consume()` `:117-127`, `QueuedNotifyJob::handle()` `:102-109`) a normal return *is* success, so the job is acked, the envelope deleted, and the notification is neither retried nor dead-lettered. The `e2a994a8` fix correctly stopped the attachment being unlinked — but it converted "silent loss" into "silent loss plus a permanently orphaned temp file":

```
attachments before=1 after=2   -> offline send acked, its HTML kept on disk, nothing will clean it
```

*Minimal fix:* throw a `NotifyException` from the `_offline` branch (the marker is the contract's own failure signal) so the retry/DL machinery owns it; keep the `attachment_kept` log line.

**D7 — `truncateTo` mixes bytes and characters. Severity: cosmetic (mangled output).**

`:415` compares `strlen($value) <= $budget` (bytes) while the budget is a **character** cap and `mb_substr` cuts by characters. `:420` subtracts `strlen($marker)` (bytes, 15) from a char budget. Probe:

```
persian 900   in_chars=900  in_bytes=1800 -> out_chars=913  chars_LOST=-13
```

A 900-char Persian caption is *under* the 1024-char cap but *over* 1024 bytes, so it gets a spurious `… [truncated]` marker appended and 13 characters **added**. Same for emoji. ASCII is unaffected, which is why the suite never saw it.

*Minimal fix:* use `mb_strlen`/`mb_substr` throughout `:413-426` and measure the marker with `mb_strlen`.

## (3) Current score for V1.1

**84 / 100.**

Reasoning. The ledger's 96 was defensible against a narrower question — "are the two named deferred items shipped, reachable, and not silently misdelivering?" — and all three of those still hold (claims 1-6 all verified). But scoring against the operator's own six asks at `.brain/verbatim-goals.md:1332` (`:10-36`), two of the six are broken on the **default** transport:

- *"Telegram's message-length and file limits managed"* — the 4096 cap is exceeded on both entry points (D2, D3), and the file path never reaches Telegram at all (D1).
- *"long content split into file + message context"* — the split exists and is correct (`MessageSegmenter`), but the file half is discarded by the Bot API on every shipped install (D1), and the fluent entry point doesn't split at all (D2).

Against that, the rate-limit work is genuinely excellent — both Telegram rate-limit shapes honored, bounded, with a recorded outcome (`RateLimitPolicy`), and *"files rendered in a browser like a Laravel exception"* is real and good (`HtmlAttachment` is self-contained, escaped, dark/light, zero external refs).

The ledger also **over-credited**: it scored 96 while `checkCaption` had zero callers (D4), the budgets were bypassable (D2), and the offline marker was acked (D6). The "no live run" caveat it recorded was real, but it was measuring the wrong residual — a live run would have caught D1 on the first attachment.

I'd put it at 84 rather than lower because the architecture is sound and every failure is loud at the API rather than silent at the operator — except D6, which is the one genuinely silent loss. Above 84 would require the attachment path to work on the default transport.

## (4) What I could NOT determine

- **Whether D1 actually returns 400 from Telegram.** I proved the wire shape is invalid against the documented Bot API contract and confirmed no multipart path exists in the repo; I could not run it against live Telegram. The claim "Telegram rejects a bare local path in `document`" is inference from the spec, not an observation.
- **Whether `file_id` reuse makes D1 intermittent.** If a host pre-uploads reports and puts the id in the payload, sends would work — but nothing in the code does this, so a shipped install hits the local-path path.
- **Real `access_hash` staleness behaviour and uploader media acceptance** — unchanged from the ledger; needs a live MTProto session.
- **`_offline` on a real Bot API install.** `live_mode` gates the MTProto `Client`; I used a stub transport, so I proved `handle()`'s handling of the marker, not that a Bot-API install produces one.
- I did not run the full suite (per instructions). `tests/Notify` — 252 tests, 948 assertions, all green — was run as the narrow check, which is what establishes that D1 and D4 are masked rather than absent.

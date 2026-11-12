You are a FIX lane in the PHP/Laravel package repo /home/me/Documents/projects/teleframe (teleframe: MTProto/Telegram mirror library). You fix TWO proven defects in the NOTIFY subsystem.

## YOU OWN EXACTLY THESE FILES — touch nothing else
- `src/Teleframe/Notify/NotificationSender.php`
- `src/Teleframe/Notify/PendingNotify.php`
- `src/Teleframe/Notify/NotifyService.php`
- `src/Teleframe/Notify/BotApiTransport.php` (or wherever the Bot-API transport lives — locate it, but it must be the notify transport only)
- new/updated tests under `tests/Notify/`

A SHARED WORKTREE has ~5 other concurrent agents working on OTHER subsystems. NEVER run `git add -A`, NEVER `git commit`, NEVER `git stash`, NEVER `git checkout`/`git restore`. Other agents' changes will be in the tree; leave them alone. If you need scratch files use `/tmp` only.

## DEFECT D1 (the flagship one — highest priority)
**A notification ATTACHMENT never reaches Telegram on the default transport, because a bare local filesystem path is posted as JSON.**

`src/Teleframe/Notify/NotificationSender.php:202` does:
```php
$params['document'] = $attachment['path'];
$params['mime'] = $attachment['mime'];
$params['caption'] = $text;
$response = ($this->policy)('sendDocument', $params);
```
and the Bot API path (`BotApiTransport.php:38` -> `BotClient::call()` -> `BotClient.php:67` `->asJson()->post(...)`) posts it as **JSON**. Telegram's `sendDocument` accepts only a `file_id`, an HTTP URL, or `attach://<name>` **with `multipart/form-data`**. A local path is none of these, so the API rejects it (400) and the report is lost. There is NO multipart upload anywhere in the package (`grep -rn "attach://\|multipart" src/` returns only schema/doc text).

This hits the DEFAULT `bot` transport — i.e. every shipped install. The suite is green only because `tests/Notify/FakeBotClient.php:51` does `file_get_contents($params['document'])`, which resolves a local path and silently models a capability the wire does not have.

**Fix:** make the attachment actually reach Telegram on the Bot API transport — post it as real multipart with the file attached under an `attach://` name. Prefer introducing a transport seam that both transports implement (Bot API -> multipart attach; user_scope -> the existing `MtProtoDocumentUploader`). Keep the change minimal and in the house style. Also fix `FakeBotClient` so it can no longer silently model the wire's capability — it must fail if a caller hands it a raw local path as a document.

**You may NOT verify against live Telegram.** That is not available. Therefore your proof must be structural: assert the outgoing request is multipart with an `attach://` name and the real bytes present. State clearly in your report that the proof is structural, not a live round-trip.

## DEFECT D2
**`PendingNotify` bypasses every gate.** `NotifyService::to()` (~:163-172) builds a `PendingNotify` carrying only the queue seam; `PendingNotify::send()` (~:77-83) calls `queueContract()->enqueue($job)` directly. It never runs `CapabilityCheck`, `MessageSegmenter`, or `guardBudgets()`. Proven probe: `->to('app.error', str_repeat('x',10000))->send()` sent a 10047-char message (cap is 4096) and skipped splitting entirely, while `log()` with the same content correctly split and capped. It also sent 5 messages to one chat with `per_chat_rate=1/s` and no refusal. The budgets documented in `config/notify.php:113-120` as "enforced on every send" are FALSE for this path — and `docs/usage/notify.md:124` advertises this exact fluent surface as "Full control".

**Fix:** route `PendingNotify::send()` through the same gating path `log()` uses (extract `enqueue()`'s body into a shared method `PendingNotify` can call, so checker + segmenter + budget all run). Correct any doc that claims otherwise only if it becomes true; do not weaken a doc to match a defect.

## ALSO FIX (cheap, same subsystem, same files)
- **D3** `checkText` measures the BRIEF (`NotifyService.php:137`) but `handle()` composes header+brief+metadata (`:401-410`) and truncates to `CAPTION_BUDGET` only when an attachment exists (`:250`). Proven: composed 4844 chars sent with a 4096 cap. Truncate the composed text to the real cap on BOTH branches.
- **D4** `checkCaption()` has ZERO callers (`grep` over `src/` returns nothing); `handle()` uses a hardcoded `CAPTION_BUDGET` const at `:250`. A host's `caption` capability row provably does nothing (raising it 1024->4096 changed nothing). Wire `checkCaption()` in.
- **D6** the `_offline` branch (`NotifyService.php:298-307`) logs at error then **returns** with no throw, so on every async driver the job is ACKED: envelope deleted, never retried, never dead-lettered, AND the temp HTML is orphaned on disk forever (attachments before=1 after=2). Throw a `NotifyException` so the retry/DL machinery owns it; keep the `attachment_kept` log line.
- **D7** `truncateTo` (`NotifyService.php:413-426`) compares `strlen()` (BYTES) against a CHARACTER budget and subtracts `strlen($marker)` (15 bytes) from a char budget. Proven: a 900-char Persian caption came out as 913 chars — 13 characters ADDED plus a spurious truncation marker. Use `mb_strlen`/`mb_substr` and `mb_strlen($marker)`.
- **D5** `checkFile($bytes, $status, 'bot')` is hardcoded `'bot'` at `:191` and `:244` even when transport is `user_scope`, so a legitimate 60 MiB report is refused against the bot's 50 MiB row while `transportName()` already exists at `:249` to answer this. Derive the transport.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*` (phpstan `disallowedFunctionCalls`). The tokenizer must stay `strtr()`/`explode()`-based.
- Do NOT hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`).
- Every fix MUST come with a test that FAILS if you restore the defect (falsifiable). Say so explicitly per fix.
- Bound EVERY command with `timeout -k 5 <secs>` (10-200s). Do NOT run the full suite (~75 min).
- Do not claim a measurement you did not take.

## Gates you must run and report verbatim
- `php -l` on every file you touched
- `grep -c "preg_"` on each touched src file must be 0
- `timeout -k 5 150 php vendor/bin/phpstan analyse <your touched src files> --level=5 --no-progress` — clean
- `timeout -k 5 200 php vendor/bin/phpunit tests/Notify` — must stay green AND your new tests must be in it
- `timeout -k 5 90 php bin/standalone-smoke.php` — exit 0

## Return
(1) Each defect: what you changed, file:line, and the falsifiable test that proves it; (2) the falsifiable NEGATIVE CONTROL for at least D1 and D2 (restore the defect, show the test goes red); (3) every command with exit code, quoted output for the gates; (4) anything you could NOT fix, stated plainly rather than hidden; (5) confirmation you did NOT commit and did NOT touch files outside your list.

I'll start by exploring the codebase to understand the current state of the files I own.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: the parent chat turn was interrupted (operator STOP) and the cancellation cascaded to this delegated lane mid-fix

Now I have the full picture. Let me implement **D1** — the multipart attachment seam in `BotApiTransport`.

Now **D2** — gate `PendingNotify::send()` through the same path as `log()`.

Now the `send()`/`queue()` gate call plus the accessors `NotifyService` needs:

Now `NotifyService` — the gate binding plus **D3/D4/D5/D6/D7**:

Now **D5** (derive transport) and **D6** (throw on offline):

Now `handle()` — D3, D4, D5 and D6 together:

Now **D6** — the `_offline` branch must throw so retry/dead-letter owns it:

Now add the two helpers (`capTo`, `transportKey`) and fix **D7** (`truncateTo`):

I made an error — `capTo` used the caption row for both branches. Fixing:

Now the `FakeBotClient` guard (D1):

D2's gate is now correctly refusing a 2nd send in the same second — the premium test needs a clock seam:

All 253 green. Now the new falsifiable regression tests for **D1** and **D2**:

Two real bugs found by the tests — a typo, and `is_file()` on an `attach://` string (stream-wrapper warning). Fixing both:

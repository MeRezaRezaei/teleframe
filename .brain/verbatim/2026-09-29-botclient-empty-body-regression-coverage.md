You are an L1 IMPLEMENTATION agent in the PHP package /home/me/Documents/projects/teleframe, with a narrow brief that must be finished correctly. You may spawn L2 subagents for independent verification passes, but you do not stop until the brief is done.

HEAD is `d4d4e19f` and the working tree has ONLY the pre-existing operator `AGENTS.md` modified. Do NOT touch `AGENTS.md`. Do not `git add`/`commit`/`push`/`checkout`/`stash` — the orchestrator commits.

**YOUR BRIEF: add the missing regression test for a fix that already landed, and verify the fix's whole seam.**

`src/Bot/Services/BotClient.php` had a branch that reported `ok => true` with a synthetic `bot_result` whenever the HTTP response body was empty. Laravel's HTTP client does not throw on 5xx, so a gateway 502, an empty proxy hop, or a truncated TLS read all arrived with an empty body and were reported as a DELIVERED message. The fix gates that branch on `$response->successful()`. `tests/Bot/BotClientEmptyBodyTest.php` already exists and covers the 502, the 200-with-empty-body, a normal 200, and the 401 code.

**WHAT IS ACTUALLY MISSING — do these, in order:**

**1. THE MTPROTO SEND PATH HAS THE SAME SHAPE.** The Bot API `call()` was fixed. Now check `src/Teleframe/Notify/UserScopeTransport.php` (and any sibling that performs an MTProto send) for the same false-green pattern: any path that returns a plausible "sent" result without evidence it was sent, any empty/catch-all branch that fabricates a reply, any `catch` that turns a failure into a success shape. Use `graphify query "transport send result fabricated empty"` first, then read. **If you find the same class of defect there, fix it** and add a test. If you do not find it, SAY SO explicitly with the file:line you checked — a clean result is a real result, and I need to know it was checked rather than assumed.

**2. THE `retry(..., throw: false)` INTERACTION.** `BotClient::call()` calls `$request->retry($this->retries, 100, throw: false)` when retries are configured. `throw: false` means a 5xx is RETURNED, not thrown. Verify what the fixed code does across the retry path: does a 502 that is retried and then still 5xx-with-empty-body now throw (correct) or still fabricate success? Write a test that configures retries and a 502 and asserts the outcome. Report what you find.

**3. THE POLLER'S OFFSET.** `UpdatePollerService::pollBot()` advances `$offset` from updates in the response. With the fix in place, a fabricated `bot_result` can no longer be produced — but VERIFY there is no other path by which a failed `getUpdates` still advances the offset or processes a synthetic update. If there is one, that is a dropped-update bug: fix and test it. If not, say so with the line that proves it.

**4. A FALSIFICATION.** For each behaviour you assert, prove your test FAILS when the production behaviour is reverted. Revert by editing the ONE line, run the single test file, observe, then restore EXACTLY and verify with `git diff --stat`. Report the observed failure for each. An assertion you cannot falsify proves nothing.

**5. GATES.** `php -l` on everything you touch. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` must be CLEAN. `timeout -k 5 200 vendor/bin/phpunit tests/Bot/ tests/Notify/` green — report the FULL summary lines. Also re-run `timeout -k 5 200 vendor/bin/phpunit tests/Laravel/UpdatePollerTest.php` and report it.

**FILES YOU OWN:** `src/Bot/Services/BotClient.php`, `tests/Bot/BotClientEmptyBodyTest.php`, and — ONLY IF you find a real same-shape defect — the notify/transport file concerned plus one new test file. Touch nothing else.

**HARD CONSTRAINTS (absolute):** NEVER run the full suite or `composer verify`; long runs belong to GitLab CI. EVERY command gets a real timeout. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned and phpstan enforces it. Never open a socket, never contact Telegram, never start a server or any background process. Session strings, bot tokens and credentials are SECRETS — never print a real value, never read `.env`. Do NOT weaken an assertion to obtain green; a red test honestly reporting an unfixed bug is BETTER than a green test that proves nothing. Comment only where a constraint is non-obvious.

**REPORT (terse):** 1. Whether the MTProto send path has the same defect — with the file:line you checked, either way. 2. The retry-interaction result. 3. The poller-offset result. 4. Falsification evidence per assertion. 5. phpstan + all test result lines. 6. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by reading the files in question.

Now let me examine the existing test, the transport file, and the poller in parallel.

The fix commit also touched `src/Core/MTProto/Client.php`. Let me check that, the poller, and sibling transports.

Now the sibling transports and the poller.

Let me read the remaining send-path files and dispatch an independent audit in parallel.

While that audits, let me examine Laravel's `retry(..., throw: false)` semantics in vendor.

Laravel's `retry` confirms: with `throw: false` the final attempt RETURNS the failing response (line 1109-1111 gated on `retryThrow`). Now let me write the retry-interaction test.

6/6 green. Let me collect the L2 audit and empirically verify the poller claim.

Empirically confirmed a real poller defect. Let me check the L2 audit.

Now the falsification pass. First, revert the one-line status gate (line 83).

Both A and B falsified. Now restore and falsify C (the `throw: false` seam).

C falsified. Restoring and verifying exactness.

`src/` pristine. Now the gates, while the L2 finishes.

The L2 found a genuine false green. Let me verify its central claim myself before acting.

Let me verify the reachability claim behind the L2's point 4 myself.

HEAD advanced (orchestrator committed). Re-running gates against the new base.

## 1. MTProto send path — **NO same-shape defect**

Checked, and the specific pattern is absent. Every failure-to-success conversion in the notify chain rethrows:

- `src/Teleframe/Notify/UserScopeTransport.php:461-467` — `catch (Throwable) → log error → throw $e`
- `src/Teleframe/Notify/NotificationSender.php:216-229` — same posture
- `src/Teleframe/Notify/RateLimitPolicy.php:172-179` (non-rate-limit rethrows), `:190-207` (over-cap throws), `:230` (exhaustion throws). Its only `return $response` (`:158`) is on the no-exception path.
- `src/Teleframe/Notify/NotificationSender.php:116-125` — `dispatch()` throws when unbound, explicitly refusing to "return an empty reply that the queue would happily ack"
- `src/Teleframe/Notify/LazyUserScope.php:138-174`, `UserScopeTransport.php:303-305`, `MtProtoDocumentUploader.php:155-188` — all refuse loudly
- `src/Core/MTProto/Connection/EncryptedConnection.php:262-285` — not-connected throws; both catches rethrow; `:844` the sole success return is a decoded `rpc_result`

**`dial()`'s `is_array($result) ? $result : []` (`:460`) is dead code**, not a false green: `UserAccountScope::call()` (`src/Core/Services/UserAccountScope.php:62`), `Client::call()` (`src/Core/MTProto/Client.php:270`) and `EncryptedConnection::call()` (`:260`) are all declared `: array`, so PHP enforces it — a non-array is a `TypeError`, never a `[]`.

**One nuance you should see, and I'm not calling it the same bug.** `src/Core/MTProto/Client.php:299-305` does return a fabricated shape in offline mode (`'_'=>'rpc_result', '_offline'=>true`). I rejected it as a same-shape defect because it is *self-describing* where BotClient's was not: BotClient returned `ok => true` with **no marker at all**; this returns `_offline => true` in the payload, is documented as a non-answer at `:254-261`, is opt-in behind `live_mode` (default `false`, `src/Laravel/config/teleframe.php:87`), and is deliberately pinned as a return value at `:285-286` ("must stay a return value, not a throw"). So the marker is the contract's failure signal, not a hidden success. **However: `grep -rn "_offline" src/` returns ZERO consumers** — nothing in the notify chain inspects it, and `NotifyService.php:275-287` unlinks the attachment after any non-throwing send. In offline mode a send is therefore reported delivered *and* its retry artefact destroyed. That is a real footgun, but it is a deliberate design boundary in a file I do not own. Flagging, not touching.

## 2. Retry interaction — **correct after the fix**

`throw: false` was precisely the enabler. In `PendingRequest::sendResponse()` the final-attempt throw is gated: `if ($potentialTries > 1 && $this->retryThrow)`, so with `throw: false` an exhausted 502 is **returned** to `call()` as an ordinary response. The gate then rejects it (`successful()` false) and line 94 throws `TelegramException(502)`. **Note: `retries = 3` is the DEFAULT constructor value, so this is not an edge configuration — every default-constructed `BotClient` is on this path.**

## 3. Poller offset — **NO path on a failed `getUpdates`; but a real bug on 200-empty-body**

A failed `getUpdates` cannot advance the offset: `$offset` is only written at `UpdatePollerService.php:229`, inside the `foreach` after `call()` returned, and the `catch` at `:233-250` never touches it. Clean.

**But I found a genuine dropped-update bug, empirically confirmed, and did NOT fix it** (not in my owned files). A 200-with-empty-body `getUpdates` — the case the fix deliberately preserves as success — returns the synthetic `bot_result`, so `$response['result']` at `:225` is an assoc array, and the `foreach` at `:227` iterates it as if it were a list of updates. Measured against the real code:

```
key=bot_result type=string   offset_now=0
key=getUpdates type=string   offset_now=0
key=Array      type=array    update_id=0  offset_now=1   <-- params array, no update_id
resulting $offset = 1
```

The `params` entry has no `update_id`, so `(int)(... ?? 0)` is 0 and `max(0, 0+1)` advances the offset to 1 **with zero updates received** — `update_id 0` is silently dropped, and the params array plus two raw strings are streamed to the sink as updates. The following `processUpdate('bot_result', ...)` is a `TypeError`, swallowed by the catch as a backoff. The poller does not verify it is iterating a list of real updates. **Recommend a follow-up goal; the guard belongs in `pollBot`, and the choice between guarding there vs. not fabricating for `getUpdates` is a design call.**

## 4. Falsification

| Assertion | Reverted line | Observed |
|---|---|---|
| 502-empty-body throws | `:83` drop `&& $response->successful()` | `F` — "Failed asserting that exception of type TelegramException is thrown" |
| retry-exhausted 502 throws | same | `F` — "a 502 retried to exhaustion must not be reported as success" |
| retried request recovers | `:54` `throw: false`→`throw: true` | `E` ×2 — first 502 throws `RequestException` at `PendingRequest.php:1110` instead of retrying |

Restored and verified: `md5sum` matches the pre-falsification copy, `git status --porcelain src/` empty, `git diff --stat` shows only `AGENTS.md` (operator's) + my test file.

## 5. Gates

```
php -l tests/Bot/BotClientEmptyBodyTest.php → No syntax errors detected
phpstan analyse -c phpstan.neon.dist        → [OK] No errors          (exit 0)
phpunit tests/Bot/ tests/Notify/            → OK (256 tests, 953 assertions)
phpunit tests/Laravel/UpdatePollerTest.php  → OK (19 tests, 49 assertions)
```

Re-run against `c5291343` (HEAD advanced mid-task under me); `src/` pristine.

## 6. Not done

- **The poller 200-empty-body bug is unfixed** — blocker is `FILES YOU OWN`, which does not include `src/Laravel/Services/UpdatePollerService.php`. Proof is in §3; needs its own goal.
- `src/Core/MTProto/Client.php:299-305` `_offline` has zero consumers — not touched, deliberate design boundary in a file I don't own.

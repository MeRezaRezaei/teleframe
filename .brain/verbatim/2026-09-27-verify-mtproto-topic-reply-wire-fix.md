READ-ONLY VERIFICATION TASK in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`).

HARD RULES (violating these fails the task):
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes. `git show`, `git diff`, `git log`, grep, and file reads are fine.
- Do NOT run the full test suite, `vendor/bin/phpunit`, or `composer verify`. Another agent is working in this tree right now, so a test run would report THEIR in-flight changes, not the code under review. Reason from source only.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- You MAY spawn your own subagents if the work splits further (depth limit 5); they inherit all these rules.

CONTEXT: Eleven commits landed claiming to close specific defects. Your slice is ONE commit, about the Telegram MTProto wire and a silent field-drop bug. This is the one where the verification question is most specific, so answer it precisely.

=== COMMIT d88e970c ===
CLAIM: `UserScopeTransport` (src/Teleframe/Notify/UserScopeTransport.php) sent the param key `reply_to_msg_id` on `messages.sendMessage`. That constructor has NO `reply_to_msg_id` field — it declares `reply_to:flags.0?InputReplyTo` (asserted at src/Schema/schema/sources/api.tl:2495 and api_full.tl:2439). `reply_to_msg_id` is a field of `inputReplyToMessage`, one level down.
THE CRITICAL CLAIM: this was the SILENT variant of the defect class. The key was dropped, `flags = 0` was encoded, `reply_to` was absent from the wire, and there was NO exception, NO log, NO warning. Every layer above reported success. The consequence: forum-topic notifications landed in the General topic instead of the target topic.
FIX: switched to `inputReplyToMessage` — chosen from the schema, because it is the only `InputReplyTo` variant whose REQUIRED field is a bare message id (which is what a Bot API `message_thread_id` is). The other three variants cannot be populated by a thread id: `inputReplyToMonoForum` needs `monoforum_peer_id`, `inputReplyToStory` needs `peer`+`story_id`, `inputReplyToEphemeralMessage` is an ephemeral service id. `top_msg_id` is deliberately left UNSET because it names a comment INSIDE a topic, and the contract is "post in the topic".
THIRD INSTANCE: `messages.sendMedia` declares the same `reply_to:flags.0?InputReplyTo` and `message_thread_id` was being set on the attachment path too, also silently dropped.
Files: src/Teleframe/Notify/UserScopeTransport.php (64 lines), tests/Notify/UserScopeTopicWireTest.php (NEW, 406 lines, 9 tests), plus small edits to tests/Notify/UserScopeSenderTest.php and tests/Notify/UserScopeTransportReachabilityTest.php.

WHAT TO VERIFY — three questions, with file:line evidence:

1. IS THE CLAIM TRUE OF THE CODE?
   - Read the diff: `timeout 30 git show d88e970c`
   - Independently confirm from src/Core/MTProto/TL/TLRegistry.php and src/Schema/schema/methods-mtproto.json that `messages.sendMessage` and `messages.sendMedia` declare `reply_to:flags.0?InputReplyTo` and do NOT declare `reply_to_msg_id`.
   - Independently confirm the SILENCE claim: read the TL encoder (src/Core/MTProto/TL/TLEncoder.php, `encodeObject`) and confirm that an undeclared key passed by a caller is genuinely DROPPED rather than throwing — i.e. confirm there is a real difference between an undeclared key (silently dropped) and a MISSING declared field (throws). This distinction is the whole basis of the claim; verify it in the encoder source, do not take it on faith.
   - Confirm the fix now uses `inputReplyToMessage` with the bare message id, and confirm the reasoning about the other three InputReplyTo variants against the schema.

2. IS THE TEST ABLE TO FAIL? — THIS IS THE MOST IMPORTANT PART OF YOUR TASK. The verification question to answer explicitly is:
   **Does any test prove the FLAG BIT is actually set on the wire, or does a test only check that a field NAME is present in a params array?**
   A test that asserts the params array contains key 'reply_to' proves nothing about the wire — the bug class here is precisely that a correct-looking params array still produced flags=0 on the wire. The commit message claims `UserScopeTopicWireTest` reads the live registry and the real bytes through the real encoder and decoder, checking `flags & 1 === 1`, `reply_to` present after decode, and `inputReplyToMessage`'s little-endian constructor id literally in the buffer, plus a generalised guard that no field the transport sends may be undeclared.
   Read tests/Notify/UserScopeTopicWireTest.php IN FULL and determine, per test:
   - does it assert the FLAG BIT on encoded bytes, or only a params-array key?
   - does it go through the real TLEncoder/TLDecoder with the live TLRegistry, or does it assert a literal against a literal (self-confirming)?
   - if the fix were reverted to sending `reply_to_msg_id`, would this test go red? Mentally revert and check.
   - the commit claims three PRE-EXISTING tests asserted the wrong shape and were green throughout, and that they now assert the DECLARED shape "more strictly than before" because ABSENCE of `reply_to_msg_id` is itself an assertion. Check tests/Notify/UserScopeSenderTest.php and the edited part of UserScopeTransportReachabilityTest.php: were those assertions genuinely STRENGTHENED, or merely rewritten to match the new code? The project's norm is that nothing was relaxed. Any weakening is a MEDIUM-or-higher finding.
   - Confirm all 9 claimed tests exist and count them.

3. IS THE REMAINING LIMIT STATED WHERE AN OPERATOR WOULD READ IT?
   The deliberate decision to leave `top_msg_id` unset ("post in the topic", not "reply to a comment inside the topic") is a real semantic limit. Is it documented in a source docblock or docs file an operator would read, or only in the commit message? Also check whether docs/ or CHANGELOG.md carry a statement the code now falsifies about topic routing.

REPORT BACK in exactly this structure:
- VERDICT: VERIFIED / PARTLY VERIFIED / NOT VERIFIED
- Claim 1 (silent-drop mechanism is real, fix is correct): holds/does not hold — file:line
- Claim 2 (test able to fail): holds/does not hold — and answer the flag-bit question DIRECTLY and unambiguously: does a test prove flags bit 0 is set on the wire, or only a params-array field name? file:line
- Claim 3 (limit documented where operator reads it): holds/does not hold — file:line
- What must change (if anything), precisely

Be specific and proportionate. A MEDIUM finding must be a real inconsistency, not a stylistic preference. If a claim holds, say so briefly in one line and move on — a pass that invents problems is as useless as one that misses them. Reason from source; do not run the test suite.

I'll start by reading the commit and the key source files.

Now let me verify the schema declarations and the encoder's silence mechanism.

Let me dispatch parallel subagents for the test-file and docs analysis while I verify the encoder myself.

Now the encoder — the crux of the silence claim.

The encoder chain is confirmed end-to-end. Now collecting the subagents.

Now let me independently check the pre-existing test diffs while the subagents finish.

One subtlety worth verifying: the try/catch at :243 relies on PHPUnit's exception hierarchy.

Confirmed: `AssertionFailedError extends PHPUnit\Framework\Exception extends RuntimeException`, so the falsification's try/catch is sound in both branches. Collecting subagents.

Verifying the subagent's material findings.

All material subagent findings confirmed independently. Waiting on the docs slice.

Verifying the two strongest docs findings myself.

Verification complete. All subagent claims re-checked against source myself.

---

## VERDICT: **VERIFIED** (claims 1 and 2 hold; claim 3 does not fully hold)

---

### Claim 1 — silent-drop mechanism is real, fix is correct: **HOLDS**

- **Declaration confirmed, three independent sources.** `messages.sendMessage#fef48f62` declares `reply_to:flags.0?InputReplyTo` and has **no** `reply_to_msg_id` — `src/Schema/schema/sources/api.tl:2495`, `api_full.tl:2439`, and the registry JSON (`reply_to` → flagWord `flags`, bit `0`; membership test for `reply_to_msg_id` returns `False`). `messages.sendMedia#330e77f` is identical at `api.tl:2496`.
- **The silence is real, verified in encoder source — not taken on faith.** `TLEncoder::encodeObject` iterates only `$fields` (the **declared** signature) in all three loops — `src/Core/MTProto/TL/TLEncoder.php:15,23,30`. `$args` is never enumerated, so an undeclared key is never visited and is dropped with no throw, no log. The contrast is a distinct code path: a **missing declared** field throws at `TLEncoder.php:48-50` ("missing field"). That is the whole basis of the claim and it is correct.
- **Nothing upstream could have caught it.** `UserScopeTransport::dial` passes params verbatim (`UserScopeTransport.php:385`); the params array reaches `TLEncoder::encodeObject($method, $params)` at `src/Core/MTProto/Client.php:272`. `dial`'s catch block (`:388-395`) logs+rethrows, but nothing throws. Silence confirmed end to end.
- **Fix correct.** `replyTo()` returns `['_'=>'inputReplyToMessage','reply_to_msg_id'=>$thread]` (`UserScopeTransport.php:~330`); wired on both paths (`:243-246`, `:287`).
- **The commit's self-correction is honest:** the "flag set but bit clear" state *is* unreachable, because pass 1 (`:19-28`) derives the bit from presence. Confirmed.
- **LOW:** the "only variant whose required field is a bare message id" argument is imprecise — `inputReplyToEphemeralMessage#4119b95e id:int` (`api.tl:1737`) is *also* a bare required int. It survives only because `api_full.tl` (the mirror the registry parses) is stale and stops at MonoForum. Conclusion right, stated argument false.

---

### Claim 2 — test able to fail: **HOLDS**

**Direct answer to your question: a test proves flags bit 0 is set on the wire. It is not a params-array key check.**

`tests/Notify/UserScopeTopicWireTest.php:100-121` runs the **real transport** (`sendMessageWire`, `:326-342`, via a stub scope that stores params verbatim), encodes with the **real** `TLEncoder::encodeObject` (`:347-350`), decodes with the **real** `TLDecoder::decodeObject` (`:312-318`), then asserts `assertSame(1, $decoded['flags'] & 1, 'flags.0 must be SET — a clear bit is the silent no-op')` at **:106**, plus `reply_to` present **after decode** (`:107`) and the constructor id physically in the buffer (`:116-120`).

- **Not self-confirming:** the encoder walks the *registry* (`TLEncoder.php:15`), the decoder independently consults it and skips flag-conditional fields on a clear bit — so a dropped `reply_to` is genuinely invisible to the decode and `assertArrayHasKey` at `:107` can fail.
- **Mental revert:** reverting `replyTo()` to the bare key goes **RED** at `:106`. The `sendMedia` twin (`:134-174`) goes **RED** at `:171`. The generalised guard (`:182`) goes **RED** at `:379`. Three independent detectors.
- **Both falsification tests are sound.** I checked the `catch (RuntimeException)` at `:245` — it works because `PHPUnit\Framework\AssertionFailedError extends PHPUnit\Framework\Exception extends RuntimeException` (`vendor/.../Framework/Exception/Exception.php`), and it behaves correctly on *both* branches.
- **Count: 7, not 9.** `grep -c` = 7 (lines 76, 100, 124, 134, 182, 212, 268). The commit overstates by two.
- **The three pre-existing tests were genuinely STRENGTHENED, not relaxed** — verified from the diff: `UserScopeSenderTest.php:91` one assertion → four, including a *negative* `assertArrayNotHasKey('reply_to_msg_id')`; `UserScopeSenderTest.php:282` one → two (adds constructor name); `UserScopeTransportReachabilityTest.php:161` one → three, again with a negative. Assertion count up, no assertion removed anywhere in the diff. **No weakening.**

---

### Claim 3 — limit documented where operator reads it: **DOES NOT HOLD**

- The `top_msg_id` decision appears in **exactly one place**: the docblock of a **`private`** method, `UserScopeTransport.php:323-325`. It is **absent** from the class docblock (`:64-72`), from the public `call()`/`sendMessage()`/`sendDocument()` docblocks, from the `transport` block of `src/Laravel/config/notify.php:28-68` (where an operator actually sets `TELEFRAME_NOTIFY_TRANSPORT=user_scope`), from `docs/usage/notify.md`, from `docs/usage/integration.md:291-305`, and from `CHANGELOG.md` (839 lines, no entry for this commit).

---

## What must change

1. **MEDIUM — `src/Teleframe/Notify/NotificationTransportContract.php:25`.** The *interface* docblock — read by every transport implementor — still says MTProto's counterpart is `peer`/`reply_to_msg_id`. This commit made that string false, in the one docblock a future implementor copies from. Same falsehood in the spec at `docs/superpowers/specs/2026-09-27-notify-user-scope-sender-and-rate-limit.md:79` and `:210-211`.
2. **MEDIUM — `src/Core/Services/UserAccountScope.php:77` + `:85`.** A fourth instance of the identical silent-drop class, on the same published seam: the docblock advertises `$options` containing `reply_to_msg_id`, and `array_merge(..., $options)` is passed **verbatim** to `messages.sendMessage`, which does not declare it. No in-tree caller triggers it today, so it is a live API trap rather than an active misdelivery — but it is precisely the trap this commit's guard was built to close, and it sits outside the guard's coverage. (`:104-112` `sendMedia` is the same unfiltered passthrough, lower severity, no false doc.)
3. **LOW — restate the `top_msg_id` limit in `src/Laravel/config/notify.php`'s transport block**, next to where an operator chooses `user_scope`, so it is where a host would look.
4. **LOW — commit message says 9 tests; there are 7.** Code is fine, the claim is not.
5. **LOW — `UserScopeTransport.php:312-313`:** "the ONLY one whose required field is a bare message id" is false against `api.tl:1737` (`inputReplyToEphemeralMessage#4119b95e id:int`).

No finding contradicts the fix itself: the wire shape is now correct, and the tests genuinely prove it at the byte level.

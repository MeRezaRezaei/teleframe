READ-ONLY analysis in the PHP repo /home/me/Documents/projects/teleframe (branch main). Another agent is working in this tree: DO NOT modify/create/delete any file, DO NOT run any git command that writes, DO NOT run the test suite / phpunit / composer verify. Every bash command must be bounded with `timeout -k 5 <secs> <cmd>`. Reason from source only. `git show`, `git log`, `git diff`, grep, and file reads are fine.

GOAL: determine, precisely, whether commit d88e970c's tests are ABLE TO FAIL — i.e. whether any test proves the FLAG BIT 0 is actually set on the encoded WIRE bytes, or only that a field NAME exists in a PHP params array.

The bug class: `UserScopeTransport` sent the undeclared key `reply_to_msg_id` on `messages.sendMessage`, whose declared field is `reply_to:flags.0?InputReplyTo`. The undeclared key was silently dropped, `flags=0` was encoded, `reply_to` absent from the wire, and every layer above reported success. So a test that only asserts "the params array contains key reply_to" is worthless for this class of bug.

DO THIS:

1. Read tests/Notify/UserScopeTopicWireTest.php IN FULL (all ~406 lines). For EACH test method, report:
   - name, and what it asserts
   - does it assert the FLAG BIT on real encoded bytes (e.g. decoding a byte offset and checking `flags & 1 === 1`), or only a params-array key presence?
   - does it go through the real src/Core/MTProto/TL/TLEncoder.php + TLDecoder.php with the live TLRegistry (src/Core/MTProto/TL/TLRegistry.php loading src/Schema/schema/methods-mtproto.json), or does it compare a literal against a literal (self-confirming)?
   - file:line for the key assertion of each test.

2. MENTAL REVERT (do not actually revert anything). For each test: if `UserScopeTransport::replyTo()` were changed back to setting a top-level `reply_to_msg_id` (or `reply_to` were simply removed), would that test go RED? Say per test: RED / STAYS GREEN, and why. Be honest — a test that would stay green is the finding.

3. Confirm the commit's claim of 9 tests: count the test methods in that file exactly and report the number.

4. Check whether the tests were strengthened or merely rewritten. Use `timeout 30 git show d88e970c -- tests/Notify/UserScopeSenderTest.php tests/Notify/UserScopeTransportReachabilityTest.php` and read both files. The commit claims three pre-existing tests "asserted the wrong shape and were green throughout. They now assert the DECLARED shape, and more strictly than before: absence of reply_to_msg_id is itself an assertion. Nothing was relaxed." Verify: show the BEFORE and AFTER assertion for each changed test with file:line, and judge STRENGTHENED / MERELY-REWRITTEN / WEAKENED. Any weakening is a real finding — quote it.

5. Note whether any test uses a hardcoded constructor id for `inputReplyToMessage` (claimed `3bd4b7c2`) and whether that matches the schema in src/Schema/schema/sources/api.tl.

You MAY spawn your own subagents for further splitting (depth limit 5); they inherit all these read-only rules. Report concisely with file:line evidence. Do not run the test suite.

I'll start by reading the primary file and the supporting evidence in parallel.

Test count already looks off. Let me verify the encoder/registry path and the schema ids — dispatching parallel verifiers while I read the encoder.

Confirmed `PHPUnit\Framework\Exception extends RuntimeException`, so the catch at :245 is sound. Collecting the two verifiers now.

Key deviation found: the registry does **not** load the schema JSON. Checking precedence myself while subagent B finishes.

All three schema line references in the test's docblocks check out exactly. Re-arming the wait and checking registry provenance for `sendMessage`.

Both verifiers returned. Confirming the post-commit line numbers of the three changed tests.

## Verdict

**The file's central claim holds.** Four of its seven tests read real encoded bytes through the real `TLEncoder`/`TLDecoder`, and three of those four go RED on a mental revert. The commit message's test count does not.

---

## 1. Per-test breakdown (`tests/Notify/UserScopeTopicWireTest.php`)

The seam is faithful: `FakeUserScope::call()` stores `$params` verbatim (`tests/Notify/FakeUserScope.php:73-82`), and `UserScopeTransport::dial()` passes it untouched (`src/Teleframe/Notify/UserScopeTransport.php:385`). No renaming, no filtering. So `onlyParams()` really is the wire array.

| # | Test (line) | Asserts | Real bytes? | Revert verdict |
|---|---|---|---|---|
| 1 | `test_the_registry_declares_reply_to_and_knows_no_reply_to_msg_id_on_send_message` :76 | schema shape via `TLRegistry` | registry, no encode | **STAYS GREEN** |
| 2 | `test_the_topic_is_on_the_wire_flags_bit_set_and_reply_to_present` :100 | **`flags & 1 === 1`**, `reply_to` present after decode, ctor id in hex buffer | **YES** :106-120 | **RED** at :106 |
| 3 | `test_a_send_with_no_topic_encodes_with_the_flag_bit_clear` :124 | no topic → bit clear, no `reply_to` | YES | **STAYS GREEN** |
| 4 | `test_an_attachment_send_also_carries_the_topic_on_the_wire` :134 | `sendMedia` `flags & 1 === 1`, nested id 7 | **YES** :171-173 | **RED** at :171 |
| 5 | `test_no_field_the_transport_sends_is_undeclared_by_its_constructor` :182 | transport keys ⊆ declared fields | params array, not bytes | **RED** at :379 |
| 6 | `test_the_old_undeclared_shape_encodes_silently_with_no_reply_target` :212 | encoder drops undeclared key silently | YES, but **hand-built literal, not the transport** | **STAYS GREEN** |
| 7 | `test_dropping_the_reply_target_clears_the_flag_bit_and_fails_the_topic_assertions` :268 | negates test 2's two assertions | YES | **RED** at :271 |

**Not self-confirming.** The encoder walks the registry, never the caller's array: `TLEncoder.php:15` (`$fields = TLRegistry::signatureOf($constructor)->fields`) with every loop `foreach ($fields …)`. The decoder independently consults the registry (`TLDecoder.php:45,53`) and skips flag-conditional fields on a clear bit (`TLDecoder.php:62-64`) — so a dropped `reply_to` is genuinely invisible in the decode, and `assertArrayHasKey` at :107 can fail. Flag derivation is confirmed: seeded from `$args['flags']` at `TLEncoder.php:19-21`, then OR'd per declared-conditional-field-found at `:24-28` — exactly the behaviour test 7's docblock (:255-266) describes, and the commit's "corrected falsification" claim is honest.

Three stay-green tests, judged:
- **:76 and :124** — benign. One is the schema anchor, one is the negative control that proves the encoder isn't unconditionally setting bit 0. Neither is the bug detector and neither is claimed to be.
- **:212 is a real finding.** It is the only test that would have "gone red on the day" per its own comment (:232-234), yet it never calls the transport — it constructs the old shape as a literal at :214-219. It falsifies the *encoder*, not `UserScopeTransport`. If the transport regressed tomorrow, this test reports green and the file's headline narrative reads as if coverage exists. The actual detector is test 5.

---

## 2. Test count: **7, not 9**

`grep -c "public function test_"` → **7** (lines 76, 100, 124, 134, 182, 212, 268). The commit message overstates by two.

---

## 3. Were the pre-existing tests strengthened? **Yes — STRENGTHENED, all three.** Nothing relaxed.

**`tests/Notify/UserScopeSenderTest.php:91`**
- BEFORE: `self::assertSame(5, $params['reply_to_msg_id'], 'the topic id rides as the MTProto reply target');`
- AFTER (`:91-94`): `assertArrayNotHasKey('reply_to_msg_id', $params, …)` + `assertArrayHasKey('reply_to', …)` + `assertSame('inputReplyToMessage', $params['reply_to']['_'])` + `assertSame(5, $params['reply_to']['reply_to_msg_id'], …)`
- One assertion became four, one of which is a *negative* assertion that the old shape is now forbidden. Strictly stronger.

**`tests/Notify/UserScopeSenderTest.php:282`**
- BEFORE: `self::assertSame(4, $scope->onlyParams()['reply_to_msg_id']);`
- AFTER (`:282-283`): `assertSame(4, …['reply_to']['reply_to_msg_id'])` + `assertSame('inputReplyToMessage', …['reply_to']['_'])`
- Same value, deeper path, plus a constructor assertion. Stronger.

**`tests/Notify/UserScopeTransportReachabilityTest.php:161`**
- BEFORE: `self::assertSame(3, $sent['reply_to_msg_id'], 'the topic id rides as the MTProto reply target');`
- AFTER (`:161-163`): `assertArrayNotHasKey('reply_to_msg_id', $sent, 'undeclared field: it would be dropped by the encoder and the topic would land in General')` + `assertSame('inputReplyToMessage', …)` + `assertSame(3, …['reply_to']['reply_to_msg_id'])`
- Strongest of the three. All three remain params-array-level; that is a legitimate division of labour now that the wire level exists in the new file.

---

## 4. `3bd4b7c2` — matches, and it is used, not assumed

Hardcoded at `UserScopeTopicWireTest.php:93`. Confirmed at `src/Schema/schema/sources/api.tl:1734` and `api_full.tl:1731`:
```
inputReplyToMessage#3bd4b7c2 flags:# reply_to_msg_id:int top_msg_id:flags.0?int … = InputReplyTo;
```
`messages.sendMessage#fef48f62` at `api.tl:2495` and `messages.sendMedia#330e77f` at `api.tl:2496` also match, both with `reply_to:flags.0?InputReplyTo`. Every `.tl` line number cited in the test docblocks (:67, :92, :93) is accurate.

---

## 5. Findings the commit does not disclose

**a) The registry does NOT read `methods-mtproto.json`.** The brief's premise, and the natural reading of the test's "reads the live registry", implies the generated JSON. It does not. `TLRegistry::boot()` seeds a hardcoded `self::SCHEMA` (`TLRegistry.php:186`), then `UserScopeSchema::LINES` (`:192`), then the `.tl` mirror — and **the hand-written curated array wins on id conflicts** (`:221-225`, `continue // curated SCHEMA / UserScopeSchema win`). `messages.sendMessage`, `messages.sendMedia` and `inputReplyToMessage` all come from `src/Core/MTProto/TL/Schema/UserScopeSchema.php:450, :449, :254` — three hand-copied `.tl` lines. The JSON is read only by the private drift guard `catalogueIds()` (`TLRegistry.php:480`).

So the tests are registry-driven, but for these three constructors the registry's authority *is a hand-maintained copy of the schema line*. That inverts the file's own claim at :38-39 ("read at runtime and never hard-coded"). Mitigated but not closed: test 1 pins two literal ids plus the flag word, bit and type at `:78-93`, so a corrupted id or a wrong `reply_to` annotation goes red. What is **not** pinned is the rest of either field list.

**b) `entities` is emitted by the transport and covered by no wire test.** `UserScopeTransport.php:250` sets `entities` whenever the plan supplies any. `sendMessageWire()` (:334-337) only ever passes `chat_id`/`text`/`message_thread_id`, so the "generalised guard" at :182 covers 4 of the transport's 5 emitted `sendMessage` keys (`peer`, `message`, `random_id`, `reply_to`). An undeclared or mistyped `entities` would be dropped by `TLEncoder` with the same silence, and no test in this file would notice. `UserScopeSenderTest.php:95` asserts `entities` in the params array only. This is the same bug class, one key over.

**c) `sendDocument` sets `reply_to => null` when there is no topic.** `UserScopeTransport.php:287` passes it unconditionally, unlike `sendMessage`, which guards at `:244-246`. Both wire tests for `sendDocument` pass a topic (`:160`, `:197`), so the null path is never encoded. The bit gate at `TLEncoder.php:25` (`!== null`) means production is correct — but the file's docblock at `:123` ("Without a topic the flag word is clear") is only proven for `sendMessage`, and the null path is untested.

**d) The transport's variant-selection reasoning is wrong as written, right by luck.** `UserScopeTransport.php:312-313` claims `inputReplyToMessage` is "the ONLY one whose required field is a bare message id". `api.tl:1737` has `inputReplyToEphemeralMessage#4119b95e id:int = InputReplyTo;` — also a bare required int. The claim survives only because that constructor is absent from the stale `api_full.tl` mirror the registry parses (`api_full.tl` stops at MonoForum, :1731-1733). The conclusion is correct; the argument for it is false, and it would collapse on the next mirror refresh.

**e) Docblock line references point at a file the registry does not parse.** Citations to `api.tl:2495` / `api.tl:1734` are documentation-only; runtime parses `api_full.tl:2439` / `:1731`. Ids are identical so the assertions are sound, but `TLRegistry.php:335-350` already records a constructor (`messages.searchGlobal`) where the two genuinely diverge.

**f) Cosmetic:** `catch (RuntimeException)` at `:245` works only because `PHPUnit\Framework\Exception extends RuntimeException` (`vendor/phpunit/phpunit/src/Framework/Exception/Exception.php:43`) and `AssertionFailedError extends Exception`. Verified, and both branches behave correctly (the `fail()` path is also caught, then re-fails on the message check). Sound but broader than intended; a direct `throw` in `assertAllDeclared()` would be clearer.

---

## Bottom line

Tests 2, 4, 5 and 7 are genuine wire-level detectors and would go red on the exact defect described. The claim "able to fail" holds. The defects are in the periphery: the test count is 7 not 9; the file's own claim of never-hard-coding is undercut by the curated-schema precedence at `TLRegistry.php:221-225`; `entities` — a key the transport really emits — has zero byte-level coverage; and the "only bare-id variant" argument in the production docblock is false against `api.tl:1737`.

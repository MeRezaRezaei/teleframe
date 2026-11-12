READ-ONLY ADVERSARIAL AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD CONSTRAINTS — violating any is a failure:
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no add/commit/checkout/stash/restore/reset/apply). Allowed: `git show`, `git diff`, `git log`, `grep`, `read`, `ls`, `find`.
2. Do NOT run the full `vendor/bin/phpunit` and do NOT run `composer verify`. The tree is DIRTY (two other agents are working in it) so a test run reports their noise. Reason from source and read the test bodies.
3. EVERY command you run must be bounded: prefix with `timeout -k 5 <seconds>`. Exit 124 is a reportable named failure, not a retry loop.
4. Never ask a question you can answer by reading code.
5. You MAY spawn your own subagents (depth up to 5) and MUST wait for and collect every one before finishing.

YOUR SLICE — ONE commit, and it has a very specific weakness to hunt.

Commit d88e970c "fix(notify): forum-topic notifications were landing in General, silently"
  Claim: `messages.sendMessage` was being sent `reply_to_msg_id` where the declared constructor field is `reply_to:flags.0?InputReplyTo`. The old name was undeclared so `TLEncoder` dropped it, flags came out 0, and there was NO exception and NO log — so a notification intended for a forum topic silently landed in General.
  Files: src/Teleframe/Notify/UserScopeTransport.php, tests/Notify/UserScopeTopicWireTest.php (406 new lines), tests/Notify/UserScopeSenderTest.php, tests/Notify/UserScopeTransportReachabilityTest.php
  Inspect with: `git show d88e970c`

THE SPECIFIC QUESTION YOU MUST ANSWER (this is the heart of your slice):
  **Does any test prove the FLAG BIT (flags.0) is actually SET in the encoded bytes, or does the test only prove that a field NAME is present?**

A field being present in a PHP args array and the resulting flag bit being set are different claims. In this codebase `TLEncoder` derives the optional-field flag bit from whether the declared field is present/non-null in the args. So: does the test decode the actual encoded bytes and assert on the flags integer (or on a byte pattern), or does it merely assert that the producer class emits a key literally named `reply_to`?

Concretely, hunt for these false-green shapes:
  a) the test asserts the producer's output array `hasKey('reply_to')` — proves the caller changed, NOT that the wire is right;
  b) the test round-trips through a FAKE encoder rather than the real `src/Core/MTProto/TL/TLEncoder.php`;
  c) the test asserts the registry DECLARES a `reply_to` field (true, and true before the fix too — a useless regression test);
  d) the test never calls the production method at all, only a locally-rebuilt copy of the args;
  e) the test asserts flags on the WRONG side of the round trip, or asserts `flags === 0` somewhere, which would be a red flag.
Read the test file completely. Quote the decisive assertions with file:line. State plainly: is the flag bit proven, or only the field name?

ALSO:
1. Verify the fix is actually in the production code path (`src/Teleframe/Notify/UserScopeTransport.php`) and that the value's TYPE is right: `reply_to` must be `InputReplyTo` (e.g. `inputReplyToMessage#b922d3a7 flags:# ...`), not a bare int. A bare int under the right key would be a NEW silent bug. Check the declared constructors in `src/Core/MTProto/TL/TLRegistry.php` and the vendored `src/Schema/schema/sources/api.tl`.
2. Verify the claim "silently dropped, flags=0, no exception, no log" was TRUE of the pre-fix code. Use `git show d88e970c^:src/Teleframe/Notify/UserScopeTransport.php` and read TLEncoder's drop-on-undeclared-name behaviour. Was it really silent?
3. The commit message contains an admission: it says a first draft of the test "asserted the encoder throws when a field is present but its flag bit is clear. It does not — TLEncoder derives the bit from field presence, so that state is unreachable from the args array". Verify that reasoning is CORRECT by reading the real TLEncoder. If the encoder has a path where a field is present but the bit is clear, the commit's reasoning is wrong and the missing case is a real hole.
4. Check whether there is a LOG on the failure path now. The old failure was silent. Is there any log/warning if the topic reply cannot be set? If the fix made the wire well-formed but left a different silent-drop path, say so.
5. Check the related class `src/.../PremiumProbe.php` (the message says it is a confirmed DIFFERENT class that sends a bare int where `InputUser` is declared, throws loudly, and is caught and degrades to `unknown()`). Verify that claim: does it really throw loudly rather than misfile? A wrong loudness claim there is a finding.

REPORT FORMAT:
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — evidence (quoted real lines) — what must change.
- One-line verdict for the commit: true to its message? flag bit proven or only field name?
- Name the strongest falsification you attempted and its outcome. If an area is clean, say so and name what you tried.

I'll start by examining the commit and the relevant production code.

Test file looks substantive. Now dispatching parallel audits while I read the encoder/decoder myself.

Critical check: `FakeUserScope` is referenced but I never saw it defined in the 406-line file. Let me find it.

# Subagent report `ses_fb72e93aaffeckzyWKGmcz6X5f`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review A+B+C wave (@general subagent)
- started: 2026-08-28T14:41:19Z
- messages: 19
- tokens in/out/reasoning: 60386/12288/0

---

### Task Verdicts

**A — Legacy Cleanup: Approved**
- 8/8 inline arrays deduped to `InputUser::user()`/`InputChannel::channel()` (UserAccountScope.php:255,272,287,302,338,343,363,410); imports clean; dead config keys gone, remaining `bot_username` matches are schema spec-strings only (verified).
- (e) Wire bytes unchanged: `TLEncoder::encodeValue` casts `packLong((int)$value)` for `long` regardless of string/int input (TLEncoder.php:60), so the helper's pre-cast is byte-identical; e2e re-verified. TDD trail (int + `assertSame`) at MtprotoCryptoAndTlTest.php:123-131 confirmed.

**B — State machine + events: Approved (load-bearing, holds up)**
- (a) Termination traced: `testSliceAdoptsIntermediateState...` (requested pts 0→5, strict-forward assertion) and `testSliceWithoutProgress...` (`[0,1,2]` forced progression, 3 hole gaps, halt→stop→`ACTION_BREAK`). `adoptState` monotonicity + the `pts > requestedPts` check guarantee every slice iteration strictly advances the window; no-progress → forced `requestedPts+1`. The historic refetch-forever hole is closed.
- (b) tooLong uses `$diff['pts']` with keep-local fallback (UpdatePollerService.php:358) — no garbage; tests assert 500→99 reset and continuation from 99.
- (c) Both events use the `Event::getFacadeApplication()` guard; tested with facade app explicitly nulled (UpdatePollerTest.php:354) AND with a real swapped dispatcher (UpdateStateMachineTest.php:105).
- (d) All 4 in-repo implementors return bool (EventDispatcherSink.php:26; 3 anonymous test sinks); false-skips-callback semantics tested (UpdatePollerTest.php:369); CHANGELOG.md:24 BC note present.

**C — Scaling docs: Approved with one integration issue**
- (f) Claims verified against code: single in-flight blocking `call()` (EncryptedConnection.php:20,153), random `session_id` (:52), `parseNakedContainer` first-actionable-only (:300-330), msgs_ack transient skip (:31-37), salt mirroring (:352-356), README link (:275), runnable Crypt/`TP::fromSession` job example. Honest-limits table and roadmap ranking match code reality.

### Issues

- **I1** docs/scaling.md:99-103 — Backpressure section quotes `UpdateSinkInterface::handle(): void` (pre-B contract) while the same release changes it to `: bool`; also omits the new false-refusal semantics. Violates the doc's own "every claim reflects current code" header (line 3). C verified against pre-B state; classic parallel-wave drift. Fix before tagging.
- **I2** tests/UpdatePollerTest.php:12 — stale `use ...Exceptions\FloodWaitException;` referencing the class A deleted (only remaining reference repo-wide). Unused so it doesn't fatal, but it contradicts A's "removed the legacy import" claim and is a landmine.

### Minor

- M1 UpdatePollerService.php:357-372 — tooLong resets pts only; stale qts may cause the server to replay qts-window items (at-least-once duplicates, not loss). Deliberate and test-asserted, but worth a code comment/CHANGELOG word.
- M2 UpdatePollerService.php:303 — source `'user'` fallback (userId null) makes EventDispatcherSink label an unauthorized user flow as `bot-http`.
- M3 UpdatePollerService.php:260 — hard-coded `sleep(1)` on terminal responses adds ~6s to the suite; consider a protected hook.
- M4 src/Types/InputPeer.php:21,34 — access_hash string inconsistency A correctly left out-of-scope; schedule the follow-up.
- M5 UpdatePollerTest.php:313 — numeric source stuffed into `TelegramUpdateReceived::$botToken` (pre-existing BC overload, now test-asserted); docblock says "Bot token".

### Integration Issues
- TeleprotoClientTest dual-edit resolved correctly: A's FloodWait migration (:280-284) and B's sink signature (:361-369) are disjoint and both present.
- EventDispatcherSink source-string derivation is sound for both in-repo producers (numeric userId vs `id:token`), tested both ways plus explicit-override precedence; edge cases are M2/M5 only.
- The one real cross-task miss is I1 (B×C contract drift).

### Assessment
**Needs fixes** — B's load-bearing state machine is correct and well-tested; only blocking item is the stale `handle(): void` quote in scaling.md (one-paragraph doc edit) plus the one-line stale import, both trivial.

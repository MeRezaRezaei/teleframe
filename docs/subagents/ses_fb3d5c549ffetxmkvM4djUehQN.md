# Subagent report `ses_fb3d5c549ffetxmkvM4djUehQN`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Deep review teleproto 1.1→1.2 (@general subagent)
- started: 2026-08-29T06:17:11Z
- messages: 17
- tokens in/out/reasoning: 56640/10193/0

---

**Strengths**: Container encode is byte-for-byte MadelineProto-conformant — inner ids ≡0 mod 4 strictly increasing from the shared `nextMessageId()`, inner seqnos odd via the same counter, outer seq even/non-consuming (= `generateOutSeqNo(false)`, SeqNoHandler.php:36-43), outer id allocated after inners (WriteLoop.php:366 parity). bad_server_salt refreshes salt *before* resend with fully fresh ids (test proves both attempts). Bounds math exact (8+16N+Σbodies). Poison cap, gzip-in-batch, pre-I/O eviction tests (incl. socket-drain proof) are honest; pinned-id tests genuinely verify client bytes. Resolver digit-strict only tightens (old `sscanf %d` accepted `FLOOD_WAIT_-5`; legit `FLOOD_WAIT_0`/`SLOWMODE_WAIT_10` unaffected). phpstan clean, 247 tests green, zero `preg_`.

**Issues**
- **Critical** — `EncryptedConnection.php:560` + `:482-488`: a mid-batch `rpc_error` throws while sibling results are still unread, and `Client.php:245` deliberately keeps that connection alive — but `call()`'s `receiveDecodedResponse()` returns the **first** `rpc_result` with no `req_msg_id` matching. Next `call()` on the reused connection silently returns a leftover batch result as its own answer (wrong data; test file itself notes "call() does not check req_msg_id", line 102). Trigger is everyday (one key `FLOOD_WAIT_0`). Same-container case silently drops siblings instead — inconsistent either way. Pre-diff this was safe (never >1 outstanding). Fix: match sent msg_id in `call()` (skip/drain strays), as MadelineProto/TDLib demux everywhere.
- **Minor** — `EncryptedConnection.php:645`: direct `callBatch()` on a never-inited connection yields outer seq 0 (< inner 1,3) and skips `invokeWithLayer`; `Client::callMany` guards it, raw misuse doesn't.
- **Minor** — `Client.php:159`: validation pass double-encodes every live `call()` (triple for `callMany`'s first request); pure CPU waste on the hot path.
- **Minor** — `parseBareContainerMessages` (`:421`): trusts `count`/`body_len` without a payload-length check; truncated frame fails closed but with a misleading decode error.
- **Minor** — CHANGELOG entry sits under `[Unreleased]` though v1.2.0 is tagged; `composer test/analyse` scripts collide with composer built-ins (pre-existing; direct `php vendor/bin/*` gates green). Live e2e not run here (no credentials) — offline coverage only.

**Verdict: FIX-FIRST** — item 1 (req_msg_id demux in `call()`/stray-result handling after a failed batch) before I'd sign the tag; the rest can ride a patch.

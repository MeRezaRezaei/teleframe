# Subagent report `ses_fb512c109ffevKkMpf1M3x7Crb`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: W2 phase review (@general subagent)
- started: 2026-08-29T00:30:57Z
- messages: 11
- tokens in/out/reasoning: 30598/6737/0

---

**W2 phase review — verified against source, tests, docs, MadelineProto**

**(1) Plan adherence ✓** — `callBatch` contract exact (key⇒bytes in, key⇒result out, order re-assembled `EncryptedConnection.php:298`, empty⇒[] `:260`, 1020 `:263`, 32KB `:327`); bad_server_salt → salt refresh + whole-batch resend with fresh ids `:274-295`; poison cap `pending*3+10` `:351`; `Client::callMany` builds all bodies first (unknown method named pre-wire `Client.php:216-219`), first-call init via `call()` `:221-228` (plan's allowed shortcut); TeleprotoClient passthrough deviates from plan's "engine-only" option but plan marked it open ("?") — documented. Live gate 3/3 DC4 at the 0.6 bar ✓.

**(2) Seqno-even fix ✓ CORRECT** — Spec: non-content seqno = counter·2, counter not incremented (code 34 otherwise). MadelineProto `SeqNoHandler.php:36-43` (`generateOutSeqNo(false)` = value·2+0, no increment) applied to containers at `WriteLoop.php:379`. Teleproto `nextContainerSeqNo()` = contentCounter+1 = 2N ≡ N·2+0 — identical algebra, even, non-consuming, ≥ every inner seqno (generated after inners), and next content msg stays 2N+1 (monotonic across interleaved call/callBatch/resend). Live-accepted 3/3.

**(3) Single-call regression ✓** — sole shared change is the transport-error check extraction (`assertNotTransportErrorFrame`, confirmed by diff as the only deletion); `call()`/`receiveDecodedResponse()`/`parseNakedContainer()` untouched; pre-existing single-call tests green.

**(4) Offline tests honest ✓** — pinned-ids is justified (blocking socketpair + pre-seeded answers can't parse-then-answer single-threaded); credibility rests on `parseClientNakedContainer` (byte-exact mirror of `parseNakedContainer`) asserting exact sent ids/seqnos incl. outer seq_no=4 — send side independently proven, not routing-by-construction. RED-first documented.

**(5) Docs ✓** — CHANGELOG/README/scaling.md all match shipped reality (bounds, semantics, 2.3–2.7×, roadmap flipped, no stale claims).

**Issues:**
- **M** `src/MTProto/Client.php:234-237` — bounds/encode `RuntimeException`s thrown before any I/O still hit the catch → `close()` evicts a healthy cached connection (perf wart, not correctness; mirrors `call()`'s existing behavior).
- **M** `src/MTProto/Connection/EncryptedConnection.php:276` — `batchRequestBodies` not cleared on exception paths; harmless (overwritten next batch), cosmetic only.

**Verdict: W2 CLOSED — tag-ready** (v1.2.0 awaits owner's morning approval per plan Final).

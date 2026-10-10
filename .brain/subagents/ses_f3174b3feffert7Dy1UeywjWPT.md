# Subagent report `ses_f3174b3feffert7Dy1UeywjWPT`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Fix post-DH WS teardown defect (@general subagent)
- started: 2026-09-23T13:53:50Z
- messages: 86
- tokens in/out/reasoning: 521174/60409/3144

---

**Root cause:** `MtprotoServerSession::serverSessionCreated()` encoded `new_session_created` with EVEN seq_no=0; GramJS `isMessageSequenceInvalid` (MTProtoState.ts:677) requires it content-related/ODD → SecurityError → "Invalid encrypted packet" → WS 1006 → HTTP-fallback loop.

**Verdict: RELAY-BUG-FIXED** — probe reproduced pre-fix, passes post-fix (incl. 6s idle hold, no server close).

**Files:** `src/Core/MTProto/Connection/MtprotoServerSession.php`, `tests/Core/MTProto/Connection/MtprotoServerSessionTest.php`, `docs/evidence/2026-09-23-cycle8-ws-teardown.md`.

**Tests:** 111/111 suites OK (681 assertions); `composer verify` exit 0 (1777 tests, 29593 assertions, phpstan clean). Not committed.

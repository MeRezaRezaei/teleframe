# Subagent report `ses_fb3d222a5ffeA4t04zH0Tr5Fm6`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Fix: req_msg_id demux (@general subagent)
- started: 2026-08-29T06:21:09Z
- messages: 76
- tokens in/out/reasoning: 81214/46302/0

---

Done. Commit `467ce5d` on main.

- **Fix**: `call()` now captures its msg_id get-then-use and `receiveDecodedResponse($msgId)` skips rpc_results with foreign `req_msg_id` (strays — batch siblings left after a mid-batch rpc_error throw), capped at 8 then RuntimeException; `parseNakedContainer` applies the same demux inside containers; `absorbBatchBody` rejects unknown batch ids with a RuntimeException naming both ids instead of silently dropping.
- **Tests (TDD, all red-first)**: regression sequence (B errors → A's leftover skipped → follow-up `call()` on same cached conn gets its own answer), stray-cap (9th stray throws), unknown-id rejection, stray-in-container — plus mechanical harness updates (seeds echo pinned ids, socketpair timeouts).
- **Gates**: phpunit **251 OK** (247+4), phpstan **[OK]**, `preg_` in src/ **0**, test-e2e **5/5**, batch-bench **PASS** (3.4x).
- Report: `.superpowers/night/quality-tp.md`. Note: your unstaged `composer.json` self-dependency edit breaks the composer CLI — left untouched/uncommitted; gates run via vendor binaries.

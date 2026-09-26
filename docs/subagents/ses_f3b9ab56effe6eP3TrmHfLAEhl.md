# Subagent report `ses_f3b9ab56effe6eP3TrmHfLAEhl`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Fix js-exec evaluate invocation bug (@general subagent)
- started: 2026-09-21T14:36:07Z
- messages: 17
- tokens in/out/reasoning: 68536/5281/0

---

COMPLETE: fix-eval-17

**Bug fix (src/runtime/js-exec.ts:116-125):** `execJsFunction` no longer passes the raw `PAGE_JS_CALL` string to `page.evaluate` (Playwright 1.62.1 evaluates strings as expressions → undefined → `result.ok` threw). Mirrored the proven gemini-rpc call site exactly: evaluate now receives a real function that builds+invokes the recipe via `const fn = new Function("arg", "return (" + fnSrc + ")(arg);"); return fn(input);`, with the recipe source shipped as the `fnSrc` arg — identical to `callGeminiRpc`'s `{ fnSrc: PAGE_RPC, call }` hand-off. Contract `{root,method,args,captureNetworkHits}` → `{ok,value,error,networkHits}` unchanged.

**Test (test/js-exec.test.ts):** mock `evaluate` is now honest — a string pageFunction returns `undefined` (real Playwright semantics, second arg never bound; the old mock's `new Function(...)` on the string is exactly why the bug hid). Only the wrapped invocation runs the recipe. Added regression test asserting the raw string through bare evaluate yields `undefined` and the fixed wrapper still round-trips.

**Gates:** `tsc --noEmit` clean; js-exec 7/7; full `npm run test:unit` **425/425, 0 fail** (was 424, +1 regression test). Appended `COMPLETE: fix-eval-17 - Mon Sep 21 04:38:48 PM CEST 2026`.

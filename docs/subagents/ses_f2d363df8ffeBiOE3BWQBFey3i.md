# Subagent report `ses_f2d363df8ffeBiOE3BWQBFey3i`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Account-validation parity fix (@general subagent)
- started: 2026-09-24T09:40:32Z
- messages: 63
- tokens in/out/reasoning: 384306/49690/596

---

GOAL 29 done. Summary:

**Fix** — unknown accounts now `400 {error: "no stored account …; available: […]"}` on all three chat surfaces before any browser work:
- `/prompt`: `resolveCapabilityAccount` called pre-`pool.acquire` (http.ts:325)
- `/v1/chat/completions`: injected `validateAccount` called pre-`acquire` (openai.ts:142)
- CLI `prompt --account` / live-proof: same guard (cli.ts:372/395)

Also fixed a latent async bug: the `/v1` branch used `return <promise>`, which orphans a rejected handler as an unhandled rejection and hangs the client — changed to `await` + `return` (http.ts:214-226); the guard throw exposed it.

**Verification**
- 6 new tests in `test/account-surface.test.ts` (a: guard predicate / b: real daemon 400 on both surfaces / c: `/v1` stub-pool, acquire never called on unknown / d: CLI spawn); suite **599→605, 604 pass, 0 fail, 1 env skip**
- `tsc --noEmit` 0, `build` 0, `test:unit` green
- CI success: **35985516822** (f5fa314) + **35985854597** (4b69b62)
- GOAL 29 flipped `[x]` in docs/verbatim-goals.md with evidence; docs already promising the 400 needed no drift edits; probe deleted, `data/` untouched, tree clean.

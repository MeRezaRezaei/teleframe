# Subagent report `ses_f31109d7affeJmXredXM16doU4`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Prove consumer surface end-to-end (@general subagent)
- started: 2026-09-23T15:43:09Z
- messages: 73
- tokens in/out/reasoning: 608682/49784/5979

---

GOAL 17 is done, committed, and pushed (`669ad1f`, `f9ef285..669ad1f main`).

**Live proofs (recorded in ledger + goals, nothing fabricated):**
- **SSE** — external node-fetch client → `POST /v1/chat/completions {"stream":true}` on fresh current-code `promptd` (127.0.0.1:9797): deepseek → `418` (G17-SSE-deepseek-muea5d27, 5.4s), kimi → `419` (G17-SSE-kimi-muea5t6d) — DOM-read answers. Gemini got a clean CLI `417` and otherwise streamed its own transient error text verbatim (honestly recorded).
- **MCP** — external `@modelcontextprotocol/sdk` client over stdio → `ui2api plugin serve` → `deepseek_list_conversations` → `ok:true`, `method: dom.sidebar`, real conversation list (contains the SSE-created "418" conversation) (G17-MCP-mueat9b8, 1675ms).
- **ACP** — structurally covered by `test/acp.test.ts`; no installed live action-map → recorded honest.

**Real bug found + fixed + ruled:** `src/plugin/context.ts` booted generated-consumer pages anonymous (loaded nonexistent `cookies.json;` now injects the same snapshot→vault→cookies chain as the runners, gated on `!usingUserChrome()`).

**Shipped:** docs/ONBOARDING.md §11 (11a SSE wire + measured outputs, 11b runnable MCP module snippet + real invocation) + README pointer.

**Gates:** tsc 0, build 0, unit **581/581** (first run's single fail = pre-existing `u2a-prompt-*` parallel-residue flake; isolated 7/7, verified unrelated), integration OK. Probes cleaned. Note: older `/tmp/u2a-*` from previous goals' sessions remain (not mine — left for you/another agent to sweep under the temp-hygiene rule).

# Subagent report `ses_f65641b9effebYKDxX512J6N7W`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f66f82e6bffeNS49TWdh2ULrk6`
- title: Wire pool-min/max flags (@general subagent)
- started: 2026-09-13T11:51:42Z
- messages: 9
- tokens in/out/reasoning: 27648/1834/0

---

Done.

**Files/lines changed:**
- `src/prompt/pool.ts:67-70` — `ChatPool` constructor now reads `UI2API_POOL_MIN` (finite & ≥1, floored; else default 1), and `max` stays `Math.max(this.min, opts.max ?? resourceMax())` so min>max is guarded (max clamps up to min).
- `src/cli.ts:79-80` — `parseFlags` now num-parses `--pool-min N` / `--pool-max N` into `flags.poolMin`/`flags.poolMax` (same `Number(...) || undefined` style as `--port`).
- `src/cli.ts:411` — help text for `promptd` now shows `[--pool-min N] [--pool-max N]`.

**tsc exit code:** 0

**Confirmation:** `UI2API_POOL_MIN` is now live in `pool.ts:67-68`, defaulting to 1 when unset, replacing the old hardcoded `opts.min ?? 1`. `--pool-min`/`--pool-max` parse in `cli.ts:79-80` and flow via `cmdPromptd` → `startPromptd` → `ChatPool`, so the CLI flags and the documented env var both take effect with `min > max` clamps resolved.

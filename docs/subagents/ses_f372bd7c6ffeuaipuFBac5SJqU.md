# Subagent report `ses_f372bd7c6ffeuaipuFBac5SJqU`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: capability account tests + path-form (@general subagent)
- started: 2026-09-22T11:15:42Z
- messages: 16
- tokens in/out/reasoning: 156951/20517/15

---

Done. Summary:

**http.ts change** (`src/prompt/http.ts:263-268`): `GET /capabilities/<site>` now returns `accounts: pkg.accounts ?? []` in the same response as `source:"manifest"` — sourced from the peer's registry field (no host re-derivation); undefined→`[]`. Comment block updated.

**`test/account-surface.test.ts` (8 tests, all pass, no browser ever launched):**
- (a) Parity: asserts `accounts: pkg.accounts ?? []` sits in the path-form response; `buildRegistryPackages()` accounts deep-equals `listAccounts(resolveDataDir(), host)` at the registry-derived host for real on-box vaults **deepseek→chat.deepseek.com, gemini→gemini.google.com, tencent-aistudio→aistudio.tencent.ai** (all hold `merezarezaei@gmail.com`, source=import); kimi pinned as honest `[]` (packaged profile keys `www.kimi.com`, vault sits at `www.kimi.ai`).
- (b) Gated **poe + perplexity** with `{account:"someone@example.com"}` settle `ok:false loginGated:true` naming the site.
- (c) Bogus identity misses `resolveCapabilityAccount`'s exact predicate, `loadAccountSnapshot`→null, throw-message shape pinned; all 12 real routes order the guard before `pool.sharedBrowser()`, catch→400.

**Verification:** `npx tsc --noEmit` → clean; `node --import tsx --test test/account-surface.test.ts` → tests 8, pass 8, fail 0.

# Subagent report `ses_f37483e51ffeRWQxKr6CjTNkgt`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Account routing in http.ts+pool (@general subagent)
- started: 2026-09-22T10:44:41Z
- messages: 30
- tokens in/out/reasoning: 179502/23438/22

---

Done. Summary:

**Files changed:** `src/prompt/http.ts` only. No `pool.ts` change — per the KEEP IT SIMPLE resolution, capability routes keep `pool.sharedBrowser()`; the runner loads the account snapshot itself, so no dedicated-worker browser surface was needed.

**Account plumbing:** all 32 `/capability/<site>` routes read `const account = typeof body.account === "string" && body.account ? body.account : undefined;` and forward it into the runner constructor opts — `{ browser: shared, dataDir, account }` for the 12 real runners, `{ account }` for the 20 gated ones (accept + forward, loginGated behavior unchanged).

**Validation:** new `resolveCapabilityAccount()` helper called in the 12 real routes **before** `pool.sharedBrowser()`; it uses `listAccounts(dataDir, host)` + `slugifyIdentity(account)` from `session-store.ts` (matching slug or raw identity), throwing `no stored account "<acct>" for "<host>"; available: […]` for a miss — that message was added to the server catch's 400 regex, so invalid accounts return 400 before any browser work. Response shapes unchanged (ok:true→200 / ok:false→502 / throw→500).

`npx tsc --noEmit` passes (exit 0; the other agent's `account?: string` on runner options types landed concurrently — initially only `ZenmuxCapabilityOptions` lacked it, now resolved). Full suite not run; no docs touched.

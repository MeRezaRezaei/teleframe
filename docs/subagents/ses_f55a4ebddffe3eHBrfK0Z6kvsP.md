# Subagent report `ses_f55a4ebddffe3eHBrfK0Z6kvsP`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Copilot M365 package analysis (@general subagent)
- started: 2026-09-16T13:14:50Z
- messages: 48
- tokens in/out/reasoning: 134247/26236/0

---

Package built. Summary:

**Files created** (all under `capabilities/copilot-m365/`):
- `CAPABILITIES.md` — M365 findings + DELTA table + verified/to-verify + wall verdict
- `manifest.json`, `profile.json`, `session.lock.json` (kimi shape, `awaiting-capture`)
- `recipes/copilot_m365_chat.json` (gemini/schema-identical) — all 4 JSON: **PASS**

**Findings (static, no browser):**
- Host: `copilot.cloud.microsoft` is the Harmony app; `m365.cloud.microsoft` = bare `OK` health root; `www.microsoft365.com` → 301. Landing shell 200s (968 KB, no bot wall), but **every chat path 302s to Entra**.
- Auth (verified literals): server-side **Entra OIDC** (Microsoft.Identity.Web, `x-client-SKU ID_NET8/10_0`), `/login → /loginv2 → login.microsoftonline.com/common/oauth2/v2.0/authorize` with `client_id=4765445b-32c6-49b0-83e6-1d93765276ca`, redirect `/landingv2`, `response_mode=form_post`, scope `M365Copilot.Read.All`. MSA blocked (`blockMsaFed:true`); cookies `.AspNetCore.OpenIdConnect.Nonce.*`. **Contrast: consumer uses client-side MSAL.js + anonymous temp-sessions.**
- Chat wire: **not observable pre-auth** — CSP `connect-src` points at `turbo.microsoft.com` + `*.office.com` + `graph.microsoft.com` (tenant grounding), `/webchat/*` mounts (302 evidence), `chatType:"Work"` deep-link payload decoded. All transport marked honest/open.

**Wall outcome:** hard Entra ID gate at the chat tier (expected); landing/login surface clean. Honest degraded verdict per spec.

**Could not verify:** chat transport/endpoint, all DOM selectors (flagged `unverified`), grounding wire, conditional-access behavior.

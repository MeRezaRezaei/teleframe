# Subagent report `ses_f2d138bc9ffeTsQ6DOQuNZjRCk`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d15cf0cffe4SrHPQbGL6Um2x`
- title: Doc-contract vs route asymmetry audit (@explore subagent)
- started: 2026-09-24T10:18:26Z
- messages: 10
- tokens in/out/reasoning: 124710/13263/0

---

# GOAL-29 audit: doc-vs-code asymmetry report

## Probe verdicts

**1. `GET /accounts?site=` — PARTIAL ASYMMETRY**
Code (http.ts:244-251): known site → `200 {site,host,accounts:[…]}`; no accounts.json → `[]` (session-store.ts:240-250); missing site → 400; unknown site → 400 via `idFrom` throw (http.ts:247,125). Doc claim holds on those inputs. But the route only works for **builtin chat profiles**: `idFrom` refuses capability-only packages (youtube, araprat, gmail, duckduckgo are not in BUILTIN_PROFILES), so `GET /accounts?site=youtube` → `400 unknown site "youtube"` even when the package vault exists. AGENTS.md "GET /accounts?site=<site> lists vault accounts" is unconditional; code only answers profile-configured sites. Evidence: `idFrom("youtube", profilesById)` throws (profile.ts:373-377 explicitly excludes youtube/araprat from builtins).

**2. `/registry` accounts[] — PARTIAL ASYMMETRY**
AGENTS.md + README:412-415: "each GET /registry package carries accounts: [{slug, identity, host, source, capturedAt}]". Code omits the field for `chatglm` and `tinycms`: their `profile.json` has no `url` → `if (profileUrl)` false → `...(accounts !== undefined ? {accounts} : {})` drops the key (registry.ts:283,302). So 2 of 33 packages carry no `accounts[]` — code comment documents it (registry.ts:94-97), the shipped docs do not. `capturedAt` exists in StoredAccount (session-store.ts:215) — fine. Extra: registry's `resolveDataDir()` honors `UI2API_DATA_DIR_OVERRIDE` (registry.ts:231) but http.ts:153 doesn't, so /registry accounts and /accounts?site= can read different vaults despite "SAME source" comments (registry.ts:91, http.ts:276).

**3. `/v1/*` — OK, one stale doc quote**
Non-stream path exists (openai.ts:171); bad model → `404 {error:{message,type:"invalid_request_error",code:"unknown_model",param:"model"}}` (openai.ts:125-132) — correct OpenAI shape; stream:true emits role-delta `{role:"assistant",content:""}` then content-delta chunks then `delta:{}` stop + `[DONE]` (openai.ts:161-167), exactly the wire ONBOARDING §11a quotes. ASYMMETRY (stale quote): ONBOARDING.md:162-164 shows `curl /v1/models` returning a bare array `["gemini",…]`; code returns `{object:"list",data:[{id,…}]}` (openai.ts:95-108), matching AGENTS.md instead.

**4. Token gate — OK**
http.ts:186-188 is the first statement in the handler, before every route and the capability pre-guard — when the token is set, **all** routes (health/status/sites/v1/registry/accounts/capabilities/capability/prompt) return 401. No route is ungated; docs never claim an exemption. Evidence: `if (token && req.headers.authorization !== \`Bearer ${token}\`)` precedes all dispatch.

**5. `/sites` vs profiles — ASYMMETRY (README)**
`/sites` = `Object.values(profilesById)` = the 11 builtins (http.ts:227-229, cli.ts:166). README.md:208-210 promises "Available sites …: gemini, chatgpt, claude, copilot, perplexity, huggingchat, **duckduckgo (chat.duckduckgo.com)**, plus … deepseek, kimi, tencent-aistudio". `duckduckgo` is NOT in BUILTIN_PROFILES (profile.ts:89-378) — it never appears in `/sites`, `/v1/models`, or `prompt --sites` (cli.ts:356), and `prompt --site duckduckgo` throws "unknown AI site" (profile.ts:411-413). Only the capability route reaches it via packaged-profile fallback (http.ts:937).

**6. `POST /prompt` — OK**
Reads site/prompt/newChat/account/model (http.ts:314-326); account validated pre-browser via `resolveCapabilityAccount` before `pool.acquire` (http.ts:325→327), matching GOAL-8/29 and AGENTS.md (unknown → 400 listing slugs, throw regex http.ts:1300).

**7. `/capability/<site>` slots — OK (1:1)**
33 manifest packages = 33 route slots, verified by grep; uniform manifest guard `400 {"error":"unknown capability …; available: […]"}` pre-browser for every site (http.ts:194-211). Note: `capabilities/hunyuan-yuanbao/` is a manifest-less orphan dir (CAPABILITIES.md only) — correctly excluded from registry, no route, harmless.

**8. `GET /capabilities/<site>` — OK (mod probe 2)**
Returns manifest listing + `accounts: pkg.accounts ?? []` (http.ts:258-283), same `buildRegistryPackages()` source as /registry; 400 when no package. Note: for url-less chatglm/tinycms the path form surfaces `[]` while /registry omits the key — surfaces not byte-identical; and it can't be queried for non-installed sites (by design).

## Doc promises with no matching code path
- ONBOARDING.md:162-164 — `/v1/models` bare-array output: no code path emits it (stale quote).
- README.md:210 — duckduckgo as a chat "available site": no builtin profile, no `/sites`/`--sites`/`/v1/models` exposure.
- AGENTS.md/README/VISION "each /registry package carries accounts[]": no path for chatglm/tinycms (key dropped).

Nothing modified.

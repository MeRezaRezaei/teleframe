# Subagent report `ses_f2d1358dfffeMwn9Kfgfq4G523`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d15cf0cffe4SrHPQbGL6Um2x`
- title: Registry loop + characteristics surface audit (@explore subagent)
- started: 2026-09-24T10:18:39Z
- messages: 15
- tokens in/out/reasoning: 39932/7285/0

---

# Audit report — ui2api (read-only)

## PART A — manifest status vs registry emission

**A1. Manifest capability entry fields.** 
- `capabilities/kimi/manifest.json:33-82` entries carry: `id, name, description, method, implementation, recipe, notes` (notes only on `kimi_file_upload`, `kimi_long_context`). No status/verified/blocked field.
- `capabilities/tencent-aistudio/manifest.json:49-128`: `id, name, description, method, implementation, recipe`. No status field; blockers ("unverified DOM", "ok:false") are prose-only.
- `capabilities/duckduckgo/manifest.json:32-79`: `id, name, description, method, implementation, recipe`. No status field ("VERIFIED live" prose-only).
- `capabilities/youtube/manifest.json:17-96`: **only manifest with status**: `id, name, description, method, workType, reloadAfterSuccess, status, recipe` (+ `kind, auth` on action caps; e.g. `status: "verified-2026-09-20"`, `"implemented-dom-unverified (auth required…)"`, `auth: "cookie-login-required"`).

**A2. Registry emission.** `buildRegistryPackages()` (src/prompt/registry.ts:235-306): `RegistryTool` = `{name, id, description, workType, reloadAfterSuccess, method, inputSchema}` (registry.ts:269-277). `RegistryPackage` = `{id, name, url, description, version, site, authRequired, status, verified, chat, tools, accounts?}` (registry.ts:290-303). **`status`/`verified` are PACKAGE-level only**, read from `metadata.json` (registry.ts:252-268: "active"; `RegistryVerified{since,evidence,via,scope}`). The `ManifestCapability` interface (registry.ts:116-121) reads only `id/name/description/method` — **youtube's per-capability `status`/`auth` keys are never copied**. No per-capability status ("verified", "login-gated", "plan-gated", "honest-blocked") appears in `/registry` tool rows or `GET /capabilities/<site>` (http.ts:268-273 emits only `id, name, description, method`).

**A3. Consumer discoverability.** No. `/registry` cannot surface tencent-aistudio's 8 blocked caps or kimi's plan gate structurally. Partial free-text leakage only: `metadata.json` `verified.scope` prose (tencent-aistudio metadata.json: "web_search/deep_think/…= HONEST BLOCKED — measured live 2026-09-23"; kimi: "Extra Long XL=6 PLAN-GATED on this free account") and `verified.evidence` — unparseable prose, not fields. A separate machine-readable surface exists but is off-registry: `RestrictionHit[]` in `src/runtime/capability-probe.ts:75,90` and driver result (src/prompt/driver.ts:32,411), served only by `GET /capabilities?site=<s>&account=<a>` (http.ts:284-305) — unknown to a `/registry` consumer. The verbatim.md:1520 "characteristics of the site" ask is unimplemented in registry output.

**A4. Phantom contract.** No phantom fields in AGENTS.md/VISION.md/capabilities-README.md — but ambiguity: AGENTS.md:96 "`id/name/url/status/chat.model/`" reads like per-capability status; the emitted `status` is package-level ("active") only. VISION.md:127 "`verified` records" is package-level and real. youtube's per-capability `status` is **undocumented in docs, unvalidated, unemitted** — a manifest-only orphan field.

## PART B — install→serve→/v1 loop

**B5. Install path.** `ui2api install` = `cmdInstall` (cli.ts:250-269) → `installPackage()` (src/registry/install.ts:108-181) from `DEFAULT_REGISTRY_URL` = `raw.githubusercontent…master` (install.ts:20-23), into `defaultPackagesRoot()` (install.ts:52-65) = `<root>/capabilities/` — the same root `findPackageDir`/`resolvePackagedProfile`/`buildRegistryPackages` read (registry.ts:135-166). So a fresh promptd's `/registry` (http.ts:234-238) and `/capability` dispatch (http.ts:194-211) pick it up. **But `/v1` does NOT**: `startPromptd` builds `profilesById` from `opts.profiles` or `listProfiles()` (builtins only, http.ts:158-169; profile.ts:450-452); `cmdPromptd` never adds packaged profiles (cli.ts:426). 

**B6. Test gap.** `test/install.test.ts` (whole file) only asserts files land in a tmp dir (lines 57-85); never starts promptd. `test/openai-surface.test.ts` / `test/account-surface.test.ts` test `/v1` with builtin/stubbed profiles. **No test exercises install duckduckgo → serve → `/v1/chat/completions`**, and none guards duckduckgo on `/v1` (the GOAL-29 guard `resolveCapabilityAccount` is tested, account-surface.test.ts:302-332, but on pre-wired profiles).

**B7. duckduckgo on /v1.** Package-only: no `src/profile/profile.ts` entry, `builtinProfile: null` (manifest:122). `/v1/models` is built from `profilesById` (openai.ts:95-108) = builtins only. A default promptd returns **404 `unknown_model`** for `model=duckduckgo` (openai.ts:123-132, profile.ts:411-413 — `--site duckduckgo` also throws). duckduckgo is reachable only via `/registry` + `/capability/duckduckgo` (works, has packaged profile.json + runner) or a manual `--profile capabilities/duckduckgo/profile.json` daemon (single-site).

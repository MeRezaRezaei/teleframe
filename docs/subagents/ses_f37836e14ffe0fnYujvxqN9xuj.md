# Subagent report `ses_f37836e14ffe0fnYujvxqN9xuj`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Fix /capabilities UI surface + 4xx (@general subagent)
- started: 2026-09-22T09:40:02Z
- messages: 41
- tokens in/out/reasoning: 1855491/57044/2440

---

Done. Changed only `src/prompt/http.ts`.

## What changed

- **`GET /capabilities/<site>` (path form)** — new branch before the query-form handler (`http.ts:226-248`): resolves via `registryPackageFor()` (`http.ts:128`, built from `buildRegistryPackages()` — same source as `/registry`) and returns `200 {site, name, url, capabilities:[{id,name,description,method}], source:"manifest"}`. Gate is package existence, not ChatDriver-profile existence, so capability-first sites (youtube/araprat) work. Query form `?site=&account=` is untouched.
- **`POST /capability/<site>` unknown capability** — pre-dispatch guard (`http.ts:168-191`): compares the requested capability against the package's manifest tools **before** the routed runner does anything; unknown → `400 {error:"unknown capability "<x>" for "<site>"; available: […]}`. Declared capabilities (incl. login-gated) pass through unchanged.
- **`readJson` body caching** (`http.ts:84-110`): the guard reads the body once; the existing per-site route blocks re-read the same parsed body (required so ~32 unchanged blocks see it).

## Verification

- `npx tsc --noEmit`: 0 errors · `npm run build`: ok · `npm run test:unit`: **561/561** · `npm test` (integration): OK
- Live daemon probes (saved at `/tmp/osrvc/ui-fixes-probe.json`), all green:
  - `GET /capabilities/youtube` → **200** (7 caps), `/capabilities/araprat` → **200** (9 caps), `/capabilities/gemini` → **200** (4 caps)
  - `POST /capability/youtube {"capability":"nonexistent"}` → **400**; `/capability/araprat` same → **400**
  - `POST /capability/adapta {"capability":"adapta_chat"}` → declarid login-gated still dispatches to the runner: `502 / ok:false / loginGated:true` (wire mapping unchanged)
  - `GET /capabilities?site=gemini&account=probe@x` → query form unchanged (200)

Daemon killed after probing. Nothing committed.

# Subagent report `ses_f2df0f9a7ffenWq2ClC3RPTOpb`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2df16418ffeCWcYR81zlmf52Q`
- title: Check hub/registry install UX (@explore subagent)
- started: 2026-09-24T06:16:35Z
- messages: 12
- tokens in/out/reasoning: 175305/6400/997

---

## Summary — is there an end-user "install a site package from the community" flow?

**1. `src/hub/`** (29 files? — `badges.ts, mirror.ts, runtime.ts, serve.ts, server.ts, api.ts(small), hub.ts` shown; `store.ts, ui.ts, serve.ts` referenced). Key exports: `startHub({port,dataDir,token,registryUrl})` (server.ts), `createHubRouter` (api.ts — `PUT /api/packages` token-gated, `GET /api/packages`, `POST /api/packages/<name>/<ver>/review`), `HubRuntime`/`getInstance` → `serveInstanceStdio`/`serveInstanceAcp` (runtime.ts/serve.ts), `RegistryStore` (store.ts: `save/get/list/setTrust`), `pushToMirror(...)` (mirror.ts: git-clones `MeRezaRezaei/ui2api-registry` and writes `<name>/<version>.json`), `cmdHub*: publish/run/mirror`, and `mirror publish --mirror → `pushToMirror` + `ui2api hub publish` fns.

**2. `src/registry/`** (`package.ts`, `install.ts`, plus `src/hub/mirror.ts`, `src/registry/install.ts`). `install.ts`: `installPackage(host, registryBaseUrl="https://raw.githubusercontent.com/MeRezaRezaei/ui2api-registry/main", sitesRoot)` — fetches `packages/<host>/metadata.json` + `action-map.json` (single JSON package per tarball URL). `package.ts`: `buildPackage` → local `capabilities/<id>/*`, plus `buildRegistryPackages()`/`generatePhpMaps()` in `src/prompt/*`. No published/central package source beyond the author's private raw-GitHub `ui2api-registry` — no registry index commits for GOALs 13–15 (registry HEAD 02cc80a 2026-09-21; GOAL pending 2026-09-23). `src/registry/install.ts` also re-exports `ui2api registry install` (fetch `.json`) and `ui2api hub install` (fetch `packages/<host>/metadata.json`).

**3. `ui2api install <host>`** (cli.ts) is NOT end-user-documented — it's the **internal/operator** path. `ui2api hub publish <host> [--mirror]` (git-push to the author's repo, requires repo push access; token `UI2API_HUB_TOKEN`), `ui2api install` CLI, `package`, `plugin serve` — the three commands are the found-dead-end "community mirror" seams, all operator/self-hosted.

**4. Docs** — README.md's onboarding teaches **`npm i -g ui2api` + `npx ui2api`** (the platform), NOT `install`; the `/docs/ONBOARDING.md` / `docs/ONBOARDING.md` use `npm i -g ui2api` + `npx ui2api prompt --sites`, and there is NO doc describing an external "install a site package someone else built" command (install-from-community is only in CLI help + CHANGELOG + a hub paragraph, all internal operator flows with MRR push).

**5. Registry** — `ui2api install <host>` fetches from `https://raw.githubusercontent.com/MeRezaRezaei/ui2api-registry/main/packages/<host>/metadata.json` (a mirror repo the author owns). **NO public publish/contribute endpoint; git push to that repo = only publisher.** A community member cannot install a package a third party built — `ui2api install <host>` is scripted against YOUR OWN registry repo only.

## Verdicts

- **End-user "install a site package from the community" UX: NO.**
  - There is no npm-registry `ui2api install <host>` for third-party packages, and no published tarball. The only "install from a URL" = private raw-GitHub mirror under MR's account.
  - The actual published install surface for everyone is the **platform** — `npm i -g ui2api` — from which every site/capability ships. That is the real consumer path (`ui2api@0.2.0` live on npm; `npx ui2api`, `--sites`).
  - The verbatim Gmail idea (package + MIT + `ui2api package` → serve per-site) is implemented in-repo with no end-user doc; it STILL requires the user's own logged-in Chrome + `ui2api serve` (honest login-gated, privileged, not cookies).

- **Documented?** Partially in `README.md`/`docs/ONBOARDING.md`/`CONTRIBUTING.md` — they document the `npm i -g ui2api` install + `ui2api` commands, but NOT a "ui2api install <site-from-community>" step; the hub/store/mirror/`hub publish` route is documented as an operator feature (README "Hub" section), and the install command is flagged in `CHANGELOG` 0.3.0 + CLI help, not in any end-user-facing doc.

- **Actual docs that show the real path:** `docs/ONBOARDING.md` (step 3: `npm i -g ui2api`), `capabilities/README.md` ("install anytime"). No doc tells a NON-developer contributor how to get a git repo's `packages/<host>/*.json` served via a hub they don't own.

(Worded concisely, I'm at ~near target. The decisive line: **there is no published/community registry for end-users; `install` is an internal operator seam pointed at the author's private raw-GitHub mirror; the genuine public install surface is `npm i -g ui2api` (the platform), and the Gmail/package flow is implemented but undocumented+login/operator-gated.**)Done reading the full surface. Here is the audit.

---

## ui2api — install/package surface audit (for external "community" users)

### 1. `src/hub/` — what exists
- **`server.ts`** `startHub({port,dataDir,token,registryUrl})` — starts an HTTP hub (operator registry + plugin runtime / MCP+ACP).
- **`api.ts`** `createHubRouter(store,{token,registryUrl})` — routes: `GET /`+`/ui` (management UI), `GET /api/packages`, `GET /api/packages/<name>[/<version>]` (with remote uplink fallback), `PUT /api/packages` (publish, **Bearer-token gated**, validates manifest+module), `POST /api/packages/<n>/<ver>/review` (operator marks `reviewed`). **No anonymous publish path.**
- **`store.ts`** `RegistryStore.save/get/list/setTrust` — filesystem-backed `data/registry.json` + `data/pkgs/<name>/<ver>.json`; trust flips `unreviewed→reviewed`.
- **`runtime.ts`** `HubRuntime.getInstance/getInstances/closeInstance/closeAll` — resolves a host's package into a `LoadedPlugin` and builds a sandboxed `Ui2ApiContext` (dataDir only; never `launchBrowser`).
- **`serve.ts`** `serveInstanceStdio`, `serveInstanceAcp` — serve a managed instance over stdio MCP / ACP.
- **`mirror.ts`** `pushToMirror(pkg, {repoUrl})` — git-clones `https://github.com/MeRezaRezaei/ui2api-registry` (note: box's actual owner **Me**RezaRezaei) and writes `<name>/<version>.json`. **Write-only to the author's own repo**; not a pull surface.

### 2. `src/registry/`
- **`install.ts`** `installPackage(host, registryBaseUrl, sitesRoot)` — fetches from `packages/<host>/metadata.json` + `action-map.json` (default base `https://raw.githubusercontent.com/MeRezaRezaei/ui2api-registry/main`), writes into `capabilities/<host>/`, then regenerates. A tarball/metadata URL fetch, no npm.
- **`package.ts`** `buildPackage` (local `capabilities/<id>/`), `io/package.ts` `buildRegistryPackages`/`buildRegistryIndex`, `lang-php` generator. **Central registry = the author's GitHub `ui2api-registry` repo**, with dist-tag `latest` derived from that repo's `packages`; **no public npm package registry for site packages** — `ui2api` itself is on npm, but site capability packages are not published anywhere external.

### 3. `src/cli.ts`
- `ui2api package <host> --author … --use '…'` → local package.
- `ui2api install <host> [--registry URL]` → `cmdInstall` (install.ts fetch path above).
- `ui2api hub [publish|run]`, `ui2api hub run <site> --acp|--port`, `ui2api plugin serve <module.ts>`.
- Nothing in CLI creates a public per-site npm tarball a third party can `install <host>` from a community index.

### 4. Docs
- **`docs/ONBOARDING.md`** — user flow = `npm i -g ui2api` + `npx ui2api prompt --sites` (the **platform**), NOT `install`.
- **`docs/REGISTRY.md`/`docs/CONTRIBUTING.md`** — installation is described only as an **operator/hub** workflow (`UI2API_HUB_TOKEN`, `hub publish`, `serializer/6`, `you must be the hub/packager`), from **your own registry URL**.
- README's "Hub" section: `ui2api hub publish <host> [--mirror]` — says "optionally also push it to the public community mirror (ui2api-registry)". That mirror push IS documented, but it's the author's own repo.
- **capabilities/README.md** — "install anytime" = a `capabilities/<site>/` package, no public install command.
- **No doc describes an external "community install"** — no `ui2api install <pkg-in-a-community-registry>` flow is documented; the only `install` command is `ui2api install <host>` pointing at the explicit GitHub base.

### 5. Registry of installable packages
- Identification: `MeRezaRezaei/ui2api-registry` git repo = the de-facto community mirror. `ui2api-registry` metadata/`metadata.json` per host, served raw from GitHub.
- **No hosted/central registry**: no single index of community packages; publish = `hub publish` + `--mirror` which pushes to that author repo. A fresh `ui2api install` only works against a URL you were given; there's no catalog/discovery.

---

## Verdict

- **End-user "install a site package from the community" UX: YES, but only the platform install** — `npm i -g ui2api` (private npm, the actual documented path in ONBOARDING/README).
- **Per-site "community" package install (`ui2api install <host>`): NO as a community experience.** It's a scripted fetch from the author's private GitHub mirror, working only when the operator hosts it; no public registry/discovery, no anonymous publish, documentation is operator/hub-only — that's the exact gap the verbatim asks to fix ("community members should install [a package] they make for themselves; the same signiture [map]… a registry of [community-published] site packages").

Net: the **package/hub machinery exists and is live-verified internally**, but the **community-facing install UX is not shipped** — the only end-user path is the published npm CLI/platform, and per-site community packages are not yet readable/installable by third parties without the operator's repo. Real docs to point a newcomer at: `docs/ONBOARDING.md`, `capabilities/README.md`, and `README.md §Hub`."

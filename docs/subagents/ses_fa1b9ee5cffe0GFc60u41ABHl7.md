# Subagent report `ses_fa1b9ee5cffe0GFc60u41ABHl7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fa1ea3b70ffe53Uxp1y2zmwcli`
- title: Analyze wigolo auth source (@general subagent)
- started: 2026-09-01T18:40:45Z
- messages: 16
- tokens in/out/reasoning: 147583/5867/0

---

I have all the information needed. Let me compile the complete report.

## Investigation Report: The `storageStatePath` bug in wigolo

### Confirmed: The bug exists in source. `storageStatePath` is declared but never consumed.

The critical finding: `auth.ts`'s `getAuthOptions()` returns `{ storageStatePath }` when `WIGOLO_AUTH_STATE_PATH` is set, and the router spreads it into `fetchWithBrowser`, **but `fetchWithBrowser` never applies it**. The ONLY place `storageStatePath` appears in `browser-pool.ts` is as a **gating condition** for the cdp-direct rung — it's checked to decide whether to *skip* the rung, never to actually *load the cookies*.

---

### 1. Source file locations (all under `/home/me/Documents/projects/wigolo/src/`)

| Runtime module | File |
|---|---|
| MultiBrowserPool / fetchWithBrowser / launchBrowser / acquireForType | `src/fetch/browser-pool.ts` |
| getAuthOptions / AuthOptions / authStatePath / chromeProfilePath / cdpUrl | `src/fetch/auth.ts` |
| router browserFetch path | `src/fetch/router.ts` |
| config keys | `src/config.ts` (Config interface lines 69-71; getConfig lines 639-641) |

Helper modules: `src/fetch/stealth.ts` (`stealthContextOptions`, the stealth `newContext` options), `src/fetch/browser-acquire.ts` (browser-engine lazy acquisition), `src/tools/fetch.ts:256` (maps `use_auth` → `useAuth`).

---

### 2. Confirm `storageStatePath` is NEVER applied to the context

Grep across `src/` for `storageStatePath` (or `.loadState`, `addCookies`, DRY `newContext` with storage) shows the ONLY usages in the fetch path:

- `src/fetch/auth.ts:10,23` — declaration + return from `getAuthOptions`
- `src/fetch/browser-pool.ts:147` — declared in `BrowserFetchOptions`
- `src/fetch/browser-pool.ts:623-624` — used ONLY as a **cdp-direct gating** condition (skip rung when set)
- `src/fetch/router.ts:146` — declared in `BrowserFetchArgs`

The context is created in three places in `fetchWithBrowser`, **none** of which apply storage state:
- `browser-pool.ts:429` — pooled path: `browser.newContext({ acceptDownloads: true })` (no storageState)
- `browser-pool.ts:677, 702` — CDP/scraping path: `cdpBrowser.newContext()` (no storageState)
- `browser-pool.ts:762` — stealth path: `dedicatedBrowser.newContext(stealthContextOptions(advertisedUa))` (no storageState)

There is **no `context.storageState(...)` load, no `context.addCookies(...)` from the state file, and no `newContext({ storageState: ... })` anywhere** using `options.storageStatePath`.

The `injectedCookies` → `addCookies` pattern (the one you want to mirror) is at `browser-pool.ts:786-798`:
```ts
if (
  options.injectedCookies &&
  options.injectedCookies.length > 0 &&
  typeof (ctx as { addCookies?: unknown }).addCookies === 'function'
) {
  await (ctx as { addCookies: (...) => Promise<void> })
    .addCookies(options.injectedCookies)
    .catch(() => {});
}
```

Note: `userDataDir` (the chromeProfilePath branch) is likewise **never consumed** — the `newContext` calls don't pass `userDataDir` either. Only `cdpUrl` is actually consumed (browser-pool.ts:670-684).

---

### 3. Exact parameter the pool receives, and how the router passes authOptions

`fetchWithBrowser(url, options: BrowserFetchOptions)` — `browser-pool.ts:600`. The `BrowserFetchOptions` interface (browser-pool.ts:145-189) includes: `timeoutMs?`, `storageStatePath?` (line 147), `userDataDir?` (line 148), `headers?`, `screenshot?`, `actions?`, `cdpUrl?` (line 152), `browserType?`, `signal?`, `stealth?`, `injectedCookies?` (line 171), `forceNoProxy?`, `humanize?`.

The router's `BrowserFetchArgs` (router.ts:144-156) mirrors the same fields, including `storageStatePath?` (line 146).

The router **does spread `...authOptions` into the bucket that becomes `fetchWithBrowser` options** — so `storageStatePath` does land in the right field name. See router.ts:1084-1093 (actions+auth path) and router.ts:1097-1110 (useAuth/render_js:always path):
```ts
const authOptions = useAuth ? (await getAuthOptions() ?? {}) : {};
return this.browserFetch(url, {
  headers,
  screenshot,
  actions,            // (actions path only)
  ...authOptions,     // <-- spreads { storageStatePath } here
  signal,
  stealth: stealthForBrowser(config, { antiBotEscalation: false }),
});
```
`browserFetch` (router.ts:702-793) forwards `browserOptions` to `this.browserPool.fetchWithBrowser(url, browserOptions)` at router.ts:755 (and the direct-retry at 824). So **the plumbing from config → router → pool is fully intact; only the pool's consumption is missing.**

---

### 4. How config gets authStatePath

`src/config.ts`:
- Config field declaration — line 69: `authStatePath: string | null;` (also `chromeProfilePath` line 70, `cdpUrl` line 71)
- Env resolution — line 639:
```ts
authStatePath: envStr('WIGOLO_AUTH_STATE_PATH', null, settings, 'authStatePath'),
chromeProfilePath: envStr('WIGOLO_CHROME_PROFILE_PATH', null, settings, 'chromeProfilePath'),
cdpUrl: cdpRaw || null,   // cdpRaw = envStr('WIGOLO_CDP_URL', ...) line 609
```
Precedence (per `envStr`, config.ts:379-391): explicit env var → persisted config.json → built-in default (null).

---

### 5. Existing tests

- **Framework:** Vitest (`vitest` v4, `vitest.config.ts`). `globals: true`, `environment: 'node'`, `include: ['tests/**/*.test.ts']`, workspaces in `tests/unit/`.
- **Location:** unit tests live under `tests/unit/fetch/`; config tests under `tests/unit/config/`.
- **config scripts** (package.json:45-64): `build` = `tsup && tsc -p tsconfig.build.json`; `test` = `vitest run`; `test:unit` = `vitest run tests/unit`; `lint` = `tsc --noEmit`.

**Test files most relevant for mirroring:**

- **`tests/unit/fetch/auth.test.ts`** — exercises `getAuthOptions()` directly: temp dirs, sets `process.env.WIGOLO_AUTH_STATE_PATH`, calls `resetConfig()` from `../../../src/config.js`. Pattern to assert storage state is returned:
  ```ts
  // lines 1-14 imports & setup
  import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
  import { mkdtempSync, writeFileSync, rmSync } from 'node:fs';
  import { join } from 'node:path';
  import { tmpdir } from 'node:os';
  import { resetConfig } from '../../../src/config.js';
  vi.mock('../../../src/fetch/cdp-client.js', () => ({ discoverSessions: vi.fn(), isCDPReachable: vi.fn() }));
  import { getAuthOptions, listSessions } from '../../../src/fetch/auth.js';
  ...
  it('returns storageStatePath when WIGOLO_AUTH_STATE_PATH is set and file exists', async () => {
    const stateFile = join(tempDir, 'state.json');
    writeFileSync(stateFile, JSON.stringify({ cookies: [] }));
    process.env.WIGOLO_AUTH_STATE_PATH = stateFile;
    resetConfig();
    const result = await getAuthOptions();
    expect(result?.storageStatePath).toBe(stateFile);
  });
  ```

- **`tests/unit/fetch/router.test.ts`** — mocks `getAuthOptions` and asserts what reaches `fetchWithBrowser`. The useAuth path (around line 425):
  ```ts
  it('routes to Playwright for actions + useAuth combined', async () => {
    vi.mocked(getAuthOptions).mockResolvedValue({ storageStatePath: '/tmp/state.json' });
    const actions = [{ type: 'click' as const, selector: '.btn' }];
    const result = await router.fetch('https://example.com/page', { useAuth: true, actions });
    expect(browserPool.fetchWithBrowser).toHaveBeenCalledOnce();
    expect(httpClient.fetch).not.toHaveBeenCalled();
    expect(result.method).toBe('browser');
  });
  ```
  The mock pool is `browserPool = { fetchWithBrowser: vi.fn(async (url: string) => makeBrowserResult(url)) }`, and other tests assert passed options via `browserPool.fetchWithBrowser.mock.calls[0][1]` (e.g. router-clearance-route-gate.test.ts:79-129).

- **`tests/unit/fetch/router-browser-acquire.test.ts:117`** — `vi.mocked(getAuthOptions).mockResolvedValue({ storageStatePath: '/tmp/s.json' })` for the useAuth escalation-path sweep.

- **`tests/unit/fetch/browser-pool.cdp-direct.test.ts:170-180`** — asserts a fetch with `storageStatePath` **skips** the cdp-direct rung (the only current behavioral consequence).

- **`tests/unit/fetch/browser-pool.clearance.test.ts`** — is the best template for the `addCookies` pattern you'll mirror for `storageState`. It mocks `playwright` (`chromium.launch` → `makeBrowser()` → `makeContext()` with a programmatic `newPage`, `makePage` with `goto`/`content`/etc.), and the context exposes a recording `addCookies` mock. `stealth.test.ts:160-161` additionally shows `stealthContextOptions(ua, { storageState: ... })` merges correctly.

---

### 6. TypeScript source filename for the `storageStatePath` option type

- `BrowserFetchOptions` — `src/fetch/browser-pool.ts:145` (field at line 147).
- The router-facing parallel `BrowserFetchArgs` — `src/fetch/router.ts:144` (field at line 146).
- `AuthOptions` (with `storageStatePath`) — `src/fetch/auth.ts:9-13`.

---

### 7. The `injectedCookies` pattern to mirror (established precedent)

At `browser-pool.ts:786-798`, right after the context is acquired and before `ctx.newPage()`:
```ts
if (
  options.injectedCookies &&
  options.injectedCookies.length > 0 &&
  typeof (ctx as { addCookies?: unknown }).addCookies === 'function'
) {
  await (ctx as { addCookies: (c: NonNullable<BrowserFetchOptions['injectedCookies']>) => Promise<void> })
    .addCookies(options.injectedCookies)
    .catch(() => {});
}
```
Notes for mirroring:
- It's guarded for context stubs (`typeof ...addCookies === 'function'`) so unit-test mocks don't throw — mirror this guard for whatever API you choose.
- For storage state, the two idiomatic Playwright options are: (a) pass `storageState: options.storageStatePath` into the `newContext(...)` call (the natural fit for the pooled path at line 429 and stealth path at line 762), **or** (b) call `context.addCookies(...)` after reading the state JSON. Option (a) is cleaner given the pool already owns the `newContext` call sites. `stealthContextOptions` already supports a merged opts arg (`stealthContextOptions(ua, { storageState: ... })`), so the stealth path can pass it there.

**Where the fix goes:** `fetchWithBrowser`'s context-creation block (browser-pool.ts:643-784) — specifically the three `newContext` call sites at lines 429 (acquireForType), 677/702 (CDP/scraping), and 762 (stealth) — or, equivalently, after acquiring `ctx`, apply the storage state like the `injectedCookies` block. The pooled path (`acquireForType`) lacks access to the fetch's options, so the cleanest insertion mirroring `injectedCookies` is a block right after context acquisition (near line 786), or threading `storageStatePath` into the `newContext` call.

---

### 8. npm scripts (package.json:45-64)

```json
"build": "tsup && tsc -p tsconfig.build.json",
"build:watch": "tsup --watch",
"dev": "tsx src/index.ts",
"test": "vitest run",
"test:watch": "vitest",
"test:unit": "vitest run tests/unit",
"test:integration": "vitest run tests/integration",
"test:e2e": "vitest run tests/e2e",
"test:perf": "vitest run --config vitest.perf.config.ts",
"lint": "tsc --noEmit"
```

---

### Summary for your PR

**The bug is confirmed in source.** `WIGOLO_AUTH_STATE_PATH` → `config.authStatePath` (config.ts:639) → `getAuthOptions()` returns `{ storageStatePath }` (auth.ts:23) → router spreads it into `fetchWithBrowser` (router.ts:1106/1090). The **only missing link** is `fetchWithBrowser` consuming `options.storageStatePath`: it's referenced solely as a cdp-direct gate (browser-pool.ts:623) and never applied to the context. The established pattern to mirror is the `injectedCookies`/`addCookies` block at browser-pool.ts:786-798, or ideally threading `storageState` into the `newContext(...)` calls at lines 429 / 677 / 702 / 762. (Note the sibling `userDataDir` from the chromeProfilePath branch is equally unconsumed — you may want to handle or at least mention it in the PR.)

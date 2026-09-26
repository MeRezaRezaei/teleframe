# Subagent report `ses_f2c56ff24ffeGpru9ctqpfCwdE`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c585f48ffeRu8xgNiqNZnIHP`
- title: Probe vault account surfaces (@general subagent)
- started: 2026-09-24T13:44:23Z
- messages: 11
- tokens in/out/reasoning: 83235/4833/0

---

Static probe complete. Findings:

**listAccounts call sites** (src/runtime/session-store.ts:240 is the impl):
- src/runtime/session-store.ts:270,291 (saveAccountSnapshot, loadAccountSnapshot)
- src/cli.ts:630,735,808
- src/plugin/context.ts:59
- src/prompt/registry.ts:310 (buildRegistryPackages → package `accounts[]`)
- src/prompt/http.ts:144 (resolveCapabilityAccount), 269 (GET /accounts)
- src/capabilities/gmail.ts:150, src/capabilities/youtube.ts:150

Impl quote (session-store.ts:240-250):
```ts
export function listAccounts(sitesDir: string, host: string): StoredAccount[] {
  const idx = accountsIndexPath(sitesDir, host);
  try {
    if (!existsSync(idx)) return [];
    const raw = JSON.parse(readFileSync(idx, "utf8")) as { accounts?: StoredAccount[] };
    if (!Array.isArray(raw.accounts)) return [];
    return raw.accounts;
  } catch { return []; }
}
```
It reads the `data/sessions/<host>/accounts.json` **index** (written by saveAccountSnapshot alongside each slug dir), NOT a live scan of `data/sessions/<host>/<slug>/state.json` dirs, and does NOT include the legacy flat `data/sessions/<host>/state.json` — that "default" path lives in `loadAccountSnapshot` (session-store.ts:280-296: identity/`"default"` → `snapshotPath(sitesDir,h)` legacy flat; any slug/identity → `accountSnapshotPath` slug dir, with a bySlug index fallback).

**/accounts route** (src/prompt/http.ts:256-280): site resolves chat-profile-first (`idFrom`) → `host = new URL(profile.url).host`, answers `listAccounts(dataDir, host)` (line 269); falls back to installed capability package `registryPackageFor` → `accounts: pkg.accounts ?? []` (line 276); 400 only if neither exists. Generic — calls listAccounts for ANY chat profile.

**/prompt account validation** (src/prompt/http.ts:342-356):
```ts
const account = typeof body.account === "string" && body.account ? body.account : undefined;
resolveCapabilityAccount(account, profile, dataDir);   // line 354
```
with the shared generic guard (http.ts:140-149):
```ts
export function resolveCapabilityAccount(account, profile, dataDir): void {
  if (!account || account === "default") return;
  const host = new URL(profile.url).host;
  const slug = slugifyIdentity(account);
  const stored = listAccounts(dataDir, host);
  const match = stored.find((a) => a.slug === slug || a.identity === account);
  if (!match) throw new Error(`no stored account "${account}" for "${host}"; available: [${stored.map((a) => a.slug).join(", ")}]`);
}
```
Call chain: pool.acquire(profile.id, account) (http.ts:356) → dedicated worker driver account → `loadAccountSnapshot(this.dataDir, host, this.account)` (driver.ts:141-144) — all keyed off `new URL(profile.url).host`, no site hardcode. The same guard is reused by every /capability/<site> branch (e.g. gemini :382, kimi :412, deepseek :498, tencent-aistudio, youtube, gmail, araprat, …) and by /v1/chat/completions (http.ts:227, openai.ts:145).

**Verdict: GENERIC.** No kimi/deepseek/gemini pinning anywhere in account resolution. `listAccounts`/`loadAccountSnapshot`/`resolveCapabilityAccount` are host-keyed, not site-keyed. Error shape for unknown account: thrown Error → server catch → 400 `{"error":"no stored account \"<acct>\" for \"<host>\"; available: [...]"}`. Chat site with vault slug-dirs → resolves and drives that snapshot; none → 400 with the empty (or non-empty) available list.

**Disk state** (data/sessions/, read-only ls): every host is slug-dir-only — **zero** legacy flat `state.json` remains anywhere. Chat hosts with slug accounts: gemini.google.com, chat.deepseek.com + deepseek.com, chatgpt.com (each: merezarezaei@gmail.com + osbulk); kimi.ai + www.kimi.ai, aistudio.tencent.ai, youtube.com, plus ~60 non-chat vault hosts (accounts.google.com, github.com, reddit.com, …), all single-account merezarezaei@gmail.com, all with accounts.json index.

**Inconsistency (mission-relevant):** contract is symmetric but *index-driven* — `listAccounts` reads only `accounts.json`, it does not scan slug dirs. A slug dir + state.json present without an index entry (manual copy, stale index) would make GET /accounts return `[]` AND /prompt/capability reject that account with `available: []`, even though `loadAccountSnapshot` could load it — so a non-indexed vault is unreachable through both surfaces identically (they agree, but both are blind to non-indexed snapshots). Secondary asymmetry: /capability/<site> dispatch itself is a hardcoded per-site branch list; a chat-only profile with a vault that is not in that enumerated branch can use account on /prompt and /v1 but has no /capability surface at all — account routing itself is generic; only route enumeration is per-site. No genuine /prompt-vs-/accounts pinning mismatch exists.

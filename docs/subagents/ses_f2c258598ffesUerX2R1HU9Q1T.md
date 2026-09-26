# Subagent report `ses_f2c258598ffesUerX2R1HU9Q1T`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c26476affetLbIEnnM8WYNoo`
- title: Probe c: registry builder consistency (@explore subagent)
- started: 2026-09-24T14:38:25Z
- messages: 18
- tokens in/out/reasoning: 154743/3664/1201

---

**DRIFT** — on both (1) and (2).

**(1) chat.model is set for EVERY package, capability-only included — wrong.** `registry.ts:397` pushes it unconditionally inside `buildRegistryPackages()`:
```
397:       chat: { model: siteId, streaming: true },
```
Only gate before the push is `const profile = resolvePackagedProfile(siteId); if (!profile) continue;` (registry.ts:338-339) — no `isDriveableChatProfile` check (that gates only the chat surface, line 318). So youtube/gmail/araprat/chatglm all carry `chat.model`.

**(2) accounts[] is conditional, not universal.** `registry.ts:378-399`:
```
379:     const profileUrl = profile.url;
380:     if (profileUrl) {
382:         accounts = listAccounts(dataDir, new URL(profileUrl).host);
...
399:       ...(accounts !== undefined ? { accounts } : {}),
```
`capabilities/chatglm/profile.json` has NO `url` (only `hosts`) → its registry entry omits `accounts` entirely (consumers see `[]` via `pkg.accounts ?? []`, http.ts:300/333). Other 32 packages get `accounts[]`.

**(3) Coverage matches.** Routed `POST /capability/<id>` ids (33, http.ts) == installed package dirs (33) == registry entries (all have profile.json; guard + registry share `buildRegistryPackages`, http.ts:144/264). No orphan in either direction.

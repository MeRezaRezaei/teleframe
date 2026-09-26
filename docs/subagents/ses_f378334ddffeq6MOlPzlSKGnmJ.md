# Subagent report `ses_f378334ddffeq6MOlPzlSKGnmJ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: SSRF guard youtube channelId (@general subagent)
- started: 2026-09-22T09:40:16Z
- messages: 25
- tokens in/out/reasoning: 109077/11346/3167

---

Done. Scope respected — `http.ts`/`package.json` diffs shown are pre-existing work by other agents; I only touched the two files I own.

## Summary

**Files changed**
- `src/runtime/ssrf.ts:9-53` — added exported `assertChannelUrl(input, allowedHost = "www.youtube.com")`: accepts bare `UC`+22-char id (`/^UC[\w-]{22}$/` → `/channel/<id>`), bare `@handle` (`/^@[\w.\-]{1,64}$/`), or an `https://<host>/@handle`/`/channel/<id>` URL; rejects non-https, wrong host, and any other path with an honest error naming the expected shapes. Rebuilds the URL from validated components only — never returns raw input.
- `src/capabilities/youtube.ts:35` import; `youtube.ts:103-109` — belt-and-suspenders `sameOrigin` check in `openPage()`, so *any* future youtube navigation is origin-pinned. `youtube.ts:395-407` — `subscribe` now runs `channelId` through `assertChannelUrl`; invalid input returns `ok:false` + error **before** any browser/navigation (`data` echoes `channelId`, adds resolved `url`). Other caps (`search`/`transcript`/`like`/`comment`/`playlist_add`/`upload`) build fixed-origin URLs with `encodeURIComponent` — no raw URL goes into `goto`, no change needed.

**Probe** (`/tmp/osrvc/ssrf-probe.txt`, exit 0): `https://evil.example/x`, `*.evil.example` host-squat, `http://`, `javascript:`, wrong paths, malformed ids → **rejected** (4 pass / 10 reject); runner `subscribe(evil)` → `ok:false` naming origin pinning, **no browser**.

**Gates**: `tsc --noEmit` 0 errors · `npm run build` pass · `npm run test:unit` **561/561** (0 fail, incl. closure + capability-dispatch). Not committed.

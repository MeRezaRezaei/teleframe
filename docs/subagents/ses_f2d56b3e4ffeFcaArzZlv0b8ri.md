# Subagent report `ses_f2d56b3e4ffeFcaArzZlv0b8ri`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d57e348ffe41dDxF2QVDgOst`
- title: Scan verbatim 1200-1989 for new work (@explore subagent)
- started: 2026-09-24T09:05:05Z
- messages: 9
- tokens in/out/reasoning: 22813/10543/0

---

Research complete. I read the full 1200-1989 range, un-truncated line 1495, and cross-checked each candidate against the repo/gh to separate implemented from genuinely unimplemented.

## Verbatim extraction — concrete asks (line → status → goal)

- **Login simplification gate (1495)**: "the exact thing i think i need before calling the fisrt version of this app done" = xhost+ display-share login storing data in `ui2api` user; OS-wide Chrome profile scan (localStorage+cookie per domain) with **checkbox indexing**; per-account storage "related to specific auth info email"; aggregation + future cross-site orchestration ("not now"). → **Implemented** (`xhost-capture.ts`, `profile-scan.ts`, vault/accounts; aggregation deferred by user).
- **Copy-chrome login directive (1957)**: "several ways to copy a user chrome cookie and local storage… inject them… no need to open chrome in xhost+" — user already copied real Chrome. → Done (`add-all`, session vault); logging in via copy+ingest is "the only login system we need for now" (1965).
- **Core/packages repo (1550)**: core app (no chrome/playwright) + per-site map package so "core and… laravel… install the same map package" → api call becomes function call "in any programming language". → **Partial**: registry repo `MeRezaRezaei/ui2api-registry` exists (migrated, NORMALIZED.md, fold #16 re-sync); **only PHP/Laravel generator exists (`lang-php.ts`)**; no separate core repo visible; other languages unmade.
- **Registry-really-becomes-registry (1555, 1862)**: "seprate the current codes… put them in the registery… the registery really becomes the registery first". → Done (registry repo live; local `capabilities/` byte-for-byte re-synced).
- **Daemon/status rebuild (1245/1365/1390, 1733)**: status→pool warm/idle/busy works; EADDRINUSE/stale-daemon lesson = restart promptd on current code; "put timeout" on commands. → Done + process discipline.
- **Temp/storage hygiene (1960)**: "temp files filled the storage clear them". → **Fixed**: `u2a-scan-read-` leak now `rmSync`ed in finally (profile-scan.ts:136); zero-residue documented. (browser.ts:267 `ui2api-chrome-` mkdtemp cleanup unverified.)
- **JS-function execution model (1812)**: index site JS functions, inject DOM + call function instead of mouse/keyboard, "reload the page each time" after success. → **Implemented** (`js-exec.ts`, reload-after-success asserted).
- **Capability characteristics entropy (1520/1525)**: per-account limits (gemini pro vs free, restriction messages, model availability) — "find a way to let us know characteristics of the site". → **Partial**: capability-probe exists; friction reduction ongoing.
- **hy3 (1423)**: "i want kimi and hy3 to be used like this" after google AI+gemini. → **Unmet**: hy3d.tencent.ai image surface never live-verified (AGENTS.md).
- **DONE gate (1970/1973)**: "if all sites work including aparat youtube the three ai kimi tendcent hy3 deepseek and gemini google search we are done" (+ google AI Mode). → **Not fully green**: google-ai-search stays BLOCKED, gemini Search grounding signed-out on replay (gemini.ts:446) — user's own done-criterion open.
- **Full map functions→api→ui (1978)**: closure tested (`function-api-ui-closure.test.ts`). → Done.
- **omni-route-broken (1952)**: "continue without it… so you dont search for omni again" — integration ask (1693/1748) **shelved** until user re-enables; ui2api stays a separate lib.
- **Zero to sell (1986/1989)**: "start new phases… zero to sell… audit and become ready for production" = production/security/packaging/docs audit → sellable state. → Current open phase.
- **429 directive (1983)**: upstream not ours; "always do full power" (process).
- **Hand-off/commit-push before sudden stop (1912/1947)**; infinite verbatim loop (1907) — process constraints.

**Genuinely unimplemented, actionable next**: (1) close google-ai-search/google-AI-Mode via real attached Chrome to satisfy the user's DONE gate; (2) hy3d.tencent.ai image-round-trip verification; (3) map-package generators beyond PHP (Python/Go/JS); (4) core-app separation from chrome/playwright; (5) deeper per-account entitlement probing.

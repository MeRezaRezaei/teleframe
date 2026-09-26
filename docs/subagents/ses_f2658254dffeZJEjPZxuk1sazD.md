# Subagent report `ses_f2658254dffeZJEjPZxuk1sazD`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2659db89ffeyp0sSaXCRZJUIq`
- title: Audit non-verbatim gates falsifiability (@general subagent)
- started: 2026-09-25T17:40:51Z
- messages: 26
- tokens in/out/reasoning: 40531/8834/7272

---

## AUDIT REPORT (measured, read-only; repo untouched, all mutation in `/tmp/codeg-acp/*`)

**Baseline runs:** combined 5-suite run = **346 tests / 346 pass / 0 fail**. Per-file: capability-dispatch **29**, validate-packages **298**, validate-registry **9**, restriction-markers **7**, function-doc-truth **3** (closure, extra: **135**). `node scripts/validate-registry.mjs` → `no packages to validate`, **exit 1**. `node scripts/measure-function-map.mjs` → packages 33, manifest caps 161, real runners 14 = 85 caps, gated 19 = 76 caps, routes 33, chatProfiles 23.

**GATE 1 — scripts/validate-registry.mjs** | falsifiable: **yes** — `process.exit(failed?1:0)` :152; negatives "rejects an evasion package" / "rejects a siteId that does not match the folder" (validate-registry.test.ts:47,70), /tmp run printed `FAIL …: forbidden term …` exit 1 | silent-skip: **no** (empty dir → :146 `exit 1`) | scope drift: **YES — 0 of 33**; hardcoded path `"packages"` (:138) does not exist; repo packages live in `capabilities/`, and `validatePackage` is never applied to them (only `validateManifest` is imported, hub/api.ts:2) | hardcoded: none

**GATE 2 — test/validate-packages.test.ts** | falsifiable: **yes** — :133 `assert.strictEqual(profile.id, pkgName)`; /tmp broke kimi's `profile.json` id → `✖ C. profile.json id matches package dir`, 296/298 | silent-skip: **no** for discovery (empty `capabilities/` → :277-292 fails) but **149 tolerated diagnostics**: 80 `recipe:null` `continue` (:112), 9 "ships no recipe" (:117), 23 "no metadata.json" (`return` :143), 31 non-canonical actions warn-only (:234) | scope drift: **no** — dynamic readdir covers 33/33 | hardcoded: `expected` 10 names :278 (floor, not ceiling — fine)

**GATE 3 — test/capability-dispatch.test.ts** | falsifiable: **yes** — :275 `assert.deepEqual(dispatch, manifestIds)`; /tmp added `gemini_ghost_cap` → `AssertionError: gemini: manifest<->dispatch drift detected`, 28/29 | silent-skip: **NO** (`:248-249` length>0 floors) | scope drift: **YES — 14 of 33** runners drift-checked (85 of 161 caps); the other 19/76 rely on function-api-ui-closure | hardcoded: `RUNNERS` 14 entries :70-169 vs **33** on disk

**GATE 4 — measure-function-map.mjs + function-doc-truth** | falsifiable: **yes** — :28-35 `assert.equal(census(…), real…)`; /tmp doc `PACKAGES: 99` → test 1 FAILED | silent-skip: minor — `capabilityRouteCount()` :73 returns `0` on no-match; caught only by closure test B | scope drift: **YES** — measures 6 quantities, zero source functions; `realRunnerIds()`/`gatedIds()` are regexes over two *test* files (:47,:53) | hardcoded: none in script; "33" in test title :73 (prose only)

**GATE 5 — test/restriction-markers.test.ts** | falsifiable: **yes** — :69 valid-kind; /tmp `kind:"limit"`→`limitX` → `AssertionError: invalid marker kind "limitX"`; stripping perplexity's array → :55 fired | silent-skip: **YES** | scope drift: **YES** | hardcoded: `PROFILE_IDS` 11 :29-41 (= 11 real builtins, aligned), `markerBlocks.length >= 11` :64, `PACKAGED_CHAT_PROFILES` **14** :105-120 vs **24** chat-shaped profiles on disk

## TOP DEFECTS

1. **capability-dispatch.test.ts:274-277 + :288** — the negative pin is tautological: in /tmp I set `HARD_FAIL_ON_DRIFT=false` and deleted the real `assert.deepEqual(dispatch, manifestIds)`; a real `gemini_ghost` drift then passed **29/29** with only a `ℹ DRIFT` diagnostic, while the pin at :288 still printed ✔.
2. **restriction-markers.test.ts:105-120** — /tmp: a NEW chat-shaped package `capabilities/newchat/profile.json` with composer+answer and **zero** restrictionMarkers → **7/7 pass, 0 fail**. The hardcoded 14-id allowlist never sees it.
3. **scripts/validate-registry.mjs:138** — CLI validates `packages/` (absent) → **0 of 33** real packages checked; every real package is missing `metadata.json` (23/33) yet nothing in this repo gate says so.
4. **capability-dispatch.test.ts:70** — `RUNNERS` hardcodes 14 runners; **33** exist on disk, so 19 packages/76 manifest capabilities have no hard manifest↔dispatch pin in this gate.
5. **measure-function-map.mjs** — named a "function map" but measures 6 aggregate counts (packages/caps/routes/chat-profiles) and **0** of the 188 exported functions / 39 classes / 436 exported symbols in `src/` (87 modules).

**Clean:** none of the five is fully clean; GATE 2 is the strongest (only documented tolerances).

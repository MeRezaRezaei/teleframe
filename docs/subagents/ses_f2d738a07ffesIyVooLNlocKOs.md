# Subagent report `ses_f2d738a07ffesIyVooLNlocKOs`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d744067ffeVIN29l1rRj52Cn`
- title: Wigolo CI feasibility audit (@explore subagent)
- started: 2026-09-24T08:33:35Z
- messages: 8
- tokens in/out/reasoning: 71326/4831/0

---

# Audit: wigolo-engine tests in GitHub Actions CI

## 1. Skip guard & tests (`test/wigolo-engine.test.ts`)
- Detection: path/env check + spawn. `:22` `const WIGOLO_REPO = process.env.WIGOLO_REPO ?? resolve(ROOT, "..", "wigolo")`; `:53` `if (!existsSync(indexTs) || !existsSync(join(WIGOLO_REPO, "package.json")))` rejects. Setup catches at `:100-116`, sets `env=null`; each of the 4 `it()` tests (`:138,146,154,187` — dom.extract, replay, map tool, dom.click) calls `maybe()` → `:132` `t.skip("wigolo daemon unavailable (no wigolo repo) — skipping wigolo-engine test")`.
- Un-skip: checkout + `npm ci` in a wigolo clone, set `WIGOLO_REPO`. Hermetic once up: spawns `tsx src/index.ts serve` `:58`, loopback `/health` poll `:74-77`; test 1 explicitly "no browser needed" `:138`; dom.click tolerates graceful fallback `:190-193`. No external repo URL constant — only comment `:4` "default: ../wigolo".

## 2. Wigolo detection elsewhere
- Only `WIGOLO_REPO` (test-only): `docs/ENGINE.md:152` `| WIGOLO_REPO | (test only) | Path used by test/wigolo-engine.test.ts ... |`. Default location `../wigolo` (test `:22`). Local clone `/home/me/Documents/projects/wigolo` has TWO public remotes: fork `github.com/MeRezaRezaei/wigolo` + upstream `github.com/KnockOutEZ/wigolo` (both HTTP 200). Repo is public.

## 3. ci.yml feasibility — REAL, not over-engineering
Needs: (a) checkout wigolo (public), (b) `npm ci` in it (daemon spawns with `cwd: WIGOLO_REPO`, deps incl. tsx), (c) chromium. The local blocker was OS-specific: playwright 1.60 couldn't install on ubuntu26.04-x64 (`src/verbatim/ledger.md:194` — gates closed only via pw 1.61 alignment, which is an **uncommitted** working-tree change on fork branch `fix/apply-auth-storage-state`, not pushed). `ubuntu-latest` (24.04) supports pw 1.60 → `npx playwright install chromium` in the wigolo clone satisfies lazy warmup; tests use loopback only, no external network at runtime. Risks: fork carries the fix unpushed; daemon needs wigolo's own playwright install (CI's `ci.yml:24` install belongs to ui2api's pw version, not wigolo's).

## 4. Guard parity with vault skips
Identical honest pattern: `test/account-surface.test.ts:46-48`/`registry.test.ts:15` `vaultPresent()` = `existsSync(data/sessions/<host>/accounts.json)` → `t.skip("…data/ is gitignored — clean checkout has none")`. Wigolo uses the same `env-null → t.skip` shape; `docs/verbatim-goals.md:287,381` explicitly cites wigolo-engine:132 as the model and records the 4 wigolo + 4 vault skips as environment-gated ("closing them would mean committing data/ (red line) or the separate wigolo repo").

**Verdict:** extractable — the meal is a public repo + files + npm ci + chromium on a pw-supported OS; the only genuine wall (26.04 warmup) does not exist on ubuntu-latest. Effort: ~3 ci.yml steps. Honest caveat: must decide fork-vs-upstream and push (or drop) the pw fix.

# Subagent report `ses_f87609c43ffeKXk4xrEPYgnBix`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Final branch review teleframe (@general subagent)
- started: 2026-09-06T21:28:26Z
- messages: 18
- tokens in/out/reasoning: 123747/11748/0

---

# Whole-Branch Review: teleframe consolidation (3010a2f..1865abb)

## Verdict: BLOCKED — on exactly 2 narrow fixes (CLI fatals + red CI). Core consolidation is sound; everything else can follow.

`composer verify` re-run by me: **green — 257 tests / 2613 assertions + phpstan [OK]**. Diff audit: **zero added lines anywhere in the branch carry `Teleproto`/`teleproto`** (ledgered exceptions aside). Constraints verified at HEAD: no `preg_*` in src/Core (phpstan-disallowed + grep), no `illuminate/*` usage in src/Core (the guarded `config()` call in `src/Core/MTProto/Client.php:126` is pre-existing, rename-only), single package `merezarezaei/teleframe`.

## Spec coverage

| Plan task | Deliverable | Evidence at HEAD | Status |
|---|---|---|---|
| 1 | Unified composer.json, src/{Core,Bot,Laravel,Schema}, packages/ gone | HEAD manifest matches plan + ledgered restorations (phpseclib, dotenv, prompts, ext-*); `packages/` absent from tree; PSR-4 4-path map + Laravel extra | DONE |
| 2 | Teleproto→Teleframe rename in src/ | `rg -i teleproto src/` → 0 hits (only ledgered `../teleproto` path refs & DB name, which live outside src/) | DONE |
| 3 | Unified tests + phpunit.xml.dist, 4 suites | tests/{Core,Bot,Laravel,Schema}; root phpunit.xml.dist; 257/2613 green | DONE |
| 4 | bin/ generators, SchemaArtifacts, root phpstan.neon.dist | 6 generators in bin/ with corrected src/ paths (dual-ns builders per ruling); SchemaArtifacts PACKAGE=`merezarezaei/teleframe`; phpstan.neon.dist incl. spaze extension + `preg_*` disallow scoped to Core | DONE |
| 5 | teleclient on teleframe | `../teleclient/composer.json` requires `merezarezaei/teleframe` via path repo (ledgered); src renamed; ledger: 325 tests + phpstan green | DONE (1 minor, below) |

## Findings

**Critical**
1. `examples/{live-login,live-doctor,batch-bench}.php` still `use MeRezaRezaei\Teleproto\*`. `bin/teleframe` `login`/`doctor` subcommands `require` examples/live-{login,doctor}.php (bin/teleframe:32,36) → **fatal Class-not-found on `./bin/teleframe login|doctor`**. Untested (examples outside phpunit) and invisible to phpstan (paths: src only). Violates the plan's Atomic-Rename constraint in shipped runtime code. ~15-min mechanical fix.

**Important**
2. `.github/workflows/run-tests.yml:27` validates `packages/{core,schema,laravel,bot}` — deleted dirs → **CI red on first push to main**. Line 31 also runs `composer test --working-dir=plugins/monorepo` (stale monorepo tooling that arguably shouldn't survive the single-package rule). Fix workflow (and decide fate of `plugins/` + orphaned `scripts/verify-monorepo.sh`, which references `vendor/merezarezaei/teleproto-*` and `packages/schema/bin/*`).

**Minor**
3. teleclient `src/Schema/Generator/TeleframeSchemeLoader.php:104` — last-resort fallback returns `vendor/merezarezaei/teleproto/schema/sources`: stale pkg name **and** stale layout (`src/Schema/schema/sources` now). Dead tier in practice (tiers 2–3 hit first); fix in teleclient.
4. composer.json declares no `bin` — `bin/teleframe` not exposed as `vendor/bin/teleframe` to composer consumers (README promises it). Before Packagist publish.
5. New `composer verify` = phpunit + phpstan only; old chain's regeneration-idempotence `--check` drift gates were dropped. Guardrail regression for the generated-artifacts rule; nothing runs `--check` anymore.
6. Observation, no action: plan/HEAD scope preg-ban to Core only; old per-package configs banned preg in all src. Current src/ contains no preg anywhere — policy simply looser than before, as the plan intended.

## Deferred-minor triage (from ledger)

| Deferred item | Must fix before "done"? |
|---|---|
| AGENTS.md refresh | **Yes, at merge** — it actively misdirects future agents (packages/* paths, `teleproto:*` commands, old verify gates) |
| README/llms.txt/CHANGELOG/.github-SUPPORT refresh | No — but README **before Packagist publish** (badges point at teleproto repo, install says `teleproto-laravel`) |
| Root dir + GitHub repo rename | No — coordinate with teleclient `../teleproto` path-repo refs (ledgered) |
| teleclient DB/folder rulings (`teleproto_night_test`, `../teleproto`) | No — ledgered infra state |

Plus my items 2–5 above: CI workflow is must-fix (part of blocker #2); items 3–5 ship later.

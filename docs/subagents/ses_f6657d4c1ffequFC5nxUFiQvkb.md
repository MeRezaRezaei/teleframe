# Subagent report `ses_f6657d4c1ffequFC5nxUFiQvkb`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Scout C: docs/tests boundary (@general subagent)
- started: 2026-09-13T07:25:30Z
- messages: 24
- tokens in/out/reasoning: 48826/15744/0

---

All evidence gathered. Here's the analysis.

---

## DOCS_ANALYSIS_VERDICT

**EXCLUDE `docs/analysis/` wholesale (309 files, 1.5 MB) — with one caveat.**

These are machine-generated per-file "Call Docs" produced by an agent protocol (`docs/project_brain/ANALYSIS_PROTOCOL.md`) that instructs sub-agents to write line-by-line summaries. They are *prose re-descriptions of code* — the exact redundancy a knowledge-graph extraction should avoid:

- **Samples confirming (b) value**: `docs/analysis/app/adminController_uc_logic.md` and `payController_logic.md` are genuinely condensed business invariants (60UC/24h rate-limit, HMAC-SHA256 `pgsl_sig` anti-tamper base string, wallet reservation vs. deduction timing, Saman gateway verification loop). These are the *only* documents in the snapshot that state these rules in distilled form.
- **Samples confirming (a) noise**: `config/app.php.md` (12 lines restating Laravel boilerplate), `server.php.md`, `routes/web.md`, and 100+ `resources/views/**` blade summaries restate obvious framework/frontend trivia.
- **Killer problem — they leak live production secrets into prose.** Hardcoded values surfaced in the analysis docs: RapidAPI key `3c8ec20e…` (`translateController.md:24`), Madeline engine token `63v5554gr6s5gr4es51y778` (`MadeLine.md:23`), bearer `a55fa11346d41b28cb43ad1db4350c23120f175f` (`authuserController.md:24`), SMS API key `b60f73d7bacd6e6aaf7d73d7` (`sms.php.md:37`), CPU API key `19a9e3240e49520023da56be` (`cpuController.md:27`). Extracting these into the graph copies the credentials into a new doc set.
- Only 39/308 files are the condensed `*_logic.md` variant; the rest (269) are full Call-Docs.

Caveat: if a curated subset is ever wanted, take only the 39 `*_logic.md` business-invariant files and **scrub them for secrets**. Do not extract raw.

## DOCS_BRAIN/PLANS_VERDICT

`docs/project_brain/` is ~95% **agent process plumbing** — EXCLUDE. Specifics:

| File | Verdict |
|---|---|
| ENTRYPOINT, OPERATING_PROTOCOL, SESSION_STATE, BACKLOG, CHANGELOG_AI, ANALYSIS_LEDGER, ANALYSIS_PROTOCOL, BRAIN_EDIT_SAFETY, DOC_MAINTENANCE, HANDOFF_TEMPLATE, PROMPT_LIBRARY(.md + dir), MVP_CHECKLIST_TRACKER + mvp/, TEST_GATE, TEST_STANDARDS, ROADMAP, README | EXCLUDE (agent workflow) |
| ARCHITECTURE_SYNTHESIS.md, BACKLOG.md Phase 3–8, SESSION_STATE.md near-term | **DANGER: describe a "modernized" Service-layer app that does NOT match this legacy snapshot** (code has `adminController.php`, `MadeLine.php`, `cpuController.php` God-controllers). Extracting them would inject false architecture claims into the graph. EXCLUDE. |
| RISK_REGISTER.md, DECISION_LOG.md | Empty/one-row templates — EXCLUDE. |
| PROJECT_CONTEXT.md | Thin but the only honest project definition ("document existing behavior, no refactoring") — borderline; small INCLUDE nod. |
| **SESSION_STATE.md** | **LEAKS live admin credentials** (`username: MeRezaRezaei`, `password: Rez@9011438678`) — do not extract. |

**Worth including from `docs/` top-level + specs (these are true business documentation):**
- `docs/ai-playbook.md` (429 L), `docs/ai-nuances.md`, `docs/ai-global.md` — the AI deal-mediation support-bot ruleset (hard rules, phone-number privacy rules, escalation rules).
- `docs/ai-pricebook.md` (304 L) — pricing book auto-generated from 13,127 real transactions + management overrides (e.g., Boogati card ≈ 20M Toman).
- `docs/partner-gateway.md` — PGW partner-payment integration contract (HMAC callback signing, status codes, tables `pgw_partners`/`pgw_payments`).
- `docs/superpowers/specs/2026-08-05-uc-stale-order-cancel-design.md` + `2026-07-27-ai-ad-approval-design.md` — confirmed design specs with production metrics and exact cancel/refund rules.

## AI_BRAIN_VERDICT

**EXCLUDE (agent scaffolding, zero business logic).** `ai-brain/` is a reusable, project-agnostic "brain framework": install/update scripts, QUICKSTART/HOW_TO_ASK_AI/ORIGIN_AND_LESSONS (framework philosophy), and `TEMPLATE/` which is literally the same `docs/project_brain/*` template + `.agent-data` runtime scaffolding (auto_resume.sh, monitor_agent.py, gemini-home policies). The `TEMPLATE/docs/project_brain/PROMPT_LIBRARY/*` are *prompts that generate* analyses — not the analyses. Nothing here describes pubg-sell.ir business behavior.

## TESTS_VERDICT

**INCLUDE — meaningful, compact executable business specs (~4,773 LOC, 75 PHP files).**

- **Feature/** (10 files, 1,153 LOC): full request → gateway → callback → DB lifecycle tests for the real domains — `AccountPurchaseTest` (172 L), `PaymentRouterTest` (tests Saman redirect + cookie setup + verify), `BahamtaGatewayTest`, `InternationalPaymentTest`, `ReferralSystemTest` (referral % benefits), `TelegramAutomationTest`, `HamsterKeyTest`, `KycSubmissionTest`, `LeaderboardTest`, `SystemUtilitiesTest`.
- **Unit/Ai/** + **Unit/** (3,620 LOC): encode concrete business invariants the code never documents — `RedLineFilterTest` (phone-number-after-purchase rule, matches `ai-nuances.md`), `UcStaleTest` (stale-UC cancel rule, matches the superpowers spec), `WalletGuardTest`/`WalletControllerTest`, `AdViolationGuardTest`, `AdPolicyTest`, `ReceiptPickTest`, `ZaiClientTest`, `TgAlbumTest`, `InputSanitizerTest`, `VerifyAutoApproveTest`.
- **Dedup note:** the 17 root-level `tests/*.php` files are byte-identical duplicates of `tests/Unit/Ai/*.php` (16/17 SAME). Keep only `tests/Unit/Ai/`, `tests/Unit/`, `tests/Feature/`. Skip `tests/Browser/` (Dusk skeleton `ExampleTest`, page objects).

Usefulness: high — they are the shortest ground-truth encoding of live behavior and frequently the only place an invariant is written down. Treat the test *suite* as a single compact include, not per-test noise.

## ROOT_MD

| File | Lines | Verdict |
|---|---|---|
| README.md | 64 | **EXCLUDE** — stock Laravel boilerplate, zero project content |
| AGENTS.md | 19 | **EXCLUDE** — agent protocol pointer |
| GEMINI.md | 15 | **EXCLUDE** — agent protocol pointer |
| PROJECT_FILES_LIST.md | 418 | **EXCLUDE** — generated file inventory (auto-derived from code) |
| PROJECT_FILES_INDEX.md | 418 | **EXCLUDE** — generated byte-range index (noise) |
| PROJECT_FILES_DOCUMENTATION.md | 1,253 | **EXCLUDE** — generated one-line-per-file AI summaries; duplicates code in prose (73 KB cost, marginal signal) |

## AGENT_DATA_VERDICT

**EXCLUDE (15 tracked files).** `.agent-data/` = auto-resume/monitor scripts (`auto_resume.sh`, `auto_maintenance_loop.sh`, `auto_resume.pid`, `monitor_agent.py`) + Gemini-CLI runtime home (GEMINI.md identity, policies/*.toml, settings.json, projects.json, trustedFolders.json). `.gemini/` = MCP registration (`settings.json` — **leaks dev DB creds `mysql://root:root@127.0.0.1:3310` + absolute host paths**), the `pubg-sell-tools-mcp.js` dev-tools MCP server (wraps RabbitMQ/Centrifugo/Madeline mock — infra plumbing, not business logic), and `memory.jsonl` (2 lines of task-progress from the unrelated modernization effort). Nothing here is business logic; several files contain credentials/scaffolding that shouldn't propagate into an extraction.

## STORAGE_NOTE

Safe / no action. Only two tracked files, both `.gitignore` (`storage/app/.gitignore` = `*` except `public/`; `storage/app/public/.gitignore` = `*` except itself). No data files tracked; runtime artifacts referenced by code (`storage/app/last_sms_id.txt`) are git-ignored, so no leak. `storage/` adds nothing to the graph.

## INCLUDE_RECOMMENDATION

Paths that add genuine business-logic signal (in priority order):
1. `tests/Feature/*.php`, `tests/Unit/**/*.php` (not root-level, not `tests/Browser/`) — executable business spec
2. `docs/ai-playbook.md`, `docs/ai-nuances.md`, `docs/ai-global.md` — support-bot deal-mediation rules
3. `docs/ai-pricebook.md` — live market pricing/rules
4. `docs/partner-gateway.md` — PGW integration contract
5. `docs/superpowers/specs/*.md` — confirmed design specs (UC stale-cancel, AI ad-approval)
6. `docs/project_brain/PROJECT_CONTEXT.md` — the only honest project definition (thin)

## EXCLUDE_RECOMMENDATION

- `docs/analysis/**` (309 files) — generated; secret-leaking
- `docs/project_brain/**` except `PROJECT_CONTEXT.md` — agent plumbing; **SESSION_STATE.md leaks creds**; ARCHITECTURE_SYNTHESIS/BACKLOG describe a non-existent modernized state
- `ai-brain/**` (44 tracked files) — project-agnostic framework
- `.agent-data/`, `.gemini/` — runtime/credentials scaffolding
- Root `README.md`, `AGENTS.md`, `GEMINI.md`, `PROJECT_FILES_LIST.md`, `PROJECT_FILES_INDEX.md`, `PROJECT_FILES_DOCUMENTATION.md` — boilerplate/generated
- Root-level `tests/*.php` duplicates and `tests/Browser/`

## EVIDENCE

- `docs/analysis` = 309 files, 1.5 MB (`du -sh`), avg 48 L/file; breakdown app=156, resources=110, config=19, database=9, public=8, routes=4, bootstrap=1, server.php.md + investigate_site.js
- Generator protocol: `docs/project_brain/ANALYSIS_PROTOCOL.md`
- Value sample: `docs/analysis/app/adminController_uc_logic.md`; noise sample: `docs/analysis/config/app.php.md`
- Secrets: `docs/analysis/app/{MadeLine.md:23, translateController.md:24, authuserController.md:24, sms.php.md:37, cpuController.md:27}`; `docs/project_brain/SESSION_STATE.md:28` (admin username/password)
- Mismatch: `docs/project_brain/ARCHITECTURE_SYNTHESIS.md:4-9` (claims Service-layer) vs. actual `app/Http/Controllers/adminController.php` legacy God-controller
- Dups: `diff -q tests/AcknowledgementTest.php tests/Unit/Ai/AcknowledgementTest.php` → SAME for 16/17 root vs. Unit/Ai files
- Tracked: `git ls-files docs/analysis` = 309, `tests` = 78, `ai-brain` = 44, `.agent-data .gemini` = 15, `storage` = 2 (both `.gitignore`)
- `.gemini/settings.json` dev creds `mysql://root:root@127.0.0.1:3310/pubgsell`; `.gemini/memory.jsonl` = 2 lines task-progress only

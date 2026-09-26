# Subagent report `ses_f30447f43ffeu2MB8ERP22ZYtX`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 29 release cut runbook (@general subagent)
- started: 2026-09-23T19:26:07Z
- messages: 18
- tokens in/out/reasoning: 105762/23458/0

---

The only "placeholder" hit is pre-existing v0.1.0 content. All done.

## v0.25.0 release docs

**CHANGELOG.md** (+207 ln): v0.25.0 (GOAL 26 checkout flow / GOAL 27 lockdown / GOAL 28 CI gate + carried-over IRR payments), then honest reconstruction of v0.11.7→v0.24.0 from release commits (no tags past v0.11.0; shas cited).

**README.md** (+79 ln): new "Buy & use (visitor quickstart)" (register → 14-day Pro trial → /pricing → /checkout/{plan} → IRR pay → /console quota), "Development" (composer/npm/lint/test = CI gate), "Deployment" pointing at the runbook + Zarinpal sandbox-first path.

**runbook.md** (+115 ln): deploy sequence (`--no-dev`, `npm ci && build`, prod env pins), Verification (health probes + `prod-smoke` CI contract), Red-line budget-bounded rerun rules + snapshot-refresh discipline, committed vector-backup restore, Privacy & standing rules.

**Verification (grep-passed):** /register, /login, /console, /pricing, /checkout, /payment/verify, /payment/result all match `routes/web.php`; 15/15 `LAWSEARCH_*` etc. env names found in `.env.example`; `EMBEDDER_THREADS`/`OMP_NUM_THREADS`/`EMBEDDER_DTYPE`are process env honored by `services/embedder/main.py` (not app-config), correctly documented as such. Plan prices match `PlanSeeder` (pro 4M rial/mo, 5,000/day).

**Honesty rulings:** Zarinpal live stated as pending user-supplied `LAWSEARCH_ZARINPAL_MERCHANT_ID` (mock driver until then, no real money path); EN translation wave stated as ongoing (~7.1K of corpus); no keys or `LAWSEARCH_TRANSLATION_KEY` printed anywhere.

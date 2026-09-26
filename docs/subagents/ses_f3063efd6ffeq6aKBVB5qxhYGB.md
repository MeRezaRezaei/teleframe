# Subagent report `ses_f3063efd6ffeq6aKBVB5qxhYGB`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Extract production-readiness missions (@general subagent)
- started: 2026-09-23T18:51:46Z
- messages: 3
- tokens in/out/reasoning: 111836/2826/0

---

# Mission Extraction — Production-Readiness Phase (GOAL 26+)

Verbatim authority: "start new phases … do zero to sell … audit and become ready for production both backend and frontend" (verbatim.md:186); "do not stop until the project is ready for production" (verbatim.md:126).

Reality: zero-to-sell lane CLOSED (GOAL 25 v0.24.0, IRR payments verified). GOAL 6-cont parked (translation key, external — exclude). Next id: GOAL 26.

## Recommended missions (ordered by sellability impact)

**GOAL 26 — Frontend sell-through: interactive pricing → checkout → payment**
- Verbatim: "ready for production both backend and frontend."
- Gap: only static `resources/views/pricing.blade.php`; no live checkout flow or register/login API hit from frontend (`backend-audit.md` cites no token routes).
- Plan: (1) wire pricing/plan-select to session carts; (2) build `views/payment/checkout.blade.php` calling BillingController; (3) payment flow for free/pro/enterprise; (4) quota activation on payment; (5) crossover tests (FrontendManifestGateTest-style).
- Done: new subscriber pays→plan live; E2E verified, matching v0.24.0 payment gate.
- Files: `resources/views/pricing.blade.php`, `views/payment/*`, `app/Http/Controllers/BillingController.php`, `routes/web.php`, tests/Feature/BillingFrontendTest.php.

**GOAL 27 — Backend production lockdown (backend half)**
- Verbatim: "become ready for production"; red line "repo … full private … must not leak" (verbatim.md:176).
- Gap: `.env` lacks `SESSION_SECURE`, `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`; CORS open; `MCP_AUTH=disabled` default; stale `backend-audit.md`.
- Plan: (1) set prod cookie/CORS/Sanctum config; (2) gate MCP/auth probe; (3) refresh backend-audit.md; (4) env.example + secret hygiene pass; (5) hardening tests.
- Done: audit doc current; no open-door flags; session/CORS locked.
- Files: `config/cors.php`, `config/session.php`, `config/sanctum.php`, `.env.example`, `docs/ops/backend-audit.md`.

**GOAL 28 — Automated prod gate (CI + verification)**
- Verbatim: "PROVEN END-TO-END verification (not just unit gates)" (verbatim.md:70-71).
- Gap: no CI; `git status` clean of workflows; pint/phpunit unrun in pipeline.
- Plan: (1) GH Actions workflow (pint --dirty, phpunit --compact); (2) route/test manifest check; (3) prod smoke job (health probe + payment E2E); (4) fail-fast on debug-mode.
- Done: green CI on push; verification reproducible headlessly.
- Files: `.github/workflows/*`, composer.json script wiring.

**GOAL 29 — Launch checklist + release cut v0.25.0**
- Verbatim: "continue until every directive … is realized."
- Gap: README/release/documentation absent; dirty tree noise.
- Plan: (1) resolve dirty composer.json/lock; (2) release notes v0.25.0; (3) ops runbook (budget-bounded reruns).
- Files: `docs/ops/runbook.md`, composer.json.

No edits made. All claims cite git/verbatim/app files above.

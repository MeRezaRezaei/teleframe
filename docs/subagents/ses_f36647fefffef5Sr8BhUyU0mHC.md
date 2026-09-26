# Subagent report `ses_f36647fefffef5Sr8BhUyU0mHC`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36688cdaffelWda67OCPXjB70`
- title: Area A routes vs legacy audit (@general subagent)
- started: 2026-09-22T14:53:26Z
- messages: 26
- tokens in/out/reasoning: 431218/31789/44394

---

Done. Findings written to `docs/project_brain/reviews/raw-2026-09-22-sr-test/A-routes.md` (+ SESSION_STATE/BACKLOG/CHANGELOG_AI updated per protocol).

## Route audit summary

**Results: P0×1 · P1×2 · P2×2 · P3×3 · route:cache PASS** (199 compiled routes; read-only, evidence file A-routes.md).

- **P0 — G5 item STILL broken (1 of 2 checked routes):** `setnopinssyes` (web.php:370) points to `cpuController::setnopinssyes`, method absent → 500. It's admin-gated now (EnsureAdmin), but still live. All other G5 P0-2 routes were removed (no 500).
- **P1 — `POST pa` throttle bypass:** duplicate registration (web.php:320 throttled vs :487 unthrottled); last-wins drops `throttle:public_post` on `PaymentController::payA`.
- **P1 — `throttle:api` undefined:** Kernel api group uses it; only `public_post` limiter defined (RouteServiceProvider:45). Probe confirms null → `/api/user` throws. Legacy-inherited (identical in legacy), not a regression.
- **P2:** `post/agreag/setssyes` throttle dropped (admin.auth kept); dead redirect to removed `msg/sendtel` (ListingController.php:284).
- **P3:** `get.code.hamster` name lost (intentional), dead `newstatedomin` alias, stray asset route.
- **Verified fixed:** wc2026 views, anonymous-admin hardening, loginuser throttle, logout name-collision, MadeLine, authuserMiddleware (zero refs).
- **Missing vs legacy:** NX Panel (114 URIs + 30 controllers absent), AI control-room (3, =G18), PGW (4).

# Subagent report `ses_f66fd4f90ffe9vTJdkWiBoo7e0`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Write app overview+arch doc (@general subagent)
- started: 2026-09-13T04:24:45Z
- messages: 25
- tokens in/out/reasoning: 87712/20827/0

---

Wrote `docs/APP-OVERVIEW.md` (195 lines).

**Diagrams (Mermaid, fences verified balanced: 3 open / 3 close):**
1. 5a — `flowchart TD` layering: web flow (browser → routes → middleware → controllers → services → P3 models → `pubg_sell_clean`) vs Telegram flow (webhook → BotSupportService → legacy `BotUser`→`users`), plus MadeLine frozen edge; both DBs (`mysql`/`admin_pubg_clone`, `pubg_sell_clean`) drawn as cylinder rects.
2. 5b — `flowchart LR` listing-detail request lifecycle (`PublicController::showListing` → `StorefrontService` → P3 query + count cache → DB → view, `seen_count+3`).
3. 5c — C4-ish `flowchart LR` context: browser/Admin CMS/Telegram users + bot webhook, Saman + PGW partners, translate APIs, Redis (pma-sso), both MySQL DBs, MadelineProto sidecar FROZEN.

**Key facts verified while writing:** 45 P3 models pin `pubg_sell_clean` (grep), Laravel 8.75, PHP runtime 8.3.33 (container, platform-check off), `CACHE_DRIVER`/`SESSION_DRIVER` both `file`, `throttle:public_post` = 10/min/IP, HMAC session pattern, HMAC signing/data in `AdminFinancialService`/`PaymentService`, `noscrf/...` corrected to path-segment-only (not a CSRF bypass).

**Factual uncertainties found (flagged, not asserted as fact in doc):**
- `routes/web.php:425` wraps the `regcourse` route group in `authuserMiddleware`, but no such class exists in `app/Http/Middleware/` (only `authuser_class.php`/`authuserController.php` exist, and it isn't registered in `Kernel.php`). The doc notes the route group exists; the missing class is a likely latent fatal on that route.
- Legacy DB name `admin_pubg_clone` comes from `.env`/handoff docs, not from config defaults (config default is env-driven); clean DB `pubg_sell_clean` is the config default for the `pubg_sell_clean` connection.
- P3 model count: handoff docs say 44 wired; I verified 45 model files exist today, all pinning `pubg_sell_clean`. Doc says 45 (current state).

Did not touch any PHP/config/migration/route/test code. Did not reference `/var/www/pubg-sell.ir` as writable. Per scope, `docs/project_brain/*` session files were not updated (doc-only deliverable).

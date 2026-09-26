# Subagent report `ses_f2fa238a9ffexLQ07v04prvXNl`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 7) (@explore subagent)
- started: 2026-09-23T22:23:21Z
- messages: 27
- tokens in/out/reasoning: 97704/17572/0

---

## NEXT GOAL: G51 — Port the 7 missing live artisan commands (`ads:expire-old`, `ads:prune-videos`, `video:transcode`, `uc:cancel-stale`, `regprice:ai-review`, `verify:backfill-auto-approve`, `ai:analyze`) — operator/cron command-surface parity

**Verbatim slice** (docs/verbatim/2026-09-23-final-round-mission.md): "the goal this time is the full app working the same using new codes refactored both front and back" + "ingests the rest of app into the current refactor".

**Why uncovered (planes pass 6 didn't cover):** Pass 6 swept routes + called-but-missing *methods*; the artisan command surface was re-swept only in a stale pre-G18 graphify inventory claiming main had "only 12 Ad-* services". That premise is now false — the 55 `Services/Ai/*` files, `UcStale`, `UcStaleCancel`, `VerifyAutoApprove`, `PriceBook`, `AiSettings`, `clash` model all SHIP on main. What's missing are the thin operator/cron wrappers only:
- **`video:transcode` is called-but-missing from shipped code**: `AdPoster::dispatchTranscode()` (app/Services/Ai/AdPoster.php:180) shells `nohup … artisan video:transcode <id>`, reached via `createAd` (:527) ← BotSupport:2018. Today the refactored app launches a nonexistent command → mobile HEVC/mov videos never convert → "ویدیوی ارسالی از موبایل ممکن است در مرورگر پخش نشود".
- **`uc:cancel-stale`**: UcStale (DAYS=20, START_FROM=1405/05/14) + UcStaleCancel have ZERO production callers on main (tests only) — the refund guarantee won't run.
- **`ai:analyze`**: listed in closed G18's evidence but never shipped (9 of 10 ai:* commands) — bucketed-but-not-shipped.
- Legacy scheduler is dead (misspelled `schedule_esegregrs`); cron = external crontab → "Command not defined" on main.
- Excluded: `pgw:create-viewer` = G40-owned (SystemController/cms).

**Success criteria:** (1) port the 7 commands byte-close from legacy/live-2026-09-20, seams: `jdf`→JalaliService, `adminlog` (verify table/model or local seam), `nx_ai_price_reviews` self-ensureTable (no migration on main); (2) hermetic tests: `artisan list` registers all 7; `--dry/--dry-run/shadow` no-op-or-list paths, `regprice:ai-review` off-mode exit, `ai:analyze` writes report with zero quota, RED→GREEN proof for `Artisan::call('video:transcode')`; (3) full gate **936 passed / 4 skipped / 0 failures** upward-only + `php -l` clean; (4) commit+push main; BACKLOG/SESSION_STATE/CHANGELOG_AI updated. No live/MySQL/secrets.

**Swept-clean evidence:** config payment/payeer/youtube = env-parity (merchant IDs env-ized = intended; secrets operator-gated); temp_toggle (commission_display=7, vat_enabled=true) = G41 paystep-fee lane; uc/uc2/uc3 form actions byte-parity (short-tag→blade only); PGW throttle 30,1/60,1 identical; SMS templates 10449/53112 both ship (38853 = Kavenegar secret fragment, not template); G44 (msg/sendtel+SendtelHandoffParityTest), G46 (4 /pgw routes+PgwApi/PgwParity), G47 (loginkey+LoginKeyParityTest), G48 (contact/news+ContactNewsParityTest), G49 (takhfif+TakhfifParityTest), G50 (giftauthonce+GiftAuthOnceParityTest) — all routes+controllers+tests verified committed.

# Subagent report `ses_f2e07a4ddffenz4CzRO4RsXfUR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Analyze live capture: tests+crosscut (@general subagent)
- started: 2026-09-24T05:51:49Z
- messages: 21
- tokens in/out/reasoning: 60848/23698/0

---

Report written to `/tmp/codeg-acp/1585-6ba8c4f0/g62-analysis/tests-crosscut.md`.

## G62 Summary

**Counts:** Legacy suite = 38 runnable Unit files / 327 methods (17 top-level `tests/*Test.php` are dead FQCN duplicates of Unit/Ai twins; legacy `tests/Feature/` doesn't exist). Main = 135 files / 825 methods. Legacy deps dropped: only `phabel/phabel` (dormant, 0 PHP8 syntax in app) + `shetabit/payment`→`multipay` (migration confirmed). All 18 other SDKs kept.

**Top 5 gaps (all grep-verified):**
1. **`/charge/l/back` CSRF exemption dropped** — backup `VerifyCsrfToken.php:31` exempted; main `VerifyCsrfToken.php:16-29` doesn't; route live at `web.php:422`, Digipay POST-callbacks there (`BnplChargeController.php:82`, `DigipayDriver.php:16`) → 419.
2. **`msg/sendtel` exemption dropped** — G44 restored route (`web.php:513`) but not the backup's `:17` exemption.
3. **Bank reversal `reverseTrans()` absent** — legacy `app_sbpayment.php:459` (called `:282,:299`); main `PaymentService` has no reversal path.
4. **Buy-success chat links lost** — `adminController.php:6077,6080` `tg://resolve` چت با خریدار/فروشنده; 0 hits in main app.
5. **`TgAlbum` class + Telegram album capability dropped** from main (callers `createinput.php`, `Ai/AdApply.php`).

**Keyword matrix:** only `kharid` (2/0) — resolved as renamed-ported (`StorefrontService:261` `seen_count+3`). Non-gaps confirmed: paystep fee (G41 closed), ^09 phone normalization (ported), TableController (superset).

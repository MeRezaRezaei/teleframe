# Subagent report `ses_f31fa8fd3ffeRlXcW486mWdyIe`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 1) (@explore subagent)
- started: 2026-09-23T11:27:38Z
- messages: 11
- tokens in/out/reasoning: 139896/10060/56

---

**NEXT GOAL: G31 — Controller-level `/pay` entry-point parity tests (payA + POST pa + callbackA redirects; report #26)**

**Verbatim slice:** G19 order 2026-09-22 ~13:00 — "i want to know the weaknesses of the refactored code … the app must do the same thing only with refactored codes"; report #26 — "pay flow HTTP surface covered only indirectly (service-level); no controller-level parity test on `/pay*`, `callbackA/payA` redirects"; standing 2026-09-21 11:15:17 — "proved by automated tests".

**Why un-covered by G1–G30:** G20 consumed P0/P1 only; P2 consumed = #13/#14/#17/#20/#21/#23/#27 — #26 untouched. Verified in source at HEAD 4ad8148a: `PaymentController::payA` (web.php:325 `POST pa`, :488 `GET a/{price}`) has **zero** controller-level tests (only `G19RouteSecurityGuardTest:61` asserts single `pa` registration). `callbackA` (`ANY /pay/a`, :491) is partially covered — BahamtaGatewayTest 3 tests hit `/pay/a` with `Http::fake` and session vars, but only the bahamta branch. Saman/payeer/crypto branches, entry-point form rendering, and payA redirects remain service-level-only. Pattern is proven buildable hermetic (BahamtaGatewayTest + PayLaneParityTest: Http::fake + session + clean sqlite rows, no live gateway).

**Sweep evidence (fresh angles):** VerifyCsrfToken exempt list = 8 static (gateway callbacks + G18 AI + G26 bot/webhook) + MadeLine dynamic — no new weak lanes. Ruled P3 items re-confirmed unchanged: `setarchiveuc/18Ekn…` (legacy web.php:157 identical), `getnumbertogather*` (legacy :99-101 identical), `withoutVerifying`, migrate-guard, `/opt/courses`, seeder gating. No `.bak`/true TODO/FIXME residue (matches were Persian-comment false positives); AdPoster exec/shell_exec = escaped ffmpeg/ffprobe transcode lane (config-driven, post-G30). CI: composer validate present, `composer audit` (0 vulns) + route:list sanity still absent (#31 — secondary candidate). Residue noted: `DatabaseSeeder.php:25-26` env() survives G30 (guard scans app/ only) — config:cache-aware follow-up, parked.

**Success criteria:** (1) new RED→GREEN controller-level tests — `GET /a/{price}` + `POST pa` render correct per-gateway form/redirect (saman `value='…'` amount, bahamta session branch, payeer/crypto), callbackA return-path redirects, all on clean schema via Http::fake, zero real HTTP; (2) every pay surface (web.php:325/488/491 + pingpong) has a controller-level proof; (3) PayLaneParityTest 19/19 + PaymentRouterTest + BahamtaGatewayTest stay green; full gate **801 passed / 4 skipped / 0 failures** upward-only (CI); `php -l` clean; (4) commit + push `main`; BACKLOG #26 + guide pay lane + SESSION_STATE + CHANGELOG_AI updated. No deploy/live/MySQL/secrets.

# Subagent report `ses_f2e084ee9ffeCecyycvNRQnGHa`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Analyze live capture: controllers+routes (@general subagent)
- started: 2026-09-24T05:51:06Z
- messages: 60
- tokens in/out/reasoning: 118289/49459/0

---

Report written. Summary:

**Controllers+Routes diff — legacy vs main**
- **Numbers:** legacy 80 controller files (43 root + 6 Auth + 31 NextPanel) / 523 non-private methods; main 95 files (50 root + 7 Admin + 7 Auth + 31 NextPanel) / 530 methods. Routes: 346 legacy `Controller@action` refs vs 340 main; NX panel 122/122 full parity.
- **Method-level gaps on shared filenames: 157, all resolved** (moved to Services\Ai / SmsBulkController / PgwGateway / ReferralService / new controllers, or dead in legacy).
- **91 legacy route-actions have no live main route** — 86× `adminController.*` (audited: 89/112 moved, 23 dropped = all dead/backdoors; subagent table) + **11 dead/dangling in legacy itself** (`sendaccount*`, 4x commented `MadeLine@*`, Braintree `PaymentController@process`, 3x undefined `cpuController@*`, dangling `moarefController@moaref`).

**Top 5 impact gaps:** 1) `adminController.php` whole file (112 methods, lines 49–6394) rebuilt across PublicController/ListingController/OrderController/UCController/CourseController/Tournament/AdminPanelController. 2) `BotSupport.php:16/1992/…` — bot engine moved to `Services/Ai/BotSupport` + rebuilt `Services/Bot/BotSupportService`/`BotController` (`/bot/webhook`). 3) cpuController SMS suite → `SmsBulkController.php:26-290`. 4) MadeLine `CreateContact/CreateGroup/DeleteGroups/MadeLineIntegrityTest` (web.php:426-431) — commented in both trees. 5) `PaymentController.php:36 process` — dead Braintree stub.

**Verdict: 0 reachable legacy actions lost.** Report: `/tmp/codeg-acp/1585-6ba8c4f0/g62-analysis/controllers-routes.md` (+ 2 section files, 7 grep-verified spot-checks quoted).

# Subagent report `ses_f31c35beaffe9dNMOtJhJQOZuM`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 1) (@explore subagent)
- started: 2026-09-23T12:27:55Z
- messages: 10
- tokens in/out/reasoning: 106852/3630/8858

---

**NEXT GOAL: Port the legacy `rememberLinkAPayer` payer-attribution contract into refactored `/a` + `/pay/a` (bot-link deposits credited to nobody; `BotPay::markPaidByRef` orphaned)**

**Verbatim slice:** G31 close (docs/verbatim-goals.md:271): "OBSERVED DELTA (parked, NOT fixed): legacy payA called rememberLinkAPayer() (pgsl_LinkAPayer) — absent in current payA; **verify next extraction** whether intentional (pgsl not ported) or parity gap." + north star (2026-09-22): "run the same app with refactored codes again" + graphify `OPERATING_GAP_INVENTORY.md` A4e: "⚠️ Two legacy callback contracts DROPPED on CLEAN … to fix before cutover."

**Verdict (this extraction's assigned verification): PARITY GAP, not intentional.** Evidence at HEAD c9c66265:
- Legacy (`adminController.php:3563-3582/3593/3619/3671/3713`, in-repo): `?p=` bot token → `pgsl_LinkAPayer` + `pgsl_LinkAPayPending` session → `receiverParams(..., $payerA)` → `BotPay::markPaidByRef`; legacy comment: without it payments sit "با username خالی … در پنلِ کاربر اصلاً دیده نمی‌شد".
- Main `PaymentController::payA:23-40` never reads `?p=`/no payer session; `DepositService:104` passes `verifySamanPayment(..., null)`.
- pgsl lane **is** ported (`pgsl_LinkAPrice` set at payA:35; `pgsl_rowbuy`, `pgsl_bnpl_*` consumed) → "pgsl not ported" is false.
- `BotPay::markPaidByRef` exists (`BotPay.php:125`) with **zero callers** — orphaned port residue of exactly this flow.

**Why not G1–G32:** G31 added tests only ("NO production file touched"); no other goal covers payer attribution.

**Success criteria:** (1) port `rememberLinkAPayer` semantics into `payA` (GET+POST) and pass session payer into Saman verify/SbPayment username (no null where legacy passed `payerA`); (2) wire `markPaidByRef` call + session-clear on success; (3) `clearBuySession()`-equivalent on callback failure paths (same A4e delta #2); (4) RED→GREEN hermetic test: `?p=` token deposit → `sb_payments` row carries payer + bot row marked paid; (5) gate 801/4/0 upward, `php -l` clean, push `main`, BACKLOG/guide/CHANGELOG/SESSION_STATE updated. No deploy/live/MySQL/secrets.

**Sweep negatives:** route:list 200 routes → 0 missing methods; all 4 abandoned packages load-bearing (dawson/youtube NotificationController:209, fruitcake HandleCors Kernel:23, behat←vcard MadeLineProto:597, swiftmailer←framework); config env-keys vs `.env.example` = 0 missing; DatabaseSeeder env() = #28-ruled minor; report #1–#32 all consumed/ruled → seam EXHAUSTED; port queue (NX/7-files/fee/secrets) re-confirmed external/operator-gated.

# Subagent report `ses_f2cd89d6effeaqCpeZ9gqSvU9o`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 26) (@explore subagent)
- started: 2026-09-24T11:22:48Z
- messages: 36
- tokens in/out/reasoning: 161005/15023/285

---

Sweep complete across all five surfaces on the read-only main tree vs legacy/live-final-2026-09-24. Evidence:

**1. Die-surface (die/exit/abort/dd on money controllers)**
- payController: legacy dies at :40/69/81 (`اطلاعات تکمیلی ارسال نشد`, success/error JSON) → main :33/43/72/76 returns identical `response()`/JSON — behavior preserved, no guard dropped.
- walletController: main :190/195/222/227/253 and legacy :244/249/277/282/308 — same 5 dies, same texts, same order, same branch (admin-auth walls).
- PartnerGateway abort(404, MSG_PAY_LINK_INVALID) = documented closed G46 divergence (operator test spec demands 404).
- The hypothesized `قیمت فرمت صحیح نیست` guard does not exist in either tree. No validation die dropped on buy/sell/payback/UC/wallet/verify/charge.
- Legacy NextPanel money controllers: only 403/404 aborts, all mirrored in main.

**2. Transaction surface**
- Legacy had exactly ONE money transaction: walletController::kasr (beginTransaction + lockForUpdate, :401). Main preserves it via SettlementService::processSettlement (beginTransaction) and adds DB::transaction to OrderService (buy), PaymentService (payback/verify), WalletService credit/debit, ReferralService, moarefController.
- Legacy cpu() was NON-transactional (user save + cachelog save); main processWalletDeposit mirrors that same two-write shape — no transaction legacy wrapped was dropped. Main is equal-or-stricter on every money flow.

**3. Flash surface**
- Payeer: main `->with('error','msg')` keys identical to legacy (:94-135 vs legacy :97-111).
- Buy/UC/listing/customrequest redirects use `withErrors`+`withInput`; blades read `$errors`/`old()` — consistent.
- auth/verify.blade reads `session('pgsl_resent')` — a dead read: NEITHER main nor legacy ever sets it (mirrored dead branch, not a regression).

**4. Sleep surface**
- Legacy sleeps only in bulk-SMS admin loops (cpuController :509/:705). Main SmsBulkController:205 keeps sleep(2). No paid-rail sleep (payback/charge/verify retries) existed in legacy; none dropped.

**5. SMS template contract (enumerated)**
- Legacy panel sends: 28971 login ✅ UserLoginController:88; 59857 verify-accept ✅ VerifyAutoApprove:81; 59856 verify-reject ✅ NextPanel/VerifyController:233; 70128/70127 UC ✅ Admin/CourseUcController:105/109; 63697 codeprice ✅ RegpriceAiReview:166; 83184 eidaneh ✅ SmsBulk:280. 6/6 parity.
- Legacy sent NO charge/payback/refund SMS on any money event — nothing silently skipped; main adds (not drops) UcStaleCancel/BotAuth SMS.

No operator-visible crack found on any touched money path; the mine is spent.

**NO OTHER GOAL**

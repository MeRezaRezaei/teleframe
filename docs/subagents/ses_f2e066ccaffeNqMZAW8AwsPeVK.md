# Subagent report `ses_f2e066ccaffeNqMZAW8AwsPeVK`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e07a4ddffenz4CzRO4RsXfUR`
- title: Diff backup snapshots vs main (@general subagent)
- started: 2026-09-24T05:53:09Z
- messages: 44
- tokens in/out/reasoning: 54082/23541/0

---

## Analysis complete (read-only; no files touched)

**Top capability drops — live snapshot had, main lacks:**

1. **`/charge/l/back` lost its CSRF exemption.** Backup `20260902-csrf-customreq/VerifyCsrfToken.php:25` exempted `'/charge/l/back'`; main `app/Http/Middleware/VerifyCsrfToken.php:15-25` does **not**. Route is still live behind `web`/CSRF: `routes/web.php:422` → `BnplChargeController@back`, and Digipay **POSTs** the callback (`app/Bnpl/DigipayDriver.php:16`) with `'/charge/l/back'` as callback (`BnplChargeController.php:82`) → external BNPL callback will 419. Same for `"msg/sendtel"` (backup :13) — dropped from except, route live at `web.php:513`.

2. **Buy-success `tg://resolve` buyer/seller chat links.** Backup `adminController.php:6103-6122` (`$normalizePhone` 09→989, `چت با خریدار`/`چت با فروشنده`). `grep "چت با خریدار|Account purchase successful"` in main app/ → **ABSENT**; only Ai/ControlRoom.php:132 has a similar link (AI-support context).

3. **Bank-side reversal.** Backup `app_sbpayment.php:459 reverseTrans()` (gateway client: `sendBluePayRequest`:386, `sendParams`:479, `createResNum`:93) has no main counterpart — `PaymentService` only `initiateSaman/BluePay`+`verify` (`PaymentService.php:40-145`).

Also absent: `adssendallpm`(:108), `sendpmtoalluserbot`(createinput:358), `getwebservice/socialtools`(:1348), `sendpmvideo`, `heartuserehraz`(:1176) — main has routes only as comments (`web.php:164,193,257,278`).

**No-name-equivalent files:** `app_sbpayment.php` & `app_createinput.php` (→ `LegacyInputService`/`LegacyFormService`/Telegram services — covered). **Supersets, not drops:** NextPanel TableController, payments/layout blades, paystep (34/34 fee refs; fee=DB setting, both 0 literals — gap 4b closed by G41). Phone ^09 normalization is **fully ported** (`Services/Phone.php:36`, `PhoneNormalize:29`, NextPanel UserController:96 etc. + paystep JS) — port-guide "not ported" refuted.

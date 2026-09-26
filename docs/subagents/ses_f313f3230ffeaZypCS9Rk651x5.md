# Subagent report `ses_f313f3230ffeaZypCS9Rk651x5`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Execute G37 subagent (@general subagent)
- started: 2026-09-23T14:52:17Z
- messages: 149
- tokens in/out/reasoning: 702992/103415/1843

---

**G37 complete — pushed `origin/g37-fix` @ `7ef2a984` (working tree clean).**

All 7 phone-control files from `legacy/live-2026-09-20` (7554e3f9) ported to clean; main untouched, no force, no live refs.

**Phone service (RED→GREEN, real numbers):** `app/Services/Phone.php:1` — `convertDigits` (Persian+Arabic), `normalizePhone` (legacy createinput.php:21–48 byte-parity), `isValidMobile` (`^09[0-9]{9}$`), `storageUsername` (normalize-if-valid-else-raw). `tests/Unit/PhoneServiceTest.php` — **17 failed → 17 passed** (normalize prefix forms 98/+98/0098/10-digit, email→empty, null, storage behavior).

**Per-file port mapping:**
- `app/Console/Commands/PhoneNormalize.php` — `PhoneNormalize.php` + `createinput.php` normalizePhone (clean connection `pubg_sell_clean`; report-only default, `--execute` writes; users.username, purchases.buyer_username, sb_payments.username, custom_requests.username, tournament_participants.phone). Test: 2 passed.
- `app/Http/Requests/BuyAccountRequest.php` — legacy `paybuy` inline Validator block (adminController:5402–5425): pre-validation digit normalize + pubgen-email branch (5409–5415) + guest non-pubgen username `^09…` guard (5416–5425) with byte-exact Persian message; failure redirect `/r/{row}`. `OrderController::paybuy(BuyAccountRequest $reg)`.
- `UCController.php` — `ucbuy` guest guard + `getBuyerUsername` (`Phone::normalizePhone`); `CourseController::processPurchase` — guest normalize + guard, legacy shape.
- `DepositService.php:30` — getBuyerUsername guest branch fixed to namesite-aware (`pubgen`→email, else username, matching `sbpayment` numeric handling).
- `PaymentService.php` — username persisted via `Phone::storageUsername` (matches sbpayment line 71).
- `app/Services/PaymentsTableCellValidator.php` — legacy sbpayments cell-update guards (NextPanel/TableController::update) extracted for the P4 nxpanel port. Test: 6 passed.
- `resources/views/inc/paystep.blade.php` — legacy guest phone-enforcement JS ported into guest branch.
- Lang: `invalid_phone` keys added to `{fa,en}/{app,course,uc}.php`.

**NX-deferred:** `resources/views/nxpanel/partials/tables/payments.blade.php` ported verbatim but inert — depends on P4 `nxpanel.partials.th`, `nxCell`, `route('nxpanel.users.show')` (documented in-file).

**Smoke (local, CI-verified on push):** `php -l` clean on all 13 touched files; `--filter` run = **34 passed** (17 Phone + 6 TableCellValidator + 7 PaybuyInitiationParity + 2 command + 2 ControllerStandards, Persian-token hits still 100% justified).

**Notable finding:** `namesite` is merged into requests by `checkdomainMiddleware` from the HOST (tests default 'pubg'), overriding any POSTed value — same as legacy `$reg->namesite`. So the pubgen branch is host-gated and only fires on the pubgen domain-db; I assert it directly on the FormRequest.

**Commit:** `7ef2a984 feat(g37): phone-control parity — Phone service, normalize command, request guards, payments cell validator`. Pushed `origin/g37-fix` (new branch).

Note: I did not update `docs/project_brain/{SESSION_STATE,BACKLOG,CHANGELOG_AI}` this session — flagging per AGENTS.md; want me to commit that follow-up to `g37-fix`?

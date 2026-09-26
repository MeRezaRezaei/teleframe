# Subagent report `ses_f2ddc564bffeBeMTaahDIfcwJ4`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Fix G65-CAP: TG/finance capabilities (@general subagent)
- started: 2026-09-24T06:39:07Z
- messages: 65
- tokens in/out/reasoning: 235806/56135/158

---

Mission G65-CAP complete. **Commit `397e3742`** on `g65-cap` (not pushed).

## Per-capability report

1. **TgAlbum** — ported 1:1 from legacy → `app/Services/Ai/TgAlbum.php` (686 lines, full public API: ensureTable/collectMedia/mediaPayload/parseSendResult/sendRich/postTo/sendTo/put/info/get/all/forget/forgetAll/deleteOld). Content-format sender test green.
2. **BillMessenger** — ported 1:1 → `app/Services/BillMessenger.php` (+ enum-compatible `walletBillMsg` helper), wired into the legacy callers in `NotificationController`: `pmBillToPay` billsell → `sendBill()` (keeps the frozen `Http::assertSentCount(2)`), `sendPMSell` billcopy_w → `settleWallet()` after `creditUser`. Only adaptation: `config('madeline.url')` home.
3. **Chat links** — `OrderService::telegramChatLinks($buyerRaw,$sellerRaw)` static, legacy `09…→989…` dial normalize + `htmlspecialchars` escape, exact `👤/🛍️ tg://resolve` buyer/seller lines.
4. **reverseTrans** — `PaymentService::reverseTrans($revNumber)` with stored `$refNum` (set in `verifySamanPayment`), legacy x5 retry loop over the env-driven proxy rail (`action=reverseTransaction`), RED-LINE guard when `SAMAN_PROXY_URL` unset.
5. **WalletGuard** — ported 1:1 to `app/Services/WalletGuard.php`; `SettlementService::walletGuardMessage` now delegates to it (byte-parity kept, `KasrSettlementParityTest` green).
6. **Method surfaces** — `ZaiClient::maskKey/verifyKey` (fixes a latent fatal: `BotSupport.php` already called these), `AdApply::restore/undo/deleteTelegram` + 5 `CHANNEL_*` consts + `ensureSiteVars`, `AdReviewStore::VERDICTS/FLAG_FA/rejectionsFor/lastVerdict/query/todayCounts/markUndone/log` (log wired via `AdminPanelController::logsAdmin`, fail-open). Legacy `createinput`/`adminlog` dependencies intentionally not resurrected (absent on main).

## Verification
- `php -l` clean on all 13 touched files.
- `CapabilityRestoreParityTest` **8 passed** (RED first, GREEN after integration); fixed one test-infra bug in my own test (`Http::fake` first-match-wins → `Http::fakeSequence` for the 429 branch).
- Smoke `E2eGenerality|HandoffParity` **12 passed**; `AdminParityTest|KasrSettlementParityTest|BackofficeSideParityTest` **28 passed, 2 skipped** (pre-existing skips, unrelated).

Note: worktree `vendor/` was absent (gitignored) — I provisioned it via a hardlink copy of the main tree's vendor so tests run in-worktree; `.env` copied from `.env.testing` + `storage/framework/*` created. These are all gitignored, not committed (working tree clean, 0 entries).

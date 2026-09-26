# Subagent report `ses_f2e069907ffeO6ak0ARecLKDRz`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e07a4ddffenz4CzRO4RsXfUR`
- title: Map legacy tests to main (@explore subagent)
- started: 2026-09-24T05:52:58Z
- messages: 25
- tokens in/out/reasoning: 222504/36126/0

---

Analysis complete. Here is the final report.

## What we did / found

**Critical discovery — which legacy tests actually ran:** Legacy `phpunit.xml` scans **only `./tests/Unit`** (`tests/Feature` doesn't exist). The 17 top-level `tests/*Test.php` files (tests/AcknowledgementTest.php … TextStatsTest.php) were **never executed** by the committed legacy suite — and they are FQCN-duplicate shadows of the `tests/Unit/Ai/` twins (loading both fatals with "Cannot declare class"). They are stale copies; `tests/Unit/Ai/BotSupportFlowTest.php` is the newer version (has `delete_confirm` etc.). The 38-file `tests/Unit/` tree is the real legacy evidence.

## A. Legacy tests with NO main equivalent (18 files, all targets still live in `app/`)

- `tests/Unit/Ai/AcknowledgementTest.php` (TextStats::isAcknowledgement — still used by BridgeService/TemplateIndex/PlaybookAssembler/ExampleBank)
- `tests/Unit/Ai/TextStatsTest.php`, `tests/Unit/Ai/AiResponderTest.php`, `tests/Unit/Ai/DistillerTest.php`
- `tests/Unit/Ai/ExampleBankTest.php`, `tests/Unit/Ai/PlaybookAssemblerTest.php`, `tests/Unit/Ai/TemplateIndexTest.php`
- `tests/Unit/Ai/RoleResolverTest.php` (normalizePhone/roleFor/buildMap — used by 6 app files), `tests/Unit/Ai/ScrubberTest.php`
- `tests/Unit/Ai/AdminIntentTest.php` (still used in BotSupport:2361-2416), `tests/Unit/Ai/AdPolicyTest.php`, `tests/Unit/Ai/AiContactTest.php`
- `tests/Unit/Ai/ReceiptPickTest.php` (core of BotSupport/AdminActionExecutor), `tests/Unit/Ai/DmEscalationTest.php`
- `tests/Unit/Ai/AdPosterLinksTest.php`, `tests/Unit/Ai/AdPosterPaymentTest.php`, `tests/Unit/Ai/MediaPurgeTest.php` (AdPoster purge/link methods live; ExpireOldAds calls purgeVideo)
- `tests/Unit/UserNotifyTest.php` (AdminPenaltyOverdraftParityTest only mentions UserNotify in a comment; no text-message asserts)
- **Partial-only** (some behavior covered, key locked methods not): `BotSupportFlowTest` (only `handleDm` KYC chain via GiftAuthOnceParityTest; all flow-guards like `parsePriceToman`/`videoFileId`/`sameAdSignature` uncovered), `ControlRoomTest` (only ensureTable/createCard/staleReason; `renderCard`/`parseCallback`/`callbackData`/`renderClosed` uncovered), `DmFactsStatusTest` (`authFa`/`adStateFa` nowhere in main tests), `OrderFactsTest` (`renderAccount`/`partyPhones` uncovered), `GroupSamplerTest` (`quota()` floor/even-split uncovered — only `pick()` covered), `BotIngestTest` (`chatCandidates()` uncovered — only `resolveGroup` covered), `DmAdEditFieldsTest` (`fields`/`presoff`/labels uncovered), `BotDedicatedModeTest` (`wantsNewGroup`/`resolveMode` uncovered), `ZaiClientTest` (ask/parseResponse covered by PriceBookParityTest; `resolveModel` table/`estimateCost`/`contentBlocks` uncovered), `VerifyAutoApproveTest` (`green()`/`eligibleOnRefresh()` matrix uncovered — only `reward` + FROM_REFRESH marker), `Unit/Support/JalaliRangeTest.php` (JalaliRange still used by 5 app files but has ZERO tests; only new JalaliService got parity tests), `Unit/Support/AdPaymentTest.php` (only the label-reading direction covered via FinanceReport parity; `describe()` writing side uncovered).

## B. Defunct in legacy

- The 17 top-level `tests/*Test.php` shadow files (per legacy `phpunit.xml` they never ran; FQCN collisions with Unit/Ai twins).
- No other defunct: every referenced class exists in legacy (incl. `app/Support/AdPayment.php`, `app/Support/JalaliRange.php`).

## C. Counts

- Main: Feature 100 files/564 methods; Unit 30/241; CleanDataLayer 5/28 → **135 files, 833 methods** (incl. rewire/parity tests).
- Legacy runnable (Unit tree): **38 files, 327 methods**. Legacy shadow top-level: 17 files/108 methods.

## D. Dropped app classes

- `App\Services\Ai\TgAlbum` — **file gone from main; no replacement** (no album/mediaGroupId logic anywhere); TgAlbumTest → NO equivalent, behavior dropped.
- `App\Services\WalletGuard` — gone as a class; logic inlined into SettlementService (G54 comment) + WalletService `$allowNegative` flag; preserved & byte-parity-tested via `tests/Feature/KasrSettlementParityTest.php` and `tests/Feature/AdminPenaltyOverdraftParityTest.php` → WalletGuardTest HAS equivalent.

**Key main equivalent files:** `tests/Unit/AdGuardParityTest.php`, `tests/Unit/RedLineFilterParityTest.php`, `tests/Unit/FinanceReportParityTest.php`, `tests/Unit/UcStaleParityTest.php` + `UcStaleCancelFlowTest.php`, `tests/Feature/SendtelHandoffParityTest.php` (ginvfb cache assert), `tests/Unit/PriceBookParityTest.php`, `tests/Feature/GiftAuthOnceParityTest.php`, `tests/Feature/AiControlRoomTablesRewireTest*.php`, `tests/Feature/AiSupportControlRoomTest.php`.

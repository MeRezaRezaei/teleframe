# Subagent report `ses_f66f6e28effevwgoq0WxAFtwNu`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Write sequence/state diagrams (@general subagent)
- started: 2026-09-13T04:31:46Z
- messages: 27
- tokens in/out/reasoning: 79128/22966/0

---

Created **`docs/FLOWS.md`** (269 lines, 0 pre-existing mermaid files in repo before this).

**Diagrams (5):**
1. Buyer purchase flow — sequenceDiagram (8 participants incl. `SBPayment`)
2. Payment callback & gateway split — sequenceDiagram (clean `sb_payments` + wallet vs legacy `sbpayments`)
3. Referral flow — sequenceDiagram (cookie + moarefs/moareflogs counters)
4. Telegram bot webhook pipeline — sequenceDiagram (14-service dispatch)
5. Listing lifecycle — `stateDiagram-v2`

**Listing status enum used (from `app/Enums/ListingStatus.php`):** `Active = 0`, `Sold = 1`, `Pending = 2`, `Banned = 3`.

**Verification passed:** 5 ` ```mermaid ` opens / 5 closes; no `{}` or `[]` inside any mermaid label (only required `[*]` state syntax); labels ≤ 60 chars.

**Factual uncertainties / reality-checks (called out in the doc's Notes):**
- **No pending Purchase row pre-payment.** The brief asked to show "create Purchase status=pending", but code creates the Purchase only in `fulfillOrder`, already `PurchaseStatus::Paid`; the pre-payment marker is `SBPayment` `PaymentStatus::Pending`. Documented honestly.
- **"Wallet credit seller" isn't automatic** in the clean buy flow — it's the separate admin `billcopy_w` → `creditUser` step. Documented.
- **No bot→sbpayments read found.** Legacy `sbpayments` is consumed by the legacy bahamta verify flow (`sbpayment` model), not bots; `BotPaymentService` is score/tier/offer-based. Documented that way.
- **`nx_*` state marker doesn't exist.** Bot state is `users.last_query` / `users.last_request` (legacy `users` table via `App\Models\BotUser`); P3 `bot_users`/`bot_dm_states` are the deferred redesign.
- **P3 `Referral`/`ReferralLog` have no writer** yet — live referral writes are legacy `moarefs`/`moareflogs`.
- **`Banned` has no in-code transition** — enum exists, used only in queries; set externally.
- Buy route `/post/buy/acc` and `/mf/{codemoaref}` have no named routes; referenced by path+method/path+controller only.

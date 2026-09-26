# Subagent report `ses_f66f712e5fferFKOvlmXXQ5lUM`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Write ERD mermaid diagrams (@general subagent)
- started: 2026-09-13T04:31:34Z
- messages: 15
- tokens in/out/reasoning: 87341/20755/0

---

Done. `docs/database/ERD.md` written. Everything verified below.

**Verification results**
- Mermaid fences: 3 opening ```mermaid / 3 closing ``` — all balanced.
- `erDiagram` blocks: **3**.
- No stray `{` on any relationship/label line; all attribute lines are single-token `type name PK/FK/UK`.

**REPORT BACK**
- **File written:** `docs/database/ERD.md` — intro (dual-schema note + 26 legacy parity tables), then Diagrams 1–3 (Core marketplace, Payment w/ explicit `sbpayments` vs `sb_payments` split, Bot/Tournament/UC/Courses), each with a Notes bullet list and factual `Notes` from migrations + P3 models.

**Factual uncertainties / deviations hit**
1. **Spec says "4 diagrams" but enumerates only 3** (Diagram 1 Core marketplace, Diagram 2 Payment, Diagram 3 Bot/Tournament/UC/Courses). I produced exactly the 3 enumerated blocks; the Content/CMS domain is not enumerated and its migrations weren't specified to read, so I did not invent a 4th. If the 4th is genuinely wanted, it's Content/CMS (`pages, navs, sliders, tags, en_*, information_settings, cms_admins`) and I can add it on request.
2. **Your sample `purchases` columns were idealized.** Clean `purchases` has `user_id` (buyer), `listing_id`, `seller_key` (string, seller row key) — there are NO `buyer_id`/`seller_id` FKs. Likewise `listings` uses `name` (not `title`), `account` (not `game`), and `map_image` (not `image`); there is no `region` column. I used the real migration columns.
3. **`purchases → referral_logs` edge does not exist.** `referral_logs` has `referral_id → referrals` and `user_id → users` only; no `purchase_id` column. I drew `referrals → referral_logs` instead (task-spec edge corrected).
4. **`uc_orders` has no FK to `uc_products`** — orders denormalize UC metadata; `uc_products` is a standalone catalog. Only `users → uc_orders` via `user_id`.
5. **`bot_subgroups` (clean self-FK tree) ≠ legacy `subgroups`** (string `user_id`/`sub_id` referral join, no FK) — documented as a distinct split.
6. All clean `users` FKs in the payment chain (`sb_payments`, `gateway_transactions`, `receipts`, `pgw_payments`) are `nullable()->cascadeOnDelete()` — noted.

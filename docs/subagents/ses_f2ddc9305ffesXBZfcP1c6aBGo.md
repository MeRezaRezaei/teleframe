# Subagent report `ses_f2ddc9305ffesXBZfcP1c6aBGo`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Fix G64-CAP: PGW schema+indexes (@general subagent)
- started: 2026-09-24T06:38:52Z
- messages: 72
- tokens in/out/reasoning: 285501/53299/262

---

G64-CAP complete. Committed `58ac7fcb` (not pushed), working tree clean.

**Delivered**
- `database/migrations/2026_09_24_000002_pgw_schema_parity.php` — additive, fully-guarded (hasTable/hasColumn + custom `indexExists` via PRAGMA/SHOW INDEX since L8 lacks `Schema::hasIndex`):
  - Gap 1 — PGW financial columns: `pgw_partners(slug→unique, base_url, active, note)`, `pgw_payments(token→unique, res_num→unique, ref_num+idx, trace_no, card_pan, amount_toman, paid_at, settlement_id+idx)`, `pgw_settlements(partner_id+idx, gross/tax/net_toman, payments_count, ref, note, settled_by)`.
  - Gap 2 — `ux_buys_refnum`/`ux_ucs_refnum`/`ux_courses_buys_refnum` UNIQUE on `reference_number` (proven at runtime: duplicate insert rejected).
  - Gap 3 — nx_ai `role` + `nx_ai_role_cursor`, self-activating only where `nx_ai_observed` exists (preserves SchemaContractTest's exact-60 contract).
- `tests/Feature/PgwSchemaParityTest.php` — RED (5 fail w/o migration) → GREEN (6/6).
- 3 factories switched to per-row unique `reference_number` (`$this->faker->unique()`, not `fake()` — absent in L8).
- `G64_CAP_GAPS.md` — gap report (skipped: `ux_clashes_refnum`, `bnpl_gateways.credentials`, `pgw:create-viewer`).

**Regression**: 106 tests passed incl. SchemaContractTest (exact-60, no legacy tables, no camelCase, FKs indexed); MarketLaneParity/UcCourseClean/PgwApi/PgwParity/KasrSettlement/Finance/Bnpl/PayLane all green.

# Subagent report `ses_f2e07fc79ffeKOWwvNIiw6Z3Bc`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Analyze live capture: db+config (@general subagent)
- started: 2026-09-24T05:51:27Z
- messages: 21
- tokens in/out/reasoning: 40215/23331/0

---

Report: `/tmp/codeg-acp/1585-6ba8c4f0/g62-analysis/db-config.md`

**Numbers:** migrations 11→61; manual_sql 8 artifacts; factories 1→65; seeders 2→4; config 21→32 files (none dropped, 11 added); env keys 39→46 (strict superset, **zero** env gaps); DB connections 5→6 (+`pubg_sell_clean`); console commands 19→18.

**Top 5 gaps:**
1. **PGW financial schema gutted** — legacy `pgw_payments/partners/settlements` cols `token,res_num,ref_num,trace_no,card_pan,amount_toman,paid_at,settlement_id` + partner `slug,base_url,note,active` (`manual_sql/2026_pgw_tables.sql:20`, `:5`, `2026_pgw_settlements.sql:4`) absent in main `000019-21` — audit-loss on live migrate.
2. **Unique RefNum anti-double-settle dropped** — `ux_{ucs,buys,clashes,courses_buys}_refnum` (`2026_unique_refnum_indexes.sql:33-36`) vs main non-unique `index('reference_number')` (`000027:33`,`000008:48`,`000029:24`); `clashes` table has no main equivalent; only `listing_prices` kept the guard (G55 `2026_09_24_000001:29`).
3. **`nx_ai_observed.role` + `nx_ai_role_cursor`** — `manual/2026_07_24_ai_observed_role.sql:4,9`, no main migration.
4. **`telgroups` + composite idx** — `2026_telgroups_close_date_index.sql:22`, no main table.
5. **Push/BNPL data columns** — `push_subscriptions.last_sent_at` (`2026_analytics_push.sql:46`), `push_campaigns.sent_ok/sent_fail/admin` (:62-63), `bnpl_gateways.credentials` + 4 seeded gateway rows (`2026_bnpl_gateways.sql:18,57-61`) gone in main.

Also: legacy `schedule_esegregrs()` is misspelled/dead; main has zero schedule (5 hamsterkey/coins jobs never invoked anyway). `PgwCreateViewer` command + `cms` table dropped. **False alarm verified:** `purchase_kind`/`fee_rule_id`/discount/pay-gate columns ARE present in main `000008:34-35`.

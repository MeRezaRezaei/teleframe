# Subagent report `ses_f30095e78ffe3tfZE7b1AtO7DB`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M2-E4b implement fresh-start (@general subagent)
- started: 2026-09-23T20:30:42Z
- messages: 51
- tokens in/out/reasoning: 116580/61037/0

---

Done. Summary:

**fresh-start wiring (supervisor.py):** `main()` branch at `xray-fleet/supervisor.py:1221` (`sys.argv[1]=="fresh-start"` → `fresh_start()`, then falls through). Handler `fresh_start()` (+`fresh_boot_topology()`), boot path extracted to `boot_turn()` (`:1279`), called by main; 11 `fresh-start` occurrences (parser+handler+docs).

**Effects (all 5, per contract):** state.json→`{"account_cursor":0}` (pins gone), accounts.json→`{}`, egress-db→`{"ip_history":{}}`, stale `config_p*.json` removed, omni ledger→`{"ports":{},"history":{}}` via `reprox.save_ledger`. Boot: `boot_turn` detects nothing-to-resume → `fresh_boot_topology` pins CURRENT=warp0 (cursor 0), prewarms PAST/NEXT, cold chase re-pins only on COLD, GLOBAL re-pointed immediately. Credentials on disk untouched.

**Flagged deviations (sane readings):** 1) pre-existing boot skipped the chase on empty state — added empty-state branch (normal-restart path unchanged, no flags/defaults altered). 2) fresh boot bakes PAST/NEXT configs without leases so the chase can re-pin cleanly. 3) omni ledger path = `reprox.LEDGER_FILE` (sibling-owned), not WARP_STATE_DIR. 4) pre-existing PORTS(17881-3)/reprox.FLEET_PORTS(19881-3) mismatch — out-of-scope, test-d aligns via seam.

**Verify:** py_compile OK; suite **Ran 86** (was 81) **OK exit 0**; 5 new tests all pass; `grep -c fresh-start` = 11; git status shows only my files + siblings' untouched.

# Subagent report `ses_f2e006020ffehejmjWGQaJIXqh`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0acddaffefKg4M9bMA0NYl6`
- title: reprox module coverage map (@general subagent)
- started: 2026-09-24T05:59:45Z
- messages: 3
- tokens in/out/reasoning: 10367/1791/0

---

## reprox.py coverage map

**`main` (319)** — `test_main_without_apply_passes_dry_run_true:404`, `test_main_apply_gate_passes_dry_run_false:409` (fix is MOCKED in both). **UNTESTED:** `sync` subcommand path (342), `--db` override parsing (325–332), unknown-command (348).

**`fix` (267)** — `test_fix_defaults_to_dry_run_and_writes_nothing:362`, `test_apply_backs_up_before_write_and_repairs_dead_pins_only:416` (both via `reprox.fix()`, not `main`). **UNTESTED:** missing-ports warning (270–276), no-dead-pins early return (280–282), dry-run print (308–310), applied-print loop (315–316).

**`sync` (94)** — `test_sync_reads_ledger_ports_to_exact_persisted_ids:179`, `test_shift_aborts...:187`, `test_shift_uses_exactly_the_persisted_id:207`. `load_ledger` (51): via those + `:196,:209`. `save_ledger` (61): via `sync` to temp file. `live_fleet_map` (125): `:194`. `_slot_name` (44), `current_fleet_proxies` (68): indirect only, no direct assertion on tie-break logic (85–89).

**`collect_dead_pins` (149)** — `test_pin_without_proxy_id_is_left_alone:455`; live-pin skip via c1 in `:416`. **UNTESTED:** non-JSON, non-dict data, non-list pins (159–165), duplicate/idx paths.

**`pick_replacement` (178)** — `test_history_lookup_then_round_robin_then_none:480` (history/round-robin/none; current-ledger-preference partially).

**`backup_db` (198)** — `test_backup_copies_main_wal_and_shm:468`; order+writes in `:416`.

**`conn_records` (212)** / **`write_pins` (225)** — via `:416`; single-row read at `:465`. **UNTESTED:** missing-row (237), non-list accountProxies (241), out-of-range idx (246), WAL/pragma effects.

## Mission suspicion: real DB rewrite?

`test_apply_backs_up_before_write...:416` calls `fix(dry_run=False)` with `DB_PATH`/`LEDGER_FILE`/`BACKUP_DIR` **patched to a fresh temp dir** (`:305–321`). Ledger JSON, sqlite DB, WAL backup are genuinely written to **temp-dir files on disk** — but never the production `~/.omniroute/storage.sqlite` (reprox.py:38–41) or the real ledger at reprox.py:37. `--apply` through `main()` never performs a write (fix is mocked at `:409`). **No test exercises `--apply` end-to-end against real or production files.**

## Real-I/O-only paths
`backup_db`/`conn_records`/`write_pins` against default `DB_PATH`; WAL/SHM backup; `save_ledger` → repo `omni_proxy_ledger.json`; live Omni API via `omni.list_proxies` (dry-run warning branch `:270`).

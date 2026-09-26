# Subagent report `ses_f2e008667ffeSVbsP28ld3d0R4`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0acddaffefKg4M9bMA0NYl6`
- title: gen_config module coverage map (@general subagent)
- started: 2026-09-24T05:59:36Z
- messages: 3
- tokens in/out/reasoning: 15581/1539/0

---

## Coverage map for `xray-fleet/gen_config.py`

**Functions/behaviors → tests**
- `_accounts_dir()`:24 — indirect via every test (WGCF_ACCOUNTS_DIR temp seam); call-time env re-read exercised in all `render`/setUp paths.
- `parse_profile()`:36 — indirect via `build_single_config`; real temp-file fixture in every test. Edge lines (comments/skips:42, keyless lines:47, missing PrivateKey skip:95) **UNTESTED**.
- `v6_only_addresses()`:61 — via `test_inner_ipv4_absent_inside_tunnel` (address list carries no `.`); 
- `get_all_accounts()`:65 — **UNTESTED** (dir listing, `warp` prefix, conf-existence, sort).
- `account_key_map()`:79 — **UNTESTED** (cache + self-heal rebuild:89).
- `find_account_by_key()`:101 — **UNTESTED** (incl. empty-key branch:103).
- `build_single_config()`:108 — `test_env_set_renders_inbound_listen`, `test_env_set_concrete_v6`, `test_env_unset_default_unchanged`, `test_explicit_listen_ip_wins_over_env`, `test_wg_outbound_force_ipv6`, `test_routing_domain_strategy_asis`, `test_literal_ipv4_blackholed`, `test_inner_ipv4_absent_inside_tunnel`, `test_physical_endpoint_stays_ipv6_warp`, plus tag defaulting:111-112.

**Real-I/O paths mocked/fixtured away**
- Live `/opt/vpn/reference/warp-accounts` pool never read; all tests use temp fixtures. `os.listdir` / live-profile open/`Path.exists` branches untested. No subprocess/xray validation exists in module (tests mirror this: in-memory assert only).

**Env vars**
- `XRAY_LISTEN_ADDR`: all paths tested — set, unset→`127.0.0.1` default, explicit-param wins.
- `WGCF_ACCOUNTS_DIR`: call-time override tested; import-time default `ACCOUNTS_DIR`:19 **untested**.
- `WGCF_MTU`:20 — env-override path **untested** (only default 1280 asserted/in-tree).
- `WARP_ENDPOINT`:21 — env-override path **untested** (default asserted by `test_physical_endpoint_stays_ipv6_warp`).

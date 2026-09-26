# Subagent report `ses_f30690328ffeIbqspgGhYzUy27`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: Map repo current state (@explore subagent)
- started: 2026-09-23T18:46:13Z
- messages: 15
- tokens in/out/reasoning: 51127/10541/0

---

Both verifications pass; status appended. Report at `/tmp/codeg-acp/1585-765dfb8f/opencode/repo-state.md` (5 sections).

**repo-state summary:**
- **Components: 11** — supervisor (3-slot rotation daemon), gen_config (IPv6-only Xray builder), omni (OmniRoute client), reprox (proxy-id ledger/pin repair), register_accounts (paced wgcf registrar), 3 docs stubs, 2 legacy systemd units, archive of prior era.
- **Account configs: 341** dirs = 341 wgcf-profile.conf + 341 wgcf-account.toml (682 files), world-readable, committed, pushed to GitHub.
- **Docs-vs-reality gaps: 9** (README stale: 289→341 accounts, 6h-reaping gone, wrong API path, omni.py register role inverted; dead systemd units supervisor itself disables; missing referenced xray-fleet.service). 3 claims verified correct.
- **Top-3 fragility signals:** (1) 341 live WARP credentials (access_token/license_key/private_key) in git; (2) zero tests/CI, only stdlib, 14 bare `except: pass`; (3) single-point ipify dependency + hardcoded nix path/port twins.
- **Top-3 reliability gaps:** (1) credential exposure & no rotation path; (2) no observability — rotation ABORTs are journal-only, no alerting; (3) no test harness for the state machine and the untested sqlite pin-rewrite. Also: API retry/backoff and deploy single-source-of-truth.

No files modified in repo (git clean verified after py_compile pycache cleanup).

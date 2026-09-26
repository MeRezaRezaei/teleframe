# Subagent report `ses_f30118a5effepTcMHm8Vcu9ZWQ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M2-E4 fresh-start join doc (@general subagent)
- started: 2026-09-23T20:21:46Z
- messages: 27
- tokens in/out/reasoning: 53154/11185/0

---

Verification done. Summary:

**Contract declared** (for `python3 supervisor.py fresh-start`, a `main()` subcommand alongside stop/dead-ip/reprox):
1. Clear runtime state in `$WARP_STATE_DIR`: slot pins + `slots` + `account_cursor→0` (state.json), all lease records (accounts.json), `ip_history→{}` (egress-db.json), stale `configs/`; reset `omni_proxy_ledger.json` to empty — next boot **re-establishes from Omni's live registry** (`reprox.live_fleet_map()→sync()` rebuilds it at read; ABORT is reserved for a genuinely missing live slot proxy per 151bd42's read-only doctrine, never self-creation).
2. Then boot cold (32d6253 chase): warp0 is the first allocation, CURRENT only announced on a COLD egress, GLOBAL re-pointed; never serve a hot IP.
3. MUST NOT delete WARP credential files on disk (operator asset; register_accounts.py supplies fresh ones at warp0).

**Runbook outline**: use on new-server bring-up / after decommission / suspect join state; one command `python3 supervisor.py fresh-start`; verify heartbeat `resumed turn … CURRENT listening on :port with COLD egress`, port listening, first `run_cycle` within one ROTATE_INTERVAL ABORT-free; destructive to runtime state only, sequence with rotation boundary/PAST drain, never on a live box with clients.

**Verification outputs** (docs/fresh-start.md, only file I touched, no commit):
- `test -s docs/fresh-start.md` → PASS
- `grep -c '^## '` → 5 (≥3)
- `grep -c 'fresh-start'` → 7 (≥3)
- `git status` shows `?? docs/fresh-start.md` plus pre-existing sibling work (`M` gen_config/register_accounts/supervisor.py, `?? tests/test_*`) — untouched by me, already present at baseline.

# Subagent report `ses_f2d7e1ca4ffeCI0s7oIMxyXDA2`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: CR-R4 docs/ops/deploy review (@general subagent)
- started: 2026-09-24T08:22:02Z
- messages: 22
- tokens in/out/reasoning: 96127/19134/736

---

Read-only review complete. Ran `systemd-analyze verify deploy/*`: exit 0, no errors on the 3 units. Verified code anchors for ports (17881-83, `supervisor.py:123-127`), flock (`supervisor.lock`), monitor (60s/2-fail), `--forever`, `stop/dead-ip/reprox/fresh-start`, alert webhook, and install.sh flags (-n, idempotent rsync, units+enable+daemon-reload).

## Findings

**P1 — ops.md §17 step 2 is unrunnable on the current fleet.** `docs/operations.md:386-388` tells the operator to check `vpn-rotate/vpn-sweep/vpn-alerts/vpn-status` timers and `python3 py/status.py` — units/script §18 (`:419`), v1-record (§§12-16) and filesystem (`py/` gone) all declare deleted. One-line fix: replace step 2 with `systemctl status vpn-fleet omni-fleet-register` + `journalctl -u vpn-fleet` (matching §RUNBOOK).

**P1 — §17 credential paths don't match code defaults.** `docs/operations.md:367,380,384` make `/opt/vpn/warp-accounts` the authoritative/backup path, but gen_config/register read `/opt/vpn/reference/warp-accounts` (`xray-fleet/gen_config.py:17`, `register_accounts.py:36`), README:9/53 and RUNBOOK:446 agree; install.sh rsync excludes `reference/warp-accounts` from a deploy rooted at `/opt/vpn/warp-vpn-fleet`. Three competing account-store paths in the doc set; the mandatory backup may cover an empty/stale tree on a fresh server. One-line fix: reconcile §17 (and README tree :21) to `/opt/vpn/reference/warp-accounts` or state the WGCF/WARP_ACCOUNTS_DIR env override.

**P2 — "drains slots" is fiction.** `docs/operations.md:459` and `deploy/vpn-fleet.service:3-5` claim `stop`/SIGTERM soft-drains; code does `cleanup_all()` → immediate `pkill -f xray` (`supervisor.py:1149-1157`). One-line fix: "stops all xray fleet processes, exits 0".

**P2 — rotation doc says PAST is killed.** `xray-fleet/ARCHITECTURE.md:31-32` ("process is killed, port is freed"); code keeps it alive/pre-warmed (`supervisor.py:1137-1146`). Same drift at README:37. 

**P2 — §18 over-claims** `vpn-fleet-sweep.*` disabled at boot (`operations.md:419`); code disables only `vpn-fleet-rotate.{service,timer}` (`supervisor.py:1631-1646`).

**P2 — stale present-tense leftovers.** `docs/reliability-gaps.md:30` "slots now use 19881-19883"; fresh-start.md `cd /opt/vpn/xray-fleet` (`:130`) vs deploy prefix `/opt/vpn/warp-vpn-fleet`.

**P3 — stale code refs.** fresh-start.md line anchors (`:50,55,60-73,108` etc.) all ~150-450 lines off (subcommands now `:1577-1611`); ARCHITECTURE:7 cites `supervisor.py:319-342` for `next_free_account` (now `alloc_account` :424); README:70 cites :525-531 (actual consumer-only note :792). vpn-fleet.service:6 names `.fleet.lock`, code uses `supervisor.lock` (`:173`). install.sh writes env file un-chmodded (`:83`).

**Verdict: deploy layer sound (units/install.sh/timer verified consistent with CLI), but the RUNBOOK has two P1s making §17 (the "mandatory" operator checklist) untrustworthy — fix those before the fleet operator follows it.**

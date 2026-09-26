# Subagent report `ses_f2dc71170ffe3KKe853k4ESVVf`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-W2A capability matrix audit (@general subagent)
- started: 2026-09-24T07:02:21Z
- messages: 13
- tokens in/out/reasoning: 105363/8581/0

---

Capability matrix for Mission M4 (HEAD `ce54e7f`, suite verified **Ran 172, exit 0**):

| Capability (history promise) | Where (file:line) | Proof (test/evidence file:line or runbook) | Rating |
|---|---|---|---|
| 3-state past/current/next rotation, zero-downtime drain | supervisor.py:852 run_cycle; core.py:95 decide_shift | tests/test_core_rotation.py:150-156; test_supervisor_harness.py:102,134 | STRONG |
| 5-min cadence, env-overridable | supervisor.py `ROTATE_INTERVAL=300` | operations.md:436; prod cadence reset tests test_supervisor_prod.py:147,227 | STRONG |
| 48h no-repeat egress ledger (per-IP, single source) | core.py:80 cooldown_verdict; supervisor.py:183 prune_db | tests/test_egress_ledger.py:61,170 | STRONG |
| Cold-IP chase kill-and-reprobe, ABORT keeps CURRENT | core.py:59 acquire_cold_ip; supervisor.py:336 | tests/test_core_rotation.py:91-135 | STRONG |
| Burst-probe (≥N agreeing, route-flap) | supervisor.py:282 burst_probe | tests/test_supervisor_prod.py:210-224 | STRONG |
| Post-shift canary rollback to prior CURRENT | supervisor.py:1090-1120 | tests/test_core_rotation.py:319; harness:134 | STRONG |
| Never double-lease one account to two slots | core.py:110 LeaseLedger | tests/test_core_rotation.py:175,339 | STRONG |
| Round-robin IP-fresh cursor, wraps, persists | supervisor.py:424; core.py:40 | tests/test_core_rotation.py:64-85; prod:322-344 | STRONG |
| Non-destructive boot resume, never kills live sessions | core.py:193 boot_resume; supervisor.py:1295 | tests/test_core_rotation.py:223; harness | STRONG |
| Boot cold-IP enforcement + global re-point | supervisor.py:1362-1371 | tests/test_fresh_start.py:422; core_rotation:235 | STRONG |
| Pre-warmed NEXT (retired PAST) watched by heartbeat | supervisor.py run_cycle tail | tests/test_supervisor_monitor.py:206 | STRONG |
| 60s monitor, 2-fail early rotate, ~1s dead-ip wake, no hot-chase restart (32d6253) | core.py:430 monitor_tick; supervisor.py:1391 | tests/test_core_monitor.py:57-257; sup_monitor:173-296 | STRONG |
| dead-ip command: file+SIGUSR1, mark 48h, force rotation | supervisor.py:696,1160; core.py:265 | tests/test_supervisor_prod.py:351-460; core_rotation:275 | STRONG |
| IPv4 never leaks: AsIs/ForceIPv6/blackhole 0.0.0.0/0, probe-MUST-fail | gen_config.py:163; core.py:254 | tests/test_gen_config.py:147-191; core_rotation:264 | STRONG |
| WG endpoint bolted to IPv6 (no host-IPv4 429) | gen_config.py:19 | tests/test_gen_config.py:189 | STRONG |
| Paced self-registrar: 1/900s, 429 backoff, 5-fail give-up | register_accounts.py:41-49,216 | tests/test_register_accounts.py:163-331 | STRONG |
| Consumer-only Omni: read ledger, ABORT missing proxy, never create at shift | omni.py:151; supervisor.py:788,812 | tests/test_omni_reprox.py:193-244 | STRONG |
| reprox restore: dry-run, backup-before-write, dead-pin-only, --apply | reprox.py:281 | tests/test_omni_reprox.py:413-637 | STRONG |
| Fresh-start join path (warp0, creds untouched, cold boot) | supervisor.py:1210,1257; docs/fresh-start.md | tests/test_fresh_start.py:182-521 | STRONG |
| Flock singleton (no double supervisor/fresh-start) | supervisor.py:158 | tests/test_supervisor_prod.py:110-125 | STRONG |
| Alerting webhook (ABORT/ROLLBACK/early-rotate, non-raising) | supervisor.py:51,1030,1113,1471 | tests/test_supervisor_prod.py:474-505 | STRONG |
| Secrets hygiene: 0 tracked creds, 0o600/0o700, strict .omni-key | supervisor.py:94; register_accounts perms | sup_seams:94; omni_reprox:304; `git ls-files`=0 | STRONG |
| Deploy units + idempotent install (vpn-fleet, register service+timer) | deploy/vpn-fleet.service, omni-fleet-register.service, install.sh:32 | operations.md:421-429 RUNBOOK | STRONG |
| CI matrix+lint+nightly | .github/workflows/ci.yml:15-41 | local suite 172/exit 0; CI green at ce54e7f pending | WEAK |
| Live anti-429/rotation E2E on a real server | — (operator-only) | operations.md:463-472 smoke; §17 UNVERIFIED-BY-AGENT | WEAK |

Verdict: **23 STRONG, 2 WEAK, 0 ABSENT.** Blockers per M4 criterion 2: (1) CI green at HEAD `ce54e7f` is unproven — update the matrix/verbatim-goals:158 on the boundary run's `#` (a config reconciliation, not a code gap); (2) the live rotation E2E has zero in-repo evidence — add the completed `<epoch> <slot> <ip>-cold assignment j/live `journalctl -u vpn-fleet` rotation PASS line + COLD no-repeat verification as a dated operator attestation in operations.md (or, stronger, a `--smoke` /opt/vpn-backed check) — that is the only row needing new evidence to close "stable app reliable for production".

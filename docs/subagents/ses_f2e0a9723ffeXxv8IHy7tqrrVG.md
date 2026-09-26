# Subagent report `ses_f2e0a9723ffeXxv8IHy7tqrrVG`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-A4 capability/ops weakness audit (@general subagent)
- started: 2026-09-24T05:48:36Z
- messages: 17
- tokens in/out/reasoning: 78692/13674/0

---

# CAPABILITY MATRIX — m4-a4-capability (read-only audit)

Verification pasted where decisive: `find . -name '*.service' -o -name '*.timer'` → **0 results**; `grep -rn 'omni-fleet-register' --include=*.service --include=*.timer` → **0 hits** (only verbatim.md/verbatim-goals.md text + reliability-gaps #11 "MARKED historical"); `grep -cE 'def test_' tests/*.py` → **109**; `python3 -m unittest discover -s tests` → **Ran 109 tests … exit 0**; tests hermetic (`/opt/vpn` refs = 0); `git log --all -- 'reference/warp-accounts/*/wgcf-profile.conf'` → **8 commits** still carrying live keys in history; `grep -n ntfy|alert|webhook xray-fleet/*.py` → **no matches**; `git ls-files | grep state.json` → only `archive/2026-09-22_slot-era/`; README = 69 lines, ends mid-bullet; README:28 and ARCHITECTURE.md:7 still say ports `19881–19883`.

| # | Capability (verbatim anchor) | Status | Evidence | Fix class |
|---|---|---|---|---|
| 1 | Heartbeat watches CURRENT+NEXT; early rotate after 2 fails (a50e3b8/1d1c1a8) | WEAK (decision present; runtime unproven) | supervisor.py:1248-1279, core.monitor_tick:415, tests 16+7; only fake-Omni harness, M3 ruling defers live proof; journal-only output | live E2E smoke + per-server monitor log/file |
| 2 | Pre-warmed NEXT as shift basis; stale NEXT ~2 min (a50e3b8) | PRESENT-STRONG (runtime unproven) | supervisor.py:973 ensure_running(old_past); 60s+threshold2→2min; tests pin shift target=pre-warmed NEXT | live rotation E2E (operator) |
| 3 | Cold-IP chase at boot+rotation; never hot; IPv4 never leaks (954bcbf/e8b4946/32d6253) | PRESENT-STRONG | core.acquire_cold_ip:59, boot_resume:178, probe_egress_ip IPv4-must-fail:172, burst_probe:199, gen_config.py:142-174; 32/9/7 tests hermetic | none |
| 4 | 48h global egress no-repeat ledger + prune (e8b4946) | WEAK | is_known_recent:121/prune_db:126 on every load; no prune/ledger unit test, single flatten dict, file grows via atomized rewrites only | add prune/round-trip test |
| 5 | Consumer-only Omni, no DELETE, ABORT over orphan pins (151bd42) | PRESENT-STRONG (residual footgun) | omni_slot_proxy:682/ensure_all_proxies:658 read-only; test_omni_reprox.py asserts 0 POST/0 DELETE + abort-to-False; `register_proxy` (POST/PATCH omni.py:79) still exported, fleet-never-called, README calls vestigial | delete vestigial register_proxy |
| 6 | Self-provisioning: "servers register their own accounts" → systemd omni-fleet-register (a31b175) | WEAK (script yes, service NO) | register_accounts.py tested (9); zero .service/.timer in-tree; unit exists only in verbatim quotes; supervisor does pick up new dirs (account_key_map:79) | commit omni-fleet-register unit+timer+install |
| 7 | Multi-server "human adds servers, watches heartbeat" (Section E) | WEAK/ABSENT | fresh-start subcommand+doc+5 tests real (single server); no multi-server registry/identity; no daemon unit/launch path (find 0 units; README 69 lines no install); heartbeat visible only in journal | install/run runbook + status file/dashboard |
| 8 | Alerting/observability for ABORT/rollback | ABSENT | zero ntfy/webhook/alert in supervisor/core/omni/reprox/register; legacy §16 alerts deleted 15c5818; ABORT/rollback = print→journal only | journal hook + ntfy/alert line for ABORT/ROLLBACK/BLOCKED |
| 9 | Ops: systemd units, install/update path, runbooks match reality | ABSENT/WEAK | no units, no bootstrap/install; fresh-start.md true; operations.md §1-16 document deleted v1 (DinD/18888/vpn-rotate) | write current systemd units + install script + prune stale ops § |
| 10 | Backup story (§17 checklist) | WEAK (UNVERIFIED) | docs/operations.md:372-393 operator-MUST-run; reprox --apply backs up sqlite only; no state/ledger automation | script the backup; verify live |
| 11 | Credentials removed from git HISTORY (M1 ruling deferred) | WEAK (P0) | 8 history commits carry 682 live keys; ls-files=0 now; .omni-key never committed | git filter-repo + operator key rotation |
| 12 | No-host-IPv4 never on wire (52de6f6/994e43a side) | PRESENT-STRONG | WARP_ENDPOINT v6-only gen_config.py:21, ForceIPv6+AsIs+blackhole; ops §4/§7 anycast-expected doc | none |
| 13 | Doc truth: single port scheme (M2 claim) | WEAK | README.md:28 + ARCHITECTURE.md:7 still `19881–19883` vs code/core.py:29 `17881`; README truncated (69 lines, no ops link) | fix 2 lines; finish README |

**Bottom line:** core rotation/leak/cold-IP/consumer-only mechanics are genuinely strong (code + 109 hermetic tests). The capabilities the user "*doesn't have or are weak*" are exactly rows 6-11: **self-provisioning service, multi-server heartbeat-watching, alerting, daemon install path, backup automation, history purge** — all ops/provisioning layers promised in Sections A/E but present only as scripts/docs, never as shipped units, surfaces, or live proof.

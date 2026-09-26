# Subagent report `ses_f2e0b1ae4ffezc1zXmgYhMn9vq`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-A1 runtime weakness audit (@general subagent)
- started: 2026-09-24T05:48:02Z
- messages: 15
- tokens in/out/reasoning: 103164/23452/0

---

Audit complete. All findings verified by reading code + running greps/unittests (109 tests green, baseline). Repo left untouched.

## RUNTIME / OPERATIONAL WEAKNITY AUDIT — m4-a1-runtime

### P0 — none found in the verified paths (no security/blocking defect I could evidence).

### P1 — reliability gaps

1. **No single-instance guard anywhere; `fresh-start` falls through into the daemon `main()`** — `supervisor.py:1319-1323` + `boot_turn` `cleanup_all()` at `1149`. `grep -rn 'flock|pidfile|fcntl|lockfile' xray-fleet/*.py` → 0 hits. A running daemon + `python3 supervisor.py fresh-start` (or an untracked second unit) ⇒ two writers on `state.json`/`egress-db.json`/`accounts.json`, both calling `cleanup_all()` (pkill all xray) and both re-pointing GLOBAL. Fix: pidfile/flock (legacy loop was flock-guarded per ops §8; never ported). Anchor: 151bd42.

2. **Monitor starvation + unbounded retry on cycle error** — `main()` `supervisor.py:1396-1415`: `run_cycle()` throwing (omni HTTPError etc.) skips `last_cycle = time.monotonic()` (line 1399). `due` stays true ⇒ `_monitor_tick` never runs again (else-branch at 1403) while `run_cycle` is retried every loop pass (~60s, bounded only by the 1411-15 sleep), re-chasing cold + re-listing/rebaking == still-required probe budget. So a persistent omni/blip failure silently disables the 60s health monitor. Fix: per-attempt backoff + reset `last_cycle` in the except path.

3. **No 48h-cooldown/uniqueness sweep of the serving CURRENT between rotations** — `quick_health` (`supervisor.py:466-484`) only returns `":" in ip`; `_monitor_tick` (1246-51) never re-verifies CURRENT's egress is cold/unique. Legacy `check-v6.sh` swept all warps every 5 min (ops §14-16); that parity was never ported ⇒ out-of-band re-handshake onto a warm IP serves it undetected for up to ROTATE_INTERVAL (the exact 429 vector docs §14 documents). Fix: add cooldown/uniqueness light check on CURRENT per health tick.

4. **Single-shot probe, no retry, on the monitor's NEXT check** — `probe_egress_ip` (`supervisor.py:188-196`) one attempt; legacy lesson: "api6.ipify.org throttles bursts → retry 2×," (`operations.md:339-340`). One ipify timeout ⇒ 2 consecutive fails ⇒ spurious `EARLY_ROTATE_NEXT`/full cycle. Fix: bounded retry in the monitor path.

5. **`supervisor.py` daemon has NO unit manifest in-tree and none referenced** — `glob **/*.service`: zero hits; M1 deleted the only two stale units (`vpn-fleet-rotate.{service,timer}`); the daemon only *disables* them (`supervisor.py:1326-45`); docs name only the legacy rotate/sweep/alerts/status timers. Repo cannot reproduce what keeps supervisor alive (restart/auto-start). Fix: ship a minimal unit (`Restart=on-failure`, `WantedBy=multi-user`) + doc it.

6. **operator-override check fails open + returns without persisting cursor** — `operator_override_active()` returns False on any exception (`706-708`) ⇒ fleet shifts during an omni read error (steals operator's manual pin); and `run_cycle:899-904` returns after override without `save_json(STATE_FILE)` (cursor set at 866, persisted only on ABORT 890 / SHIFT 965) ⇒ cursor rewinds every 300s while override active, re-chasing the same accounts. Fix: fail-closed on read error + persist cursor.

### P2 — polish / latent traps

7. **Dead code** `supervisor.py:950-958` `if verdict != "SHIFT"` after `decide_shift(cold_ok=True, canary_ok=True)` — always SHIFT, unreachable.
8. **`register_accounts.py` 429 backoff weaker than ops rubric §8** — constant `SLEEP_SECONDS=900` (`register_accounts.py:33,152-168`), no escalating persisted `cool_until` (900→…→14400 in ops §8), and `MAX_CONSECUTIVE_FAILURES=5` just exits. Test gap: `test_429_backs_off_with_configured_interval` codifies the non-escalating behavior.
9. **Orphan slot dir on register-step failure** — `register_accounts.py:65` mkdir before `run("register")`; early-return (`88-94`) never cleans the dir → permanent warp-index gap (`next_account_index()` counts dirs, 47-55).
10. **`omni._request` treats only `200`+body as JSON** — `omni.py:44-48`; `shift_global` gates on `resp==200 or success is True` (152) — a 200 with a non-`success` body reports failure after an actually-successful shift (aborts rotation; self-heals next cycle but spuriously). Needs live-API verification.
11. **gen_config missing-cred edges unguarded** — `build_single_config` reads `profile["PrivateKey"]` (148): None KeyError/empty `v6_addrs` yields a null-key or address-less wireguard outbound (xray dies → wasted probe attempts); `get_all_accounts` checks only file existence (65-73), corrupt profiles stay in the RR pool. Tests cover render, not corrupt profiles.
12. **Ledger read-modify-write, two writers** — `reprox.py:51-65,94-122`: supervisor `sync()` + CLI `reprox sync` both `load→mutate→save_ledger`; atomic rename, but concurrent RMW lost-update. Single-daemon assumption again.
13. **`dead-ip`: probe failure leaves dead IP unrecorded** — `supervisor.py:606-620` single `probe_egress_ip`; on failure prints "rotating anyway" but never adds the operator-reported dead IP to `ip_history` → same account re-pickable before cooldown.
14. **Error/signal visibility** — `logger` defined (`48`) but only 1 `logger.warning` call (`101`); everything is `print()` (49 calls). Fine under journal if stdout is captured (untracked unit, finding 5). Test harness: CI is unit+compileall only (`ci.yml:21-23`), all HTTP/proc mocked — zero real daemon/fresh-start/dead-ip end-to-end execution.

Verbatim anchors mapped: 151bd42 (1,6), 32d6253 (3,5), 954bcbf (3,13), 1d1c1a8 (2), d4bb7af (3), 59c202a (13); main directive "search the full repo … fix until stable/reliable for production" (`docs/verbatim.md:467`).

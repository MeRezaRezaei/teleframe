# Subagent report `ses_f2e23032affe3ouDSp0dJImJev`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: extract-2 next mission (pass 2/3) (@general subagent)
- started: 2026-09-24T05:21:55Z
- messages: 5
- tokens in/out/reasoning: 72394/6615/0

---

NEXT MISSION (extract-pass 2).

**Objective** (verbatim, Section A/C): > a50e3b8: "The retired PAST is now kept alive as the pre-warmed NEXT … so the heartbeat can watch CURRENT and NEXT together. Two consecutive heartbeat failures on either slot trigger an early rotation; a stale NEXT is found within ~2 minutes instead of being discovered dead at promotion time." — with 1d1c1a8 ("A 60s health monitor on CURRENT rotates early after 2 consecutive failures"), 0884076 ("heartbeat each health-check interval"), 32d6253 ("drop the uncommitted heartbeat hot-chase … a WireGuard handshake storm that throttled the fleet and tripped premature rotations"). Make the live monitor loop provable by machine.

**Success criteria** (verbatim terms): 2 consecutive heartbeat failures on CURRENT → early rotation (not waiting next 5-min slot); 2 failures on pre-warmed NEXT → early rotation (stale NEXT found in ~2 min, not at promotion); retired PAST kept alive as pre-warmed NEXT is the shift basis; boot re-summons all three slots; the 32d6253 hot-chase can never re-enter (regression test: heartbeat never restarts a merely-HOT NEXT).

**Reality:** `main()` monitor loop (supervisor.py:1282-1374: health_fails/next_fails counters, early-rotation triggers, heartbeat print) has zero test references; M1 extracted only rotation core + seams + harness. 86-test suite green; CI hermeticity lesson 35918516749 (stub must be hermetic, cf. 1e2d1bd — no live credential files).

**Mission plan:**
1. Extract monitor decision core into `core.py` (tick/probe-injected: verdicts, counters, early-rotation triggers, pre-warmed-NEXT basis), mirroring M1's core extraction.
2. Rewire `supervisor.py` sleep loop to drive it.
3. Pin the four verbatim invariants + hot-chase regression as tests.
4. Drive the real loop via the fake-Omni harness (manual ticks, hermetic probes).
5. Verify suite ≥ 90 + CI green; record M3 in `docs/verbatim-goals.md`.

**Files:** `xray-fleet/core.py`, `supervisor.py`, `tests/` (new `test_core_monitor.py`), `docs/verbatim-goals.md`.

Rejected duplicates/weak: history purge (pre-scheduled, unblocks nothing), observability/alerting (weaker anchor; legacy alerts.py), orphan registry cleanup + live-server E2E (operator-bound).

M2 residual (CI verify + docs close-out) is in-progress M2, not a new mission.

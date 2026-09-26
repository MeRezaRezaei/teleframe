# Subagent report `ses_f2e211b50ffeDGd4Whzr2FKRLd`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M3-H1a monitor core extraction (@general subagent)
- started: 2026-09-24T05:24:00Z
- messages: 22
- tokens in/out/reasoning: 37236/21494/0

---

Done. All checks green.

## H1a summary

**Interface (consumer H1b, all in `xray-fleet/core.py`, additive only):**
- `ProbeResult(current_ok, next_ok)` → namedtuple, True=slot answered.
- `MonitorState(slots=("p1","p2","p3"), current_slot="p2", next_slot="p3", current_fails=0, next_fails=0, boot_needed=True)` → immutable; `.replace(**kw)` returns a new state, never mutates.
- `monitor_tick(state, probe, threshold=2) -> (new_state, verdict)`.
- `MonitorVerdict(kind, slot)` → namedtuple; kinds `OK | EARLY_ROTATE_CURRENT | EARLY_ROTATE_NEXT | BOOT_SUMMON`; `.slot` = shift target (always pre-warmed NEXT). `MonitorVerdict.LEGAL_KINDS` = closed set (no restart directive).

**Semantics (exact inline mirror):** CURRENT judged first, then NEXT; any rotation resets both counters; CURRENT trigger wins a tick; boot_needed → one-shot BOOT_SUMMON un-gated on probes.

**Tests (16):** 1d1c1a8 two-fail current rotates / one-fail doesn't; a50e3b8 two-fail NEXT → stale-NEXT early, target=pre-warmed NEXT; success resets counters; cold→BOOT_SUMMON (3-slot topology); 32d6253 hot-NEXT never restart (verdict-kind closed set + no `RESTART/REBOOT/...` kinds + failure battery stays legal); purity.

**Verification:**
- `py_compile` both files: OK
- Full suite: **Ran 102 tests** (86+16), **OK**, exit 0
- grep `def monitor_tick|class MonitorState|MonitorVerdict` in core.py: **12**
- grep `/opt/vpn` in test file: **0**
- `git status --short`: `M xray-fleet/core.py`, `?? tests/test_core_monitor.py` (no siblings' files present, not committed)

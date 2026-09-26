# Subagent report `ses_f32ffe67fffejqsd9l2lLdfMnC`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R41 (@general subagent)
- started: 2026-09-23T06:42:10Z
- messages: 26
- tokens in/out/reasoning: 77660/8869/0

---

---CARD---
TITLE: Lock `record_node_usages` orchestrator: test the untested System-uplink/downlink-dedup actor (app/jobs/record_usages.py:234-267)
REALITY: `tests_usage_jobs.py` covers every sibling (`safe_execute`, `record_user_stats`/`record_node_stats` :263-298, `get_users_stats`/`get_outbounds_stats` :305-343, `record_user_usages` :378-448, reset job :461+) but `record_node_usages` (record_usages.py:234-267) has zero hits across all tests_*.py — yet it is the live writer that bumps the `System` table (`uplink=System.uplink + total_up`, downlink :258-261) and creates per-node `NodeUsage` rows (:266-267), with the `DISABLE_RECORDING_NODE_USAGE` gate (:263-264) that still lets the System aggregation run. G21 covered its parts, never this orchestrator; not a ruled/report item.
CRITERIA:
1. New tests append test-angles to tests_usage_jobs.py (untracked, existing seam: `patch_getdb`/`patch_utcnow`/`factory` in-memory SQLite + `_fake_xray` monkeypatch of `rec.xray`, `DISABLE_RECORDING_NODE_USAGE` monkeypatch): main-core only; main+connected node with per-`stat.link` up/down aggregation → `System.uplink/downlink` exact sums and correct per-`node_id` `NodeUsage` rows (new-row insert + existing-row accumulate); empty/zero-only stats → early return, no `System`/`NodeUsage` writes; `DISABLE_RECORDING_NODE_USAGE=True` → `NodeUsage` rows skipped but `System` totals still updated (document as verified behavior). Zero app/ file changes, zero existing test edits beyond appends; py_compile clean; no git/node/remote ops.
2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (521+N) passed, 0 failed, 0 app-code warnings; suite stays clean.
---END---

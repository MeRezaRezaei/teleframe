# Subagent report `ses_f3351fd55ffe6nl1GKjq2hIboa`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract card R35 retry (@general subagent)
- started: 2026-09-23T05:12:31Z
- messages: 16
- tokens in/out/reasoning: 186664/14479/0

---

---CARD---
TITLE: Fix silent `usage_coefficient` drop in POST /api/node (crud.create_node pass-through) + lock route contract (G25-style)
REALITY: `NodeCreate` advertises `usage_coefficient: float = Field(gt=0, default=1.0)` (app/models/node.py:24,27; example :36), but `crud.create_node` builds the row without it — `Node(name, address, port, api_port)` at app/db/crud.py:1421-1423 — so every created node stores the DB `server_default` 1.0 (migration 77c86a261126:21). `update_node` DOES honor it (crud.py:1478-1479), and the usage job multiplies node traffic by `int(val * coeff)` (tests_usage_jobs.py:373 seeds 2.5 directly, bypassing the create path) — so a client POSTing coefficient=2.5 gets 200 with the echoed value silently reverted to 1.0. Same silent-input-drop defect class as G34; not report-only-ruled (round 27 scoped admin/system/core/user_template only).
CRITERIA:
1. New `tests_node_contract.py` (untracked, root; real router via TestClient + get_db/Admin overrides, xray.operations/add_host_if_needed mocked per G25/G34 seam): POST /api/node with `usage_coefficient`=2.5 → 200, response echoes 2.5, DB row stores 2.5; omitted coefficient → stays 1.0 (byte-identical default path); `usage_coefficient`=0 → 422 (gt=0); PUT /api/node/{id} coefficient update still applied (regression anchor); app/ delta minimal (coefficient pass-through in crud.create_node only), `py_compile` clean.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (461+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops.
---END---

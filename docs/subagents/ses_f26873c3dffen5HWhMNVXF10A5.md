# Subagent report `ses_f26873c3dffen5HWhMNVXF10A5`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f49914ffeAb4jjeu4mNcmCb`
- title: Extract goal: core runtime (@general subagent)
- started: 2026-09-25T16:49:25Z
- messages: 53
- tokens in/out/reasoning: 119511/7606/35524

---

Verified. The workspace is clean (only the pre-existing Goal 59 diff remains, untouched by me).

STATUS: goal

TITLE: `connect_node`/`restart_node` construct the node **outside** the guarded `try`, so any `add_node` failure (e.g. `get_tls()` on an empty `tls` table) escapes the daemon thread and the node is left stuck at `connecting` forever with no error message — instead of `error`

FILES:
- `app/xray/operations.py:305-309` — `try/except (KeyError, AssertionError): node = xray.operations.add_node(dbnode)` sits **before** the guarded region
- `app/xray/operations.py:311-352` — the `try: _connecting_nodes[node_id] = True … except Exception as e: _change_node_status(node_id, NodeStatus.error, message=str(e))` that the node-construction escapes
- `app/xray/operations.py:363-366` — `restart_node`'s identical pre-`try` `add_node` call
- `app/xray/operations.py:116-124` — `@lru_cache def get_tls(): … tls.key` with no None-guard (the proven trigger)
- `app/xray/operations.py:257-268` — `add_node` calls `get_tls()` at :260, then `XRayNode(...)`
- `app/db/models.py:323` — `Node.status` column default `NodeStatus.connecting`, i.e. the stuck value

DEFACT: In both `connect_node` and `restart_node`, the `add_node(dbnode)` call that materialises the `XRayNode` happens in a *separate* `try/except (KeyError, AssertionError)` block placed **before** the real `try` that owns `_connecting_nodes`, `_change_node_status(..., NodeStatus.connecting)`, and the `except Exception` that records `NodeStatus.error`. `add_node` → `get_tls()` (operations.py:260) dereferences `tls.key` with no None-guard, and `crud.get_tls_certificate` is `db.query(TLS).first()` — `None` on any DB whose `tls` table has no row (the row is seeded only by alembic migration `7a0dbb8a2f65`). When that happens the `AttributeError` propagates out of `connect_node` entirely, killing the daemon thread before the guarded block is ever entered. User-visible symptom: `POST /api/node` returns 200, the node row is created, and the node sits at `connecting` **indefinitely** — no `error` status, no `message`, no log line — and `core_health_check` retries the same silent crash every `JOB_CORE_HEALTH_CHECK_INTERVAL` forever. This is the project's worst class: a failure that is completely invisible. The exact same `get_tls()` empty-table deref was fixed on the *read* path by Goal 46 (`app/routers/node.py:48`) — which explicitly listed `operations.py:116-124 get_tls()` as a **non-goal** — so the write path was left unguarded.

PROOF: Read `app/xray/operations.py:291-352` and `:355-397`: `add_node` is called at :309 / :366, outside the `try:` at :311 / :371. Executed against a real private SQLite engine (`Base.metadata.create_all`, temp DB, no DB writes to the lab), driving the **real** `connect_node` and `restart_node` through their `@threaded_function` wrapper with only hermetic seams (temp DB, `xray.nodes={}`, `crud.get_tls_certificate` returning the real `None` an empty `tls` table yields, real `_change_node_status` writing real rows):

- `connect_node` → daemon thread dies with `AttributeError: 'NoneType' object has no attribute 'key'` at `operations.py:122`; `STATUS CALLS: []` (i.e. `_change_node_status` never invoked even once).
- `restart_node` → identical traceback at `operations.py:366 → 260 → 122`; `STATUS CALLS: []`.
- Final DB read: `AFTER failed connect_node -> status: NodeStatus.connecting | message: None | version: None`, `stuck in connecting (never error)? True`.
- **Fix-shape dry-run** (variant written to `/tmp/ops_fixed.py`, source swapped in, then restored byte-identical — `diff` confirmed, `git diff` unchanged): moving the `xray.nodes[dbnode.id]`/`add_node` pair **inside** the existing guarded `try` yields `FIXED variant -> status: NodeStatus.error | message: 'NoneType' object has no attribute 'key'` / `failure now visible? True`. Nothing else changed; the portal/non-portal branch semantics are untouched because the pair is the same code, just relocated. Existing `tests_node_connect_session.py` patches `operations.add_node` to a *succeeding* fake, and `tests_admin_contract.py:94` / `tests_admin_api_contract.py:873` stub `restart_node` to a no-op — so no existing test exercises a failing `add_node` on either entry point.

FIX-SHAPE: `app/xray/operations.py` only. Relocate the node-resolution pair (`try: node = xray.nodes[dbnode.id]; assert node.connected / except (KeyError, AssertionError): node = xray.operations.add_node(dbnode)`) from :305-309 to immediately **inside** the existing guarded `try` at :311, in both `connect_node` and `restart_node` — so every construction failure reaches the existing `except Exception` and lands as `NodeStatus.error` + `message`. Optionally also give `get_tls()` the same `if tls else` guard Goal 46 applied at `app/routers/node.py:48`; the relocation alone already makes the failure visible and is the minimal change. No router, model, migration, or `xray_config.json` change.

TEST: new `tests_node_connect_visible_add_node_failure.py`. Reuse the `tests_node_connect_session.py` harness shape (private in-memory/file SQLite via `SQLALCHEMY_DATABASE_URL` set before app import, `Base.metadata.create_all`, `xray_mod.nodes = {}`, `concurrency_mod.Thread` patched to a recording subclass so the spawned daemon thread is joined, `xray.config.copy()` → `{"outbounds": []}`), and patch `ops_mod.add_node` to raise `AttributeError("'NoneType' object has no attribute 'key'")` — no real network, no live Xray, no node infra. Assertions that FAIL before the fix and PASS after:
1. `connect_node` → the DB row's `status` is `NodeStatus.error` (currently `NodeStatus.connecting`).
2. `connect_node` → the row's `message` is not `None` (currently `None`).
3. `restart_node` → same two assertions (currently `connecting`/`None`).
4. Regression: with a succeeding `add_node` fake, `connect_node` still reaches `NodeStatus.connected` with the returned version (unchanged), and the portal branch still materializes inbounds.

NON-GOALS: not the `get_tls()` None-guard as its own mission (it is the proven *trigger*, not the structural defect — the relocation is what converts silent failure into a recorded `error`; the guard may ride along but is not required for the fix to be provable); not `app/routers/node.py` (Goal 46's territory, already fixed); not `crud.get_tls_certificate` / a TLS-seeding migration; not the `lru_cache` staleness of `get_tls()` after a cert rotation; not the pre-existing Goal 59 `connect_node` session-scoping diff; not `core_health_check`'s retry cadence; not any node/network operation, git push, or edit to the shipped `xray_config.json`.

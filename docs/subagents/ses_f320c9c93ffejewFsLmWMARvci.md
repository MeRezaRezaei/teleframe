# Subagent report `ses_f320c9c93ffejewFsLmWMARvci`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R48 (@general subagent)
- started: 2026-09-23T11:07:55Z
- messages: 36
- tokens in/out/reasoning: 213558/22554/0

---

CANDIDATE HOLDING CARD (GOAL EXTRACTOR — round 48)

TITLE: GUARD EMPTY-TABLE TLS SINGLETON DEREF IN GET /api/node/settings (node.py) SO A FRESH `create_all` DB RETURNS 200, COVERED IN tests_node_contract.py

REALITY: `crud.get_tls_certificate` (crud.py:972-982) returns `db.query(TLS).first()` — `None` whenever the `tls` table has no row. `get_node_settings` (node.py:41-47) then evaluates `NodeSettings(certificate=tls.certificate)` with no None guard, so `GET /api/node/settings` raises `AttributeError: 'NoneType' object has no attribute 'certificate'` → HTTP 500. The TLS row is seeded ONLY by migration 7a0dbb8a2f65_init_tls_table.py; app/__init__.py has no startup seeding. The canonical hermetic seam (tests_node_contract.py:84-94) builds the DB via `Base.metadata.create_all(engine)` → empty `tls` table, yet tests_node_contract.py:182-189 asserts only that the path is mounted — the route's behavior on the empty-table shape is untested. The dashboard `NodesModal` hits exactly this endpoint (get /node/settings, guarded with `x&&x.certificate`), so on the fresh-DB shape the node-management section 500s. Distinct from ruled pool and prior cards (G42 = /api/system System singleton at system.py, G43 = telegram callback mapping; TLS row is a separate table+route+consumer). The empty-string fallback is faithful to the dashboard's falsy-certificate guard.

CRITERIA:
1. Prove the fix: add a regression test in tests_node_contract.py driving GET /api/node/settings through the REAL mounted route over the canonical empty `tls` table (seed one sudo Admin, empty TLS, no alembic data seeds) asserting a 200 with a `certificate` field (fallback, e.g. `""`) instead of 500; and confirm the sibling `GET /api/node/settings` still returns the stored certificate when a TLS row IS present (seed `app.db.models.TLS` row id=1). Fix shape: `NodeSettings(certificate=(tls.certificate if tls else ""))` in node.py:46-47 (optionally name a FALLBACK_CERTIFICATE constant). Do NOT balloon scope into operations.py:116-124 `get_tls()` (separate lru_cached internal consumer) or crud.py:969 `get_jwt_secret_key` (JWT singleton, covered elsewhere).
2. Land it: `cd /home/me/Documents/projects/Marzban && .venv/bin/pytest -q tests_*.py test_e2e_samples.py` → `(549+N) passed, 0 failed, 0 app-code warnings`; no node/remote/git writes, no tests against live XRay (`connect_node`/`remove_node` stay patched no-ops in the seam).

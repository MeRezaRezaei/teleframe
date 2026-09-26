# Subagent report `ses_f32e674cdffev6NA6Zx0nDLWvd`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R43 (@general subagent)
- started: 2026-09-23T07:09:58Z
- messages: 34
- tokens in/out/reasoning: 259272/26948/71

---

---CARD---
TITLE: Bound the System-stats pipeline: GET /api/system must not 500 on a missing System row, and record_node_usages must bootstrap the row instead of silently no-oping
REALITY:
- The ONLY place a `System` row is ever created is the alembic data seed `3cf36a5fde73_init_system_table.py:30` (`op.bulk_insert` id=1). No production code creates it, and every test DB — built via `Base.metadata.create_all` in all 17 suites — therefore has an EMPTY `system` table by construction (proof: `tests_usage_jobs.py:671-673` `_seed_system(System(id=1,...))` had to be added ad hoc for G40).
- `crud.get_system_usage` (app/db/crud.py:946) is just `db.query(System).first()` → returns `None` on the empty table.
- `GET /api/system` (app/routers/system.py:17-63) dereferences it at `:59-60` (`system.uplink`, `system.downlink`) → `AttributeError: 'NoneType' object has no attribute ...` → 500. The entire route, crud fn, and `count_online_users` (crud.py:1632) have ZERO test coverage (grep across tests_*.py); it is the one primary dashboard route never exercised.
- `record_node_usages` (app/jobs/record_usages.py:234-261) accumulates main-core totals via a bare `update(System).values(uplink=..., downlink=...)` at `:258-261` with no insert and no WHERE — on any DB with no row it affects 0 rows and the totals are silently lost. Every sibling recorder bootstraps its own row first: `record_user_stats` (`:72-79`) and `record_node_stats` (`:110-115`) both insert-if-missing then update; System is the only stats table without this. Together: in the canonical DB shape the system dashboard page 500s and the recording job can never heal it.
CRITERIA:
- 1. True most of the time: unit tests (new untracked `tests_system_contract.py`) on the established in-memory SQLite create_all seam + TestClient with a sudo admin token, with `app.routers.system.cpu_usage`/`memory_usage`/`realtime_bandwidth` monkeypatched: GET /api/system returns 200 with `incoming_bandwidth == 0`, `outgoing_bandwidth == 0`, `total_user == 0`, `online_users == 0`, and `cpu_cores`, `version`, `mem_total` populated per SystemStats — where today it raises AttributeError/500. Tests are asserted FAILING on unmodified source (e.g. `pytest -q tests_system_contract.py` → ≥1 failure), then PASSING, then the full suite.
- 2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py → (533+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops`
- 3. Runtime behavior asserted: on an empty system table, one `record_node_usages` call with a mocked main-core api returning outbound stats inserts exactly one System row carrying the exact `uplink`/`downlink` sums (not a silent no-op), and a second call on the now-seeded row still accumulates onto it — the G40 seeded-row assertions must continue to pass unchanged.
- 4. Fix is minimal and localized: tolerate a missing System row in the route/crud (zeroed stats) and add insert-if-missing bootstrap to `record_node_usages` following the `record_node_stats` pattern (`record_usages.py:110-115`); no changes to scheduler intervals, node handling, or any ruled/solved behavior (G40's seeded-row sums stay identical).
- 5. Lab-only: no node/server/HAProxy/tunnel/var/www operations; no writing to `docs/`; implemented in the lab working tree only.
---END---

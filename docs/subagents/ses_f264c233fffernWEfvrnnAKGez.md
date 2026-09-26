# Subagent report `ses_f264c233fffernWEfvrnnAKGez`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f49914ffeAb4jjeu4mNcmCb`
- title: Extract goal: test suite integrity (@general subagent)
- started: 2026-09-25T17:53:58Z
- messages: 28
- tokens in/out/reasoning: 22427/3785/6607

---

STATUS: goal

**TITLE:** Make the test session's database deterministic — right now collection order silently decides it, so the same test file can pass or fail depending on which module pytest imports first.

**FILES:**
- `tests_node_connect_session.py:43-48` (writes the process-global `os.environ["SQLALCHEMY_DATABASE_URL"]` at import time)
- `config.py:7-8` + `app/db/base.py:3-27` (freeze `SQLALCHEMY_DATABASE_URL` into `engine`/`SessionLocal` on FIRST import)
- no `conftest.py` / `pytest.ini` / `pyproject.toml` exists in the repo — zero isolation
- `tests_node_connect_visible_add_node_failure.py:40-48`, `tests_user_null_validator_contract.py:51+` (same import-order dependency)

**DEFECT:** pytest imports every test module before running any test, and `config`/`app.db.base` snapshot `SQLALCHEMY_DATABASE_URL` on first import. `tests_node_connect_session.py:43-48` overwrites that process-global env var at import, so whichever module is imported first decides the session-wide database for every other test. There is no conftest to pin or restore it.

**PROOF:** I ran the full suite 11× — `781 passed` every time (loadavg 13-17/16 cores); **I could NOT reproduce the `6 failed, 775 passed` outlier** (one run took 58.8s vs ~26s, a real timing anomaly, but `--durations` never showed a 30s test). What I *did* prove deterministically with a scratch probe (since deleted): same test, two orders, two different session DBs —
`pytest tests_admin_api_contract.py test_zz_scratch_order_probe.py` → `BOUND: sqlite:///db.sqlite3` (the repo's real dev DB)
`pytest tests_node_connect_session.py test_zz_scratch_order_probe.py` → `BOUND: sqlite:///$TMPDIR/marzban-node-connect-z47a_i3w/test.db`
Also confirmed `import app.xray.config as c` returns an `XRayConfig` **instance**, not the module (`app/xray/__init__.py:24`).

**FIX-SHAPE:** add a root `conftest.py` that pins a per-session temp `SQLALCHEMY_DATABASE_URL` before any app import + an autouse guard that snapshots/restores the env var and asserts `app.db.engine.url` never changes; make `tests_node_connect_session.py` build its own engine instead of mutating `os.environ` (1-3 files).

**TEST:** `tests_session_db_isolation_contract.py` — spawns pytest twice in a tmp cwd with opposite module orders; asserts both runs bind the same engine URL and that URL is never the repo's `db.sqlite3`. RED today (two different URLs), GREEN after.

**NON-GOALS:** not touching `app/xray/operations.py`, not editing `xray_config.json`, not the `app.xray.config` module-shadow rename, not node infra/remote, and the `6 failed` outlier stays an open unknown until it is actually captured.

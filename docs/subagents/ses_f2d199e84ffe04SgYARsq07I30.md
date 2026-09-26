# Subagent report `ses_f2d199e84ffe04SgYARsq07I30`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dbb5b99ffeoj819zeLq0Wvwv`
- title: Implement Goal 60 WS session fix (@general subagent)
- started: 2026-09-24T10:11:48Z
- messages: 30
- tokens in/out/reasoning: 183653/29696/801

---

All criteria verified. Final report:

**FIX** (python file I/O, byte-exact, no reformat; py_compile exit 0 both files)
- `app/routers/core.py` numstat `4 3` (clean→mod): `from app.db import Session, get_db` → `from app.db import GetDB`; `async def core_logs(websocket: WebSocket, db: Session = Depends(get_db)):` → `async def core_logs(websocket: WebSocket):`; `admin = Admin.get_admin(token, db)` → `with GetDB() as db:` / indented `admin = Admin.get_admin(token, db)` (block exits before `await websocket.accept()`/stream).
- `app/routers/node.py` numstat `5 4` (pre-existing baseline was `1 1` cert hunk → mine = +4/−3): same signature/GetDB hunk for `node_logs`; import → `from app.db import GetDB, Session, crud, get_db` — `get_db` KEPT (6 sibling handlers still use `Depends(get_db)`). core.py: `get_db`+`Session` dropped (no sibling uses them).

**RED-FIRST** (unmodified source, `2 failed, 2 passed`): `AssertionError: session still open while the socket is live: the route held a Depends(get_db) generator across its stream loop (log=["open-query:<class 'app.db.models.Admin'>"])` / `assert False is True` — both stream tests; 4401/4403 gates passed pre-fix.

**TESTS** `tests_ws_log_streams_session.py`, untracked, 4 tests: `test_core_logs_session_closed_while_socket_live`, `test_node_logs_session_closed_while_socket_live`, `test_node_logs_bad_token_closes_4401`, `test_node_logs_non_sudo_closes_4403`. Seams: SessionLocal→`_SessionRecorder` (object.__setattr__ `_closed` + query log + module holder), seeded AdminRow + pinned `jwt.get_secret_key`, `xray.core`/`xray.nodes[13]` → connected fakes with `get_logs()`. Asserts after one streamed line: `rec.closed is True`, auth open-query present, no `closed-query`, `engine.pool.checkedout() == 0`, line == header.

**SUITE**: `611 passed, 4 warnings, 35 subtests passed in 36.41s` (607+4, 0 failed, site-packages warnings only).

**SCOPE**: ` M app/routers/core.py` / ` M app/routers/node.py` / `?? tests_ws_log_streams_session.py`; `git diff --stat -- tests_*.py test_e2e_samples.py` empty — no existing test modified.

**DEVIATIONS**: none substantive. node.py's `get_db`/`Session` imports remain (sibling handlers need them); node.py carries one pre-existing unrelated cert hunk from an earlier goal (not mine, untouched); numstat reported against that baseline. No git write ops, no formatter run, no heartbeats added.

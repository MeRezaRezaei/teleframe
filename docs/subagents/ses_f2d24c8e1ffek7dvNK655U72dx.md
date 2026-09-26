# Subagent report `ses_f2d24c8e1ffek7dvNK655U72dx`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dbb5b99ffeoj819zeLq0Wvwv`
- title: Round 66 goal extraction (@general subagent)
- started: 2026-09-24T09:59:36Z
- messages: 41
- tokens in/out/reasoning: 316160/27919/724

---

Sweep complete. Final verification confirmed: `SUDOERS` auth needs no DB row (forged-JWT path exists), `tests_node_contract.py` already patches `xray.nodes` + jwt for hermetic HTTP tests (its `db_session`/`hermetic_seams` fixtures are reusable), and the dashboard force-reconnects the log socket while the CoreSettingsModal is open (`shouldReconnect: () => true`, CoreSettingsModal.tsx:172). Here is the round deliverable.

---

## Round 66 extraction — mission card (family sweep: DB session lifecycle)

**Result: ONE new goal.** Round is non-empty; consecutive-empty counter stays 0/3.

### Mission 60 — WebSocket log-stream routes pin a pool connection across the entire socket lifetime

**Defect.** `node_logs` (`app/routers/node.py:83`) and `core_logs` (`app/routers/core.py:21`) declare `db: Session = Depends(get_db)` but touch the session exactly once — the auth fetch `Admin.get_admin(token, db)` (`node.py:87`, `core.py:25`). FastAPI keeps generator dependencies alive until the endpoint coroutine completes, and both routes then enter an *unbounded* `while True` stream loop (`node.py:117`, `core.py:48`) that returns only on client disconnect/write failure. Result: one SQLAlchemy pool connection is held checked-out for the socket's whole life — and in the realistic silent-death case it never returns:

- Dashboard holds the socket open for the whole time the CoreSettingsModal is open and force-reconnects (`shouldReconnect: () => true`, `CoreSettingsModal.tsx:172`).
- A quietly-vanished client + a quiet core / no-log node means the loop never fails a write (it only writes when `logs` is non-empty: `node.py:129-147`), so it spins forever on `asyncio.wait_for(receive(), 0.2)` timeouts (`node.py:131-134`, `core.py:59-62`) getting no `WebSocketDisconnect` — the pool connection is pinned indefinitely. There is no heartbeat in the loop.

With `SQLALCHEMY_POOL_SIZE=10` (`max_overflow=30`, `app/db/base.py:17-19`), a handful of long-open/half-dead monitoring sockets thins the pool and can exhaust it → `SQLAlchemyTimeoutError` → 500s on every DB-backed route. That is **exactly Goal 59's failure class** (its evidence: "SQLAlchemyTimeoutError → 500s on live user/admin request paths"), reached here by an unbounded *hold* rather than a permanent *leak*.

**Family evidenunion (all others clean).** Exhaustive sweep of all 30+ `GetDB` sites and all router `Depends(get_db)` sites:
- `db.rollback()` after close in telegram `confirm_user_command` create branch (`admin.py:2236`) — re-verified **harmless no-op** (no checkout, no leak), round 47's ruling confirmed empirically; not missionable.
- All jobs (`record_usages` incl. recalc `:193/:203`, `review_users`, `send_notifications`, `remove_expired_users`, `reset_user_data_usage`, `0_xray_core`) — strict in-block.
- `xray/operations.py` (`get_tls`, `_change_node_status`, `restart_node`, `connect_node` post-G59) — strict in-block.
- `xray/config.py:392`, `xray/__init__.py:41`, `jwt.py:18`, telegram handlers (`user.py` + 30 admin.py blocks) — strict in-block; post-block reads of `db_user` are column-only, and the one lazy relationship (`db_user.admin`, `shared.py:78`) is read inside live blocks. No raw `SessionLocal()`/`create_engine`/`sessionmaker` anywhere outside `app/db/`.
- No other websocket/stream route uses the DB. The two log routes are the only family match for "checkouts held across awaits".

**Fix shape** (both routes, one change): scope the session to the auth fetch — drop `Depends(get_db)` from the signature and wrap auth in an explicit block per app convention:
```python
token = ...
with GetDB() as db:
    admin = Admin.get_admin(token, db)
if not admin: ...
```
releasing the connection before `await websocket.accept()` and the stream. (Minimal variant: keep the dependency and call `db.close()` right after auth — a later duplicate close is a proven no-op.) Out of scope: adding heartbeats or idle timeouts to the loop (not the session family).

**RED-first test shape** (hermetic): drive the real routes via starlette `TestClient.websocket_connect` with Goal 59's seam, adapted:
- `app.db.SessionLocal` → recording proxy (from `tests_node_connect_session.py:71-96`) with an observable `_closed` flag, seeded/read via module-level holder.
- `xray.nodes` → `{id: connected-fake with get_logs()}`; forged sudo token (patch `get_admin_payload`, or seed an admin like `tests_node_contract.db_session`).
- RED assertion: with the socket live and **one streamed log line received**, unmodified source's dependency session is still open → assert `recorder._closed is True` **fails** (nothing closes it until disconnect); auth gates 4401/4403 (`node.py:88-98`, `core.py:26-30`) still close correctly; a line streams.
- GREEN adds: recorder closed before stream, no DB touch after the block, pool checkouts back to baseline while socket stays open.
- Suite assertion: existing `tests_node_contract.py` + `tests_node_connect_session.py` + the new websocket test.

**Lab rules honored:** research-only; no file writes, no git ops, no node/remote touch; removal of the `get_db` import from `node.py:10`/`core.py:10` is part of the fix. Orchestrator to append "Goal 60" to `docs/verbatim-goals.md`.

Working tree left untouched (pre-existing dirty state from the cycle's own files; no `.opencode/goals` writes performed).

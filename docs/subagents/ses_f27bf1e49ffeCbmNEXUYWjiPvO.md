# Subagent report `ses_f27bf1e49ffeCbmNEXUYWjiPvO`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c8ac262ffeSOAx3Kj1zByYd3`
- title: Extraction subagent angle C (@general subagent)
- started: 2026-09-25T11:08:45Z
- messages: 29
- tokens in/out/reasoning: 117050/3962/7730

---

**Goal 73 — WebSocket log-stream `interval` gate accepts non-finite values → flush condition permanently false → unbounded `cache` growth + total log starvation (`core_logs` + `node_logs`)**

**Verbatim slice it serves:** "then we are going to make more things in this porject … lets start", bounded by lab-only + the 2026-09-23 full-site goal — the same slice G49/G58/G60 cite. It is the direct continuation of the G60 seam (the two WS log-stream routes) but a *different* failure class than G60's pool-pin (G60 closed the session hold; nobody ever audited the `interval` arithmetic those routes were left with).

**Reality evidence (read-only, verified):**

- `app/routers/core.py:33-42` and `app/routers/node.py:101-110` are the **only** two `float()` parse sites on external input in `app/` (grep-verified across routers/utils/subscription/jobs/models/crud). Both read `websocket.query_params.get("interval")`, do `interval = float(interval)` (`core.py:36`, `node.py:104`), reject only non-numeric (`ValueError` → 4400) and `interval > 10` (4400).
- `float("nan")` passes both: `bool(nan)` is `True`, `nan > 10` is `False`. `"nan"`, `"NaN"`, `"-nan"`, `"-inf"` all parse and all slip the gate.
- The flush branch is then **permanently unreachable**: `core.py:50` / `node.py:122` — `time.time() - last_sent_ts >= interval` is always `False` for NaN (IEEE-754 unordered compare).
- So every line takes the buffer arm: `core.py:69-71` / `node.py:141-143` — `if interval:` is truthy for NaN → `cache += f"{log}\n"; continue`. `cache` (`core.py:46`, `node.py:114`) is **never sent and never cleared** → unbounded string growth at the core's log rate for the socket's whole life, while the client receives **zero** logs.
- The loop is the silent-death shape G60 already catalogued: with a non-empty source the loop never calls `receive()`, never fails a write, spins forever (`core.py:49`, `node.py:118`) → the socket never terminates and the string keeps growing. The source deque is bounded (`app/xray/core.py:87` `maxlen=100`), so the growth vector is the *route-level* `cache`, not the source.
- The gate's own error text contradicts the code: `"Interval must be more than 0 and at most 10 seconds"` (`core.py:41`, `node.py:109`) — **neither** bound is enforced (`-1` is accepted; `nan` is accepted).
- Not a client-contract risk: the only in-repo clients pass `?interval=1` (`app/dashboard/src/components/CoreSettingsModal.tsx:97`) and `interval=0.7` (`app/xray/node.py:233`).

**RED test sketch** — `tests_ws_log_interval_gate.py` at repo root, house pattern (`tests_grpc_multi_path_no_pipe.py`: standalone, plain asserts, no pytest import, `main()` + scenario list, exit 1 on failure). Reuse the G60 harness without pytest fixtures (`tests_ws_log_streams_session.py:61-158` as the blueprint): temp-file sqlite + `Base.metadata.create_all`, seed a sudo `AdminRow`, swap `app.db.SessionLocal` for a `sessionmaker` factory, pin `app.utils.jwt.get_secret_key`, mount `api_router` on a bare `FastAPI`, `TestClient`; fake `xray_mod.core` and `xray_mod.nodes = {13: fake}` with a `get_logs()` contextmanager over `deque([...])`.

- `scenario_a_nan_interval_rejected_core` (RED core): `client.websocket_connect(f"/api/core/logs?token={t}&interval=nan")` must raise `WebSocketDisconnect(code=4400)`. On unmodified source the socket is **accepted** → record `FAIL: interval=nan accepted -> flush never fires -> unbounded cache, zero logs delivered` (do **not** call `receive_text()`, so the RED fails fast instead of hanging).
- `scenario_b_nan_interval_rejected_node`: same for `/api/node/13/logs?...&interval=nan` → 4400.
- `scenario_c_non_numeric_still_4400`: `interval=abc` → 4400 (regression anchor, already correct).
- `scenario_d_infinite_still_4400`: `interval=1e400` → `inf > 10` → 4400 (regression anchor, already correct).
- `scenario_e_positive_no_interval`: no `interval` param → first streamed line received immediately (real-client path intact).
- `scenario_f_positive_valid_interval`: `interval=0.1` → socket accepted and a line arrives after the flush window (dashboard `interval=1` semantics preserved).
- `scenario_g_zero_interval_unchanged`: `?interval=0` keeps today's "unbuffered passthrough" meaning (0.0 is falsy at `core.py:50`/`:69`) — locks the fix against collateral damage.

**Fix (lab-only, 2 files, minimal):** in both gates replace the `interval > 10` test with a finite-and-in-range validation (`math.isfinite(interval) and 0 < interval <= 10`, else 4400 with the existing reason), and defensively bound the pending `cache` so no interval value can make it grow without limit. No git/node/pytest in the fix lane; no process-coupled xray runtime, no telegram.

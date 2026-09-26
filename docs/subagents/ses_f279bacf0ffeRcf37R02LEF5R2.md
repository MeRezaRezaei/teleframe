# Subagent report `ses_f279bacf0ffeRcf37R02LEF5R2`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27af11b6ffeD3PYvvjs5b646f`
- title: Trace node operation callers (@explore subagent)
- started: 2026-09-25T11:47:28Z
- messages: 86
- tokens in/out/reasoning: 564051/25456/31959

---

## Read-only audit completed

Three high-confidence findings remain:

1. **Disabled nodes can be started through reconnect**
   - `/home/me/Documents/projects/Marzban/app/routers/node.py:177-185` schedules `connect_node` without checking status.
   - `/home/me/Documents/projects/Marzban/app/xray/operations.py:298-314` creates the local node before status handling; `:271-282` removes disabled nodes and returns, but execution continues to `node.start()` at `:339`.
   - Result: a disabled node may be started remotely while remaining marked disabled and absent from the local registry.
   - Reachable by an authenticated sudo administrator through `POST /api/node/{id}/reconnect`; no reconnect-specific regression test exists.

2. **Node coefficient updates accept invalid negative values**
   - `/home/me/Documents/projects/Marzban/app/models/node.py:41-47` removes the `gt=0` constraint on `NodeModify`.
   - `/home/me/Documents/projects/Marzban/app/db/crud.py:1497-1500` commits any truthy value, including negatives; `/home/me/Documents/projects/Marzban/app/db/models.py:331-333` has no database check.
   - `NodeResponse` still enforces `gt=0` at `/home/me/Documents/projects/Marzban/app/models/node.py:60-65`, so the invalid value is committed before response validation fails. Usage accounting then applies it in `/home/me/Documents/projects/Marzban/app/jobs/record_usages.py:164-186,230-231`, potentially reducing traffic counters incorrectly.
   - Zero is silently ignored on PUT; tests cover positive PUT values and creation rejection only (`/home/me/Documents/projects/Marzban/tests_node_contract.py:227-243,320-335`).

3. **WebSocket interval validation permits unbounded buffering**
   - `/home/me/Documents/projects/Marzban/app/routers/core.py:33-42` and `/home/me/Documents/projects/Marzban/app/routers/node.py:101-110` reject only values greater than 10.
   - `NaN` passes validation but makes the comparison at `core.py:50` / `node.py:122` always false, so `cache` grows without flushing.
   - Zero disables throttling; negative values flush on every loop. The sudo-only log routes are therefore exposed to authenticated stream flooding and memory growth.
   - Existing WebSocket tests cover authentication/session behavior, not invalid intervals (`/home/me/Documents/projects/Marzban/tests_ws_log_streams_session.py:180-217`).

The background-session concern was discarded: FastAPI awaits background tasks before closing dependency stacks (`/usr/local/lib/python3.12/dist-packages/fastapi/routing.py:133-140`; `/usr/local/lib/python3.12/dist-packages/starlette/responses.py:163-170`), and `connect_node` receives an ID and opens its own session. The non-atomic connection race was not promoted because its impact depends on remote-node behavior and falls under the existing process-coupled exclusion.

No files were modified, no tests were run, and no duplicate finding was found in the inspected reports/tests.

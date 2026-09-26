# Subagent report `ses_f22bd7d08ffeG2tmnZEiwN7uaa`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22bde7baffeStZZc0s6eEQCYQ`
- title: Node protocol sweep (@explore subagent)
- started: 2026-09-26T10:28:38Z
- messages: 28
- tokens in/out/reasoning: 64252/4491/12462

---

## DEFECT: `_connecting_nodes` guard in `connect_node` is check-then-act on an unsynchronised global — a real node connect is silently overwritten with `error`

**File:** `/home/me/Documents/projects/Marzban/app/xray/operations.py`

```
318: global _connecting_nodes
319: _connecting_nodes = {}
...
326:     if _connecting_nodes.get(node_id):     # ← check
327:         return
328:
329:     with GetDB() as db:                    # ← full DB round-trip (the window)
330:         dbnode = crud.get_node_by_id(db, node_id)
331:         nodes = db.query(db_models.Node).all()
...
337:         _connecting_nodes[node_id] = True  # ← set (8 lines later)
...
380:     finally:
382:             del _connecting_nodes[node_id]  # ← not refcounted; :383 swallows KeyError
```

Two `connect_node(node_id)` threads (e.g. `PUT /api/node/{id}` bg task racing `POST /api/node/{id}/reconnect`, or `restart_core` → `restart_node` → `connect_node`) both pass the guard. Each then calls `add_node()` → `xray.nodes[id]` is overwritten → each calls `node.start()` and `_change_node_status(...)`. Last writer wins the DB row.

**Command** (throwaway, `/tmp/nodeprobe/probe_lostupdate.py`; repo untouched):
`.venv/bin/python /tmp/nodeprobe/probe_lostupdate.py`

**Exact output:**
```
  [ 0.0s] _change_node_status -> 'connecting' msg=None
  [ 0.0s] _change_node_status -> 'connecting' msg=None
  [0.31s] _change_node_status -> 'connected' msg=None
  [0.61s] _change_node_status -> 'error' msg='api port busy'
guard let through        : 2 concurrent connect_node() calls (want 1)
xray.nodes[1] is         : NodeFail
thread A actually STARTED: True
DB status for node 1     : NodeStatus.error
DB message               : api port busy
DB xray_version          : None
```
A second run with 4 concurrent calls reported `times add_node was entered : 3`.

**Why it is the priority-1 class:** thread A really brought the node up (`started_ok: True`) and wrote `connected`; thread B's aborted attempt overwrote it. The admin panel then shows a live, serving node as `error` with a message from a different attempt, `xray_version` lost, and `xray.nodes[1]` pointing at the object whose `start()` raised — so every later `add_user`/`update_user` push targets the wrong node object. No exception, no log that the good write was clobbered.

**Fix shape:** a `threading.Lock` guarding a `pop`-based claim, with the `with GetDB()` block moved *after* the claim (it currently widens the window), and a symmetric `_release` so the flag cannot be cleared while a peer is still in flight.

**Test:** seed node 1, patch `ops_mod.add_node` to `threading.Barrier(2)`, call `ops_mod.connect_node(1, config=...)` twice, assert exactly one thread reaches `add_node` and that the persisted `Node.status` matches the thread whose `start()` returned. Existing node tests (`34 passed`) never exercise this.

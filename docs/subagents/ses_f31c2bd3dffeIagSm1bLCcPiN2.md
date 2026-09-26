# Subagent report `ses_f31c2bd3dffeIagSm1bLCcPiN2`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R50 (@general subagent)
- started: 2026-09-23T12:28:36Z
- messages: 42
- tokens in/out/reasoning: 402365/26565/2421

---

- [ ] **Goal 48 — PUT /api/node/{id} with a non-status field must not re-enable a deliberately disabled node**

  **Verbatim slice:** "then we are going to make more things in this project … let's start" (bounded by lab-only "you must do it all in this server and it is a lab for you").

  **Reality it faces:**
  - A partial PUT that omits `status` silently re-enables a disabled node. `crud.update_node` (app/db/crud.py:1481) branches `if modify.status is NodeStatus.disabled:` (clears `xray_version`/`message`) but the **`else:` at crud.py:1486 unconditionally sets `dbnode.status = NodeStatus.connecting`** — so when `modify.status is None` (the model default for any payload with only `name`/`address`/`port`/`api_port`/`usage_coefficient`, NodeModify status optional at app/models/node.py:41-47) a node row that was `disabled` gets flipped to `connecting`.
  - The route then compounds it: `modify_node` (app/routers/node.py:167) calls `update_node`, synchronously `xray.operations.remove_node(updated_node.id)` (:168), and since the just-updated status is `connecting` (≠ `disabled`), schedules `bg.add_task(xray.operations.connect_node, ...)` (:169-170). Net effect: a coefficient-only PUT on an operator-disabled node **disconnects + reschedules a reconnect — the node comes back online and the DB status is rewritten, with no status field anywhere in the payload.** DB default for `Node.status` is `connecting` (app/db/models.py:319), so this is the fresh-create state too. Genuine ops/security misbehavior (silent re-enable on a real write path), NEW: tests_node_contract.py Group D (:320-335) PUT-coefficient only on a fresh `connecting` node and asserts coefficient echo + row coefficient — nothing locks disabled-state preservation, no test asserts the flip. Not in any ruled/report pool (round 47's node nit was the `usage_coefficient` truthy-0.0 contract at crud.py:1488 — different branch; the no-rollback pool does not cover this).

  **Success criteria:**
  1. Fix = `crud.py update_node` status block only (crud.py:1481-1487): keep the disabled branch untouched; make the `NodeStatus.connecting` reset CONDITIONAL on an explicit non-disabled status — i.e. `if modify.status is NodeStatus.disabled: … elif modify.status is not None: dbnode.status = NodeStatus.connecting`, preserving the previous status when the payload omits `status`. Do NOT touch node.py / xray/operations.py / models; py_compile clean; python file I/O; minimal diff; no reformat.
  2. Tests appended to tests_node_contract.py (untracked, existing seam = hermetic fixture tests_node_contract.py:75-102; patch `ops_mod.connect_node`/`remove_node` to recorders instead of no-ops): RED-first on unmodified source (≥1 recorded fail). (a) PUT {"status":"disabled"} → row `disabled`; then PUT {"usage_coefficient": 1.7} (no status) → 200 AND DB row status stays `disabled` (pre-fix: `connecting`), response echoes `disabled`; (b) the coefficient-only PUT schedules NO `connect_node` background call (pre-fix: recorded once — prove the silent re-enable); (c) anchor: coefficient-only PUT on a non-disabled node still applies + echoes + reconnects (Group D parity). Verify no existing test locks the old flip.
  3. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (555+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops; Goal 48 marked [x] with evidence.

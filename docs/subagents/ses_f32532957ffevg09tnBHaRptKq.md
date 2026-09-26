# Subagent report `ses_f32532957ffevg09tnBHaRptKq`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3253ae34ffeiLczwZmktJ6n4y`
- title: Sweep routers and jobs gaps (@explore subagent)
- started: 2026-09-23T09:50:51Z
- messages: 51
- tokens in/out/reasoning: 401045/41287/1773

---

I have completed my investigation. Here is my report.

## Final verdict

**Defect: `NodeModify.usage_coefficient` re-declares the field without the `gt=0` bound that `Node`/`NodeCreate` enforce, so `PUT /api/node/{id}` accepts `usage_coefficient=-1` (and `0`) — negative values are then applied and permanently corrupt usage accounting, while `0` is silently ignored.**

### Exact locations
- `/home/me/Documents/projects/Marzban/app/models/node.py:24` — base `Node.usage_coefficient: float = Field(gt=0, default=1.0)` (the constraint `NodeCreate` inherits; `test_create_zero_coefficient_is_422` and `test_create_negative_coefficient_is_422` prove POST enforces it).
- `/home/me/Documents/projects/Marzban/app/models/node.py:47` — `NodeModify` override `usage_coefficient: Optional[float] = Field(None, json_schema_extra={"nullable": True})`. A re-declared pydantic v2 field does not inherit parent constraints, so `gt=0` is dropped on the PUT path.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:1482-1483` — `if modify.usage_coefficient: dbnode.usage_coefficient = modify.usage_coefficient` (truthy guard: `-1` is stored verbatim; `0.0` silently skipped).
- Downstream corruption: `/home/me/Documents/projects/Marzban/app/jobs/record_usages.py:167-169` reads `node.usage_coefficient`, `:184-186` computes `int(param["value"] * coefficient)`, and `:208` does `used_traffic=User.used_traffic + bindparam("value")` — with a negative coefficient the user's `used_traffic` (and the admin's `users_usage`, `:199-200`/`:223`) counts down and can go negative.
- Silent-no-op for `0`: `/home/me/Documents/projects/Marzban/app/routers/node.py:167-173` — `modify_node` returns `dbnode`, so a `PUT` with `usage_coefficient=0` responds 200 echoing the *unchanged* value.

### User-visible misbehavior (plausible path)
Sudo admin runs `PUT /api/node/{id}` with `{"usage_coefficient": -1}` (e.g. a sign typo, or per-node "exempt" experiments). The request returns 200 with the value echoed; every subsequent `record_user_usages` tick multiplies real traffic by −1, so the node's users show decreasing/negative usage and dashboards/reports are corrupted until a manual reset. The exact same body on `POST /api/node` returns 422 — the contract is inconsistent between create and update for identical input, and the destructive value is what the update path accepts.

### Why this is not a reshape of a ruled item
- The ruled "node usage_coefficient pass-through" was the CREATE-path fix (`crud.py:1410-1430`, verified by tests_node_contract.py Group B) — different code, already resolved.
- `tests_node_contract.py:43-45` documents only the *crud truthiness* 0.0-silent-drop as a known deviation ("we only assert the positive-value path it actually honors"), and Group D deliberately tests only positive `1.7` — the negative-value acceptance (200 + live data corruption) is neither documented nor fixed. The fix lives at the model (`models/node.py:47`), making `0`/negative unreachable so the truthiness guard never sees them.

### Clean test angle (suite 544 → 546)
Extend `tests_node_contract.py` Group D with the same style as the existing create-side 422 tests:
1. `PUT /api/node/{id}` `{"usage_coefficient": -1}` → currently 200 + `row.usage_coefficient == -1`; after fix 422.
2. `PUT /api/node/{id}` `{"usage_coefficient": 0}` → currently 200 + value unchanged (silent); after fix 422.

Fix: add `gt=0` to the field at `app/models/node.py:47`.

---

### Candidates investigated and ruled out (not proposed)
- `get_node_settings` TLS AttributeError (`app/routers/node.py:46-47`) — dead end: migration `7a0dbb8a2f65_init_tls_table.py:30-31` seeds the TLS row in production; alembic runs outside app startup.
- `start_user_expire` None-duration TypeError (`app/db/crud.py:937`) — unreachable: every path into `status=on_hold` (create/modify validators, `activate_all_disabled_users` at `crud.py:770-778`) requires a non-null duration.
- `reset_user_by_next` `None + int` TypeError (`app/db/crud.py:648-652`) — blocked by `NextPlan.data_limit` being `nullable=False` (`models.py:176`, migration `c3cd674b9bcd:24`).
- `get_grpc_multi` IndexError on paths without `"|"` (`app/subscription/funcs.py:18`, called at `v2ray.py:69`/`:1132`) — real, but only reachable with an unusual xray template (`multiMode=true` + pipe-less path); weaker than the node defect.
- `update_hosts`/`add_host` field asymmetry (`crud.py:104-141` vs `:144-193`) — the node-creation path only ever sets remark/address (`node.py:32-35`), so nothing is lost in practice.
- `get_users` truthy `offset`/`limit` (`crud.py:324-327`) — `limit=0` returning all users is a minor contract wart, not corruption.

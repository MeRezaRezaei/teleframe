# Subagent report `ses_f31a660d8ffegIMrVjUefpUA8C`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Preserve disabled node status (@general subagent)
- started: 2026-09-23T12:59:35Z
- messages: 15
- tokens in/out/reasoning: 133193/4466/5934

---

Done. G48 node analog fixed and locked with 3 contract tests.

**RED (pre-fix, recorded):**
```
FAILED test_put_node_without_status_preserves_disabled - AssertionError: assert 'connecting' == 'disabled'
FAILED test_put_node_without_status_does_not_schedule_connect_on_disabled - assert [1] == []   # line 458, coefficient-only PUT scheduled connect
2 failed, 1 passed (anchor green pre-fix as designed)
```

**Fix (`app/db/crud.py:1481-1486`, tool-only delta `else:`→`elif`):**
```diff
     if modify.status is NodeStatus.disabled:
         dbnode.status = modify.status
         dbnode.xray_version = None
         dbnode.message = None
-    else:
+    elif modify.status is not None:
         dbnode.status = NodeStatus.connecting
```
`usage_coefficient` guard untouched; `py_compile` clean.

**Tests appended (Group F, existing 379 lines byte-identical):**
1. `test_put_node_without_status_preserves_disabled` — disable via PUT, coefficient-only PUT → 200, echo `disabled`, row `disabled`, coeff 1.7.
2. `test_put_node_without_status_does_not_schedule_connect_on_disabled` — connect recorder `[]` on coefficient-only PUT, `remove_node` still called `[nid]`; explicit `connecting` PUT → connect scheduled.
3. `test_put_node_without_status_on_connecting_still_reconnects` (Group D parity anchor) — fresh connecting node, coefficient-only PUT → connect called exactly once, pre/post identical.

**Verify:** `tests_node_contract.py` 22 passed; full suite `558 passed, 35 subtests` (555+3); warnings summary = 4 site-packages only, no app line; crud diff delta vs pre-fix = 1 hunk / 2 lines; tests 19→22 (+3). Deviations: none — no existing test asserted the old flip (grep `tests_*.py` clean).

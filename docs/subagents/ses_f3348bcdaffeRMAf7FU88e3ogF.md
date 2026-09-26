# Subagent report `ses_f3348bcdaffeRMAf7FU88e3ogF`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix usage_coefficient drop (@general subagent)
- started: 2026-09-23T05:22:37Z
- messages: 16
- tokens in/out/reasoning: 87681/11597/0

---

DONE. All verified.

**create_node hunk (before → after):**
```py
- dbnode = Node(
-     name=node.name, address=node.address, port=node.port, api_port=node.api_port
- )
+ dbnode = Node(
+     name=node.name,
+     address=node.address,
+     port=node.port,
+     api_port=node.api_port,
+     usage_coefficient=node.usage_coefficient,
+ )
```

**tests_node_contract.py** — 16 tests, 4 groups (A auth 401/403, B POST: 422 gt=0 + 409 dup/dup-NOCASE + pass-through, C GET echo/404/list, D PUT 1.7 + 404). Seam: get_db override, real tokens; xray.hosts→{}, config.inbounds_by_tag→{}, connect_node/remove_node→no-ops.

**Proofs:** 2.5 echoed AND `row.usage_coefficient == 2.5`; omitted → `== 1.0` stored.

**Suite:** `477 passed` (461+16), 0 failed, 35 subtests. **Warnings:** 4 site-packages only (apscheduler/passlib/lark×2), no app-code.

**Diff:** crud.py 58 pre-existing hunks (parallel-agent cosmetic reformat) + my ONE kwarg line; test file untracked; no other files.

**Deviations:** DELETE 403 requires an existing node (`get_dbnode` 404 fires first, node.py:75); PUT is truthiness-gated for coefficient (crud.py:1478-1479) — only the honored 1.7 path asserted.

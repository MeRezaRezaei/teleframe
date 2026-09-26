# Subagent report `ses_f33643e83ffe3RJdTGMwQiSSXT`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix silent inbound-tag drop (@general subagent)
- started: 2026-09-23T04:52:34Z
- messages: 16
- tokens in/out/reasoning: 142274/7720/0

---

All verified. Report:

**Guard mechanism (pre-existing in worktree, verified correct, not duplicated):** per-tag existence probe `db.query(ProxyInbound.id).filter(ProxyInbound.tag == tag).first() is None` loops `inbounds.items()`, raising `HTTPException(status_code=400, detail=f"Inbound {tag} doesn't exist")` **before `db.add`** in create (crud.py:1191-1199, raise before :1213 add) and **before any mutation** in update (crud.py:1235-1243, raise before :1244 assignments). Message matches /api/hosts parity system.py:94-96 exactly. Valid path byte-identical; no rollback needed (nothing staged).

**Router translation: NOT added** — verified flow: router catches only `IntegrityError` (user_template.py:30-32/:60-62); the crud `HTTPException` propagates to FastAPI's default handler → 400. user_template.py diff = 0.

**Tests:** 20 pass in `tests_user_template_contract.py` (found pre-existing, verified): A auth (non-sudo write 403 / read OK), B POST (valid 200+echo, unknown 400 parity, mix 400, 409, 65-char 422), C GET by-id/list pagination, D PUT (unknown 400 no mutation, valid 200), E DELETE/404s. Zero-rows proven: `UserTemplate.count()==0` after both 400s.

**Suite:** `461 passed` = 441 baseline + 20 net (461-20=441). Warnings 4 site-packages only, no app line. py_compile clean.

**Diff:** crud.py = guard hunks (58 pre-existing hunks incl. parallel-agent reformat; my ownership delta 0); user_template.py = 0; test file untracked.

**Deviations (docstring, user_template.py):** POST/PUT return 200 (no 201); 409 detail "Template by this name already exists" (:32); DELETE returns 200 empty body (:72); echo only for tags in both DB and shipped xray_config.json (PG_TS=vless).

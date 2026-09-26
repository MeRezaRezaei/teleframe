# Subagent report `ses_f36e4a11fffeTlzYEpd3uPTlSo`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Verify Goal 26 criteria (@general subagent)
- started: 2026-09-22T12:33:29Z
- messages: 15
- tokens in/out/reasoning: 68591/11426/0

---

All evidence gathered. Reporting the independent verification.

---

# Goal 26 Verification Report — omitted-`proxies` data-integrity fix

**Runtime confirmed:** fastapi 0.115.2 / pydantic 2.10.4 (the parity target FastAPI 0.115 behavior).

## CHECK 1 — Bug dead + zero-commit guarantee: **PASS**

Guard lives in `app/routers/user.py:56-72`, **before** the proxy loop (`user.py:74`), **before** `crud.create_user`/commit (`user.py:82`):

```python
56:    if "proxies" not in new_user.model_fields_set:
57:        # pydantic-v2 field_validator(mode="before") skips absent fields, so an
58:        # omitted "proxies" would silently use the default {} and create_user
59:        # would commit a proxyless row. Reject with the SAME 422 detail FastAPI
60:        # produces for explicit "proxies": {} -- before any DB work.
61:        try:
62:            UserCreate.model_validate({"username": new_user.username, "proxies": {}})
63:        except ValidationError as e:
64:            errors = [
65:                {
66:                    k: v
67:                    for k, v in {**err, "loc": ("body",) + tuple(err["loc"])}.items()
68:                    if k != "url"
69:                }
70:                for err in e.errors()
71:            ]
72:            raise HTTPException(status_code=422, detail=jsonable_encoder(errors))
```

- **Omission never reaches commit:** the `raise` at line 72 terminates the request before `create_user` (line 82); zero rows are provable by control flow plus the test's session row-count before/after (both 0).
- **Parity mechanism confirmed:** re-validates with `proxies={}` (line 62), strips `url` (`if k != "url"`, line 68 — FastAPI 0.115's removal), prefixes `("body",)` loc (line 67), emits via `jsonable_encoder` (line 72). Ground-truth parity is additionally asserted by the test against the real explicit-`{}` response.
- **No other route/behavior changed:** the rest of the `user.py` diff is cosmetic — decorator re-wrapping, `if x is None or …` paren removal, `Query(example=…)`→`Query(examples=[…])` (doc-schema only) — all pre-existing migration noise also visible repo-wide; only the guard adds logic.

## CHECK 2 — Contract test flipped honestly: **PASS**

Old 500 test is **GONE, not renamed-around** — `model_fields_set` grep hits only the guard, no test asserts `status_code == 500` anywhere in the suite (the sole "500" hits in `tests_admin_api_contract.py` are the docstring's historical description and unrelated `data_limit`/port numerals).

Flipped test `test_create_omitted_proxies_422_like_empty_and_leaves_no_row` (`tests_admin_api_contract.py:292-308`):

```python
301:    assert explicit.status_code == 422
302:    before = db_session.query(User).filter(User.username == "bob01").count()
303:    resp = client.post("/api/user", json={"username": "bob01"}, headers=headers)
304:    assert resp.status_code == 422
305:    assert resp.json()["detail"] == explicit.json()["detail"]
306:    after = db_session.query(User).filter(User.username == "bob01").count()
307:    assert before == 0
308:    assert after == 0
```

Asserts 422, detail **equal to the sibling's captured explicit-`{}` detail** (line 305), and DB zero-rows via session count before/after.

Docstring marks the finding **[RESOLVED]** and drops the stale 500+row entry (`tests_admin_api_contract.py:67-73`):

```
#   - Omitted "proxies" used to bypass UserCreate.validate_proxies (pydantic-v2
#     field_validator skips absent fields; default {} was used), so create_user
#     committed a proxyless row and response serialization 500'd with a broken
#     committed row (user.py:61-70, models/user.py:90-98). [RESOLVED] A
#     router-level guard (add_user) now detects the absent key via
#     model_fields_set, re-runs UserCreate with proxies={} and raises 422 with
#     the SAME detail as explicit "proxies": {} -- zero rows committed.
```

Note: the file is untracked (no git baseline), so "docstring edit only" is verified by current-content inspection, not a `git diff`.

## CHECK 3 — Model-layer contract preserved: **PASS**

```
.venv/bin/pytest -q tests_model_validation.py 2>&1 | tail -1
51 passed, 4 warnings, 33 subtests passed in 2.24s
```
`test_omitted_proxies_allowed` (`tests_model_validation.py:167-171`) runs and passes in isolation (`-k` → `1 passed, 50 deselected`); it asserts `UserCreate(username="user1234")` succeeds with `u.proxies == {}`.

`models/user.py` proxies contract untouched: `proxies: Dict[ProxyTypes, ProxySettings] = {}` (`models/user.py:60`) and `validate_proxies` (`:90-98`, "Each user needs at least one proxy") are **not in** the `git diff app/models/user.py` — the only delta there is the pre-existing pydantic-v2 `nullable=True`→`json_schema_extra={"nullable": True}` migration.

## CHECK 4 — Suite green + clean: **PASS**

```
.venv/bin/pytest -q tests_*.py test_e2e_samples.py 2>&1 | tail -1
440 passed, 4 warnings, 33 subtests passed in 14.11s
```
0 failed. Warnings summary: exactly **4**, all from site-packages — `apscheduler/__init__.py:1`, `passlib/utils/__init__.py:854`, `lark/utils.py:171`, `lark/utils.py:172`. **No app-code line present.**

## CHECK 5 — Scope tight: **PASS** (one honest caveat)

- Goal-26 app-code delta = the `model_fields_set` guard block in `app/routers/user.py` (the file's only behavior change; rest is pre-existing cosmetic/pydantic-v2 drift present across all `app/` files).
- `app/models/user.py` proxies field/validator **not** in this goal's delta (only pre-existing `nullable` migration).
- `git status --porcelain` shows **no new files under `app/`** — new untracked entries are `.opencode/goals/` session state, `docs/*.md` reports, and the `tests_*.py` suite (none are product code). Caveat: `tests_*.py` are untracked, so the "flipped test + docstring edit only" claim for `tests_admin_api_contract.py` cannot be diffed against a prior revision via `git`; it is substantiated by inspection + the suite result.

## Final Verdict: **GO**

Omitted-`proxies` 500 + broken-row murder is provably dead (guard raises byte-identical 422 before any DB work; test proves zero rows), the 422 parity contract is enforced, and the model-school contract (`test_omitted_proxies_allowed` still green, validator unchanged) is intact — suite 440 green with no new app-code warnings.

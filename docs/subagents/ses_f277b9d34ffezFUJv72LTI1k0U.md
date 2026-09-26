# Subagent report `ses_f277b9d34ffezFUJv72LTI1k0U`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27810037ffe8lmrQlUPplG6GI`
- title: Recover candidates and coverage (@explore subagent)
- started: 2026-09-25T12:22:29Z
- messages: 47
- tokens in/out/reasoning: 61928/8940/8786

---

I have completed the read-only investigation. Here are the findings.

## Provenance verdict on exact A–D candidate wording

**The literal "candidate A/B/C/D" defect list is ABSENT from every accessible location.** I searched:

- the whole working tree excluding `.brain/` and `.opencode/` for `Candidate [A-D]`, `Defect [A-D]`, `defect_[A-D]`, `candidate_[A-D]`, `Triage`, and `^\s*(A|B|C|D)[.):]` — the only A–D label hits are unrelated section headers in `/home/me/Documents/projects/Marzban/tests_compose_xhttp_host.py:9-15` (xhttp) and `/home/me/Documents/projects/Marzban/tests_usage_jobs.py:133,209,301,346` (usage jobs), plus `Defect A`/`Defect B` in `/home/me/Documents/projects/Marzban/tests_v2ray_http_config.py:4,14` and `/home/me/Documents/projects/Marzban/tests_clash_random_user_agent.py:4` (clash/v2ray `http_config`).
- `git log --oneline --all -30`, `git stash list`, `git branch -a` (only `master`), and untracked docs (`docs/safety-audit.md`, `docs/control-plane-fix-report.md`, `docs/test-run-2026-09-21.md`, `docs/patch-operations-decision.md`, `docs/xhttp-doc-drift-audit.md`) — no candidate list.
- The goal/round source-of-truth is `.brain/verbatim-goals.md` (referenced at `tests_v2ray_http_config.py:2` and `tests_clash_random_user_agent.py:2`), which is **out of scope per your instruction and was not read**. The canonical "Goal N (Round M)" wording lives there.

One candidate **was** recovered verbatim, from the code and its regression test rather than from a list:

> **B — exact wording:** `Goal 71 (Round 81) — next_plan.data_limit contract mismatch.`
> `/home/me/Documents/projects/Marzban/tests_user_next_plan_required_data_limit.py:1`
>
> and, in-app, `app/models/user.py:52-57`: *"Allowing None here let a next_plan without data_limit (or with null) through validation, then crashed at flush with IntegrityError -> create mislabeled 409 'User already exists', modify unhandled 500 (G71)."*

So A, C, D wording is absent; below is what each clue most strongly maps to in current code.

## A/B/C/D evidence matrix

| | A — `UserTemplate.name` nullability | B — `NextPlanModel.data_limit` nullability | C — nullable template duration + template charging | D — user creation / random username / expiry + Telegram exception handling |
|---|---|---|---|---|
| **Wording recovered?** | No | **Yes** — Goal 71 (Round 81) | No | No |
| **Pydantic side (permits None)** | `app/models/user_template.py:10-12` `name: Optional[str] = Field(None, max_length=64, json_schema_extra={"nullable": True})` | HEAD: `data_limit: Optional[int] = None` → now `app/models/user.py:58` `data_limit: int = Field(ge=0)` (**already fixed in working tree**) | `app/models/user_template.py:16-18` `expire_duration: Optional[int] = Field(ge=0, default=None)` | `app/models/user.py:67,68,75,94` (`expire`/`data_limit`/`note`/`next_plan` all `Optional`) |
| **DB side (NOT NULL)** | `app/db/models.py:190` `name = Column(String(64), nullable=False, unique=True)` — **asymmetry unfixed** | `app/db/models.py:176` `data_limit = Column(BigInteger, nullable=False)` — now aligned | `app/db/models.py:192` `expire_duration = Column(BigInteger, default=0)` — **nullable**, so NULL is storable | `app/db/models.py` `User.expire`/`data_limit` nullable=True (consistent) |
| **Write path** | `app/db/crud.py:1219` `name=user_template.name` (passes `None` straight through); PUT path at `crud.py:1259-1260` skips `None` | `app/db/crud.py:436-441` (create) and `crud.py:576-582` (modify) build `NextPlan(data_limit=...)` | `app/db/crud.py:1221` `expire_duration=user_template.expire_duration` | `app/db/crud.py:424-443` `create_user` |
| **Failure surface** | `app/routers/user_template.py:28-32` and `:58-62` → `except IntegrityError` → **mislabeled 409 "Template by this name already exists"** (exact twin of B's "User already exists" at `app/routers/user.py:85-87`) | same, at `app/routers/user.py:81-87`; 500 on modify | **`app/telegram/handlers/admin.py:922-923` and `:992-993`** in `template_charge_command` — `expire += relativedelta(seconds=template.expire_duration)` with **no `if template.expire_duration:` guard** → `TypeError` on NULL. Every sibling site *is* guarded: `:950-951`, `:1156-1157`, `:1283-1284`, `:1940-1943`, `:1951-1954`, and `app/telegram/utils/shared.py:93-95` | **`app/telegram/handlers/admin.py:1140-1147`** (`random_username`) and **`:1220-1221`** (`add_user_from_template_username_step`) call `crud.get_user_template(...)` with **no `if not template:` guard** → `AttributeError` on `template.username_prefix` / `template.data_limit` / `template.expire_duration`. Contrasted with the three guarded siblings: `:907-910`, `:1076-1079`, `:1915-1918`. Also: bare `except:` at `admin.py:2495`; `except Exception: pass` at `:2002` and `:2124` |
| **Existing tests** | `tests_model_validation.py:303-340` (`TestUserTemplateBounds`; `test_name_has_64_char_bound` at `:319-326` covers **length only**); `tests_user_template_contract.py:256-271` (dup-name 409), `:273` (65-char 422), payload helper `:128-133` | `tests_user_next_plan_required_data_limit.py` scenarios a–e (`:39-103`, runs via `main()` at `:106-135`, header states "NOT pytest-collected"); `tests_user_next_plan_contract.py:68,86,92,100`; `tests_user_crud.py:292,320,341`; `tests_admin_api_contract.py:172-174,684,893` | **None.** No test file references `template_charge`, `charge_add`, `charge_reset`, or `expire_duration` in a template context (verified: `rg -ln 'template_charge\|charge_add\|charge_reset\|expire_duration' -g 'tests_*.py'` → only `on_hold_expire_duration` hits) | **None.** No test file references `random_username` or `add_user_from_template`. `tests_telegram_*.py` cover only `get_system_info` (`tests_telegram_system.py:147,163`), `confirm:revoke_sub` (`tests_telegram_revoke.py:193-246`), `edit_user` (`tests_telegram_edit_push.py:189-286`), on-hold usage (`tests_telegram_usage.py:156,178`) |
| **Focused test gap** | No test posts `POST /api/user_template` with `name` omitted or `null`; no test asserts the resulting 200-vs-409 behavior. Add a `TestUserTemplateBounds` case for `UserTemplate(name=None)`/`UserTemplate()` and an HTTP case for omitted name | Covered at pydantic level, but **no HTTP-level case** asserts that a `next_plan` without `data_limit` no longer yields a mislabeled 409 (the `tests_admin_api_contract.py` Group B has no such case) | Regression tests for `template_charge_command` with `expire_duration = None` and `= 0`, covering both branches (`:919-923` and `:991-993`) and asserting the `charge_add`/`charge_reset` confirm path; plus a unit test that `relativedelta(seconds=None)` is never reached | Tests for `random_username` and `add_user_from_template_username_step` with a deleted template id, asserting a `"Template not found!"` answer instead of `AttributeError`; tests for `expire_date` derivation at `admin.py:1151-1158` (template duration 0 / None / positive) |

## Supporting provenance anchors

- Working-tree diffs confirming the fixes/behaviour: `app/models/user.py` (NextPlanModel `-data_limit: Optional[int] = None` → `+data_limit: int = Field(ge=0)` plus the G71 comment block), `app/models/user_template.py:10-12` (`Field(None, nullable=True)` → `Field(None, max_length=64, json_schema_extra={"nullable": True})`).
- The `nullable` → `json_schema_extra` migration is documented at `/home/me/Documents/projects/Marzban/docs/deprecation-cleanup.md:27` (22 sites across `app/models/user.py`, `node.py`, `user_template.py`, `proxy.py`) — this is the *closest documented provenance for A*, but it concerns the pydantic v1 kwarg, **not** the `name`-is-nullable-vs-DB-NOT-NULL asymmetry.
- Goal-number lineage: `tests_model_validation.py:21-22` records `UserTemplate.name bound RESOLVED: max_length=64 added (user_template.py:10); 64 chars accepted, 65 rejected`, and `tests_user_template_contract.py:32-33` attributes that bound to **G33** — i.e. A's nullability framing is a *new* triage angle on top of the already-closed G33 length bound.
- Test-run harness facts: no `pytest.ini` / `setup.cfg` / `tox.ini` / `pyproject.toml` / `conftest.py`; `tests_*.py` do not match default `python_files`, so they are collected only when passed explicitly; `.github/workflows/` (`build.yml`, `build-dev.yml`) contains no pytest invocation, so `tests_user_next_plan_required_data_limit.py`'s `main()`-driven scenarios are run manually and are not gated.

No files were modified; no tests were run; `.brain/` was not read.

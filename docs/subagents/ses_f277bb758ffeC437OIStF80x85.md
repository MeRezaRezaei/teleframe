# Subagent report `ses_f277bb758ffeC437OIStF80x85`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27810037ffe8lmrQlUPplG6GI`
- title: Verify template plan contracts (@explore subagent)
- started: 2026-09-25T12:22:23Z
- messages: 18
- tokens in/out/reasoning: 150079/5995/14153

---

Continued; no clarification is needed. Final audit:

## Candidate A — Nullable template name

**Status: Still reproducible.**

- The request model allows `name` to be omitted or explicitly set to `None` at `/home/me/Documents/projects/Marzban/app/models/user_template.py:10-12`.
- The database requires the column to be non-null and unique at `/home/me/Documents/projects/Marzban/app/db/models.py:186-190` and `/home/me/Documents/projects/Marzban/app/db/migrations/versions/97dd9311ab93_add_user_templates.py:21-30`.
- The create path forwards the nullable value into the insert at `/home/me/Documents/projects/Marzban/app/db/crud.py:1218-1230`.
- The database commit consequently raises a NOT NULL `IntegrityError`, but `/home/me/Documents/projects/Marzban/app/routers/user_template.py:28-32` catches every `IntegrityError` and reports:

```json
{
  "detail": "Template by this name already exists"
}
```

Thus, a missing/null name is incorrectly presented as a duplicate-name conflict.

Update behaves differently: `/home/me/Documents/projects/Marzban/app/db/crud.py:1259-1260` only applies a non-null name, so a `null` update is currently a no-op rather than the create-time failure.

### Recommended regression coverage

If template names are required by the intended contract:

1. Create with `{}` → `422`.
2. Create with `{"name": null}` → `422`, not `409`.
3. Create with an actual duplicate name → `409`.
4. Add a router test proving a non-duplicate `IntegrityError` is not converted to the duplicate-name message.

The update-null behavior should be explicitly specified: either reject it with `422`, or preserve/document the current no-op behavior.

## Max-length defect

**Status: Separate issue, already fixed.**

- The model enforces `max_length=64` at `/home/me/Documents/projects/Marzban/app/models/user_template.py:10-12`.
- Existing tests cover the 64/65 boundary at:
  - `/home/me/Documents/projects/Marzban/tests_user_template_contract.py:273-281`
  - `/home/me/Documents/projects/Marzban/tests_model_validation.py:319-326`

This does not address the missing/null-name defect; those tests should remain, with the new nullability tests added separately.

## Candidate B — Nullable nested `data_limit`

**Status: No longer reproducible through the normal HTTP validation path.**

- `data_limit` is now a required integer with a non-negative constraint at `/home/me/Documents/projects/Marzban/app/models/user.py:51-62`.
- The database column is also non-null at `/home/me/Documents/projects/Marzban/app/db/models.py:171-176` and `/home/me/Documents/projects/Marzban/app/db/migrations/versions/c3cd674b9bcd_added_next_plan_for_user.py:21-29`.
- The CRUD paths consume the validated value at `/home/me/Documents/projects/Marzban/app/db/crud.py:436-446` and `:577-588`.

Therefore, when `next_plan` is present, payloads such as these are rejected by FastAPI/Pydantic with `422` before CRUD is reached:

```json
{"next_plan": {}}
```

```json
{"next_plan": {"data_limit": null}}
```

This is different from omitting `next_plan` or sending `next_plan: null`, which remains supported by the optional outer `next_plan` field and is covered by `/home/me/Documents/projects/Marzban/tests_user_next_plan_contract.py:68-109`.

### Latent error-mapping issue

The broader error mapping still exists:

- User creation catches every `IntegrityError` and reports `409 "User already exists"` at `/home/me/Documents/projects/Marzban/app/routers/user.py:85-87`.
- User update has no equivalent `IntegrityError` mapping, so a database integrity failure that somehow bypasses validation could surface as `500`.

This is not the original B reproduction under the current request contract, because ordinary missing/null nested `data_limit` payloads are stopped at validation.

### Recommended regression coverage

Add route-level tests, not only model tests:

1. Create with `next_plan: {}` → `422`.
2. Create with `next_plan: {"data_limit": null}` → `422`.
3. Update with either malformed payload → `422`.
4. Valid `data_limit: 0` remains accepted and persisted.
5. Ensure validation failures do not invoke the CRUD method and do not become `409` or `500`.

Existing model-level coverage is at `/home/me/Documents/projects/Marzban/tests_user_next_plan_required_data_limit.py:39-71`.

## Overall conclusion

| Candidate | Current status | Main remaining concern |
|---|---|---|
| A — nullable template name | Confirmed present | Invalid null/missing names are misreported as duplicate-name conflicts |
| B — nullable nested `data_limit` | Fixed in the current code path | Broad/ asymmetric database error mapping remains latent |

No files were modified, and no tests were executed.

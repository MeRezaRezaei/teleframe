# Subagent report `ses_f26fe890bffejC1L2IAQOHcbLs`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27045b52ffetQCG1aYiOuZHUB`
- title: Sweep API contract seams (@explore subagent)
- started: 2026-09-25T14:39:06Z
- messages: 51
- tokens in/out/reasoning: 319939/11325/19715

---

## Candidate 1 — `PUT /api/user/{username}` crashes on explicit `proxies: null`

**Verbatim source slice**

`/home/me/Documents/projects/Marzban/app/models/user.py:286-291`

```python
@field_validator("proxies", mode="before")
def validate_proxies(cls, v):
    return {
        proxy_type: ProxySettings.from_dict(proxy_type, v.get(proxy_type, {}))
        for proxy_type in v
    }
```

**Evidence**

- `/home/me/Documents/projects/Marzban/app/routers/user.py:129-136` documents empty proxies as “no change” and all `null`/omitted fields as unchanged.
- `/home/me/Documents/projects/Marzban/app/routers/user.py:139` iterates `modified_user.proxies`; an explicit `null` reaches the validator as `v=None`, raising `TypeError: 'NoneType' object is not iterable` before routing logic runs.
- `/home/me/Documents/projects/Marzban/app/__init__.py:73-80` only converts `RequestValidationError` to HTTP 422; this uncaught `TypeError` becomes a 500.
- No test covers `UserModify(proxies=None)`; existing proxy-null coverage is only `UserCreate` at `/home/me/Documents/projects/Marzban/tests_model_validation.py:163-166`.
- Distinct from resolved G26: G26 concerns omitted proxies on `POST /api/user` (`/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:559-576`); this is explicit `null` on the user modification path.

**Standalone RED test**

```python
from app.models.user import UserModify


def main():
    model = UserModify(proxies=None)
    assert model.proxies == {}
    assert "proxies" in model.model_fields_set


if __name__ == "__main__":
    main()
```

On the current source, `UserModify(proxies=None)` raises before either assertion.

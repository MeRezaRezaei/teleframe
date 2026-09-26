# Subagent report `ses_f27024c41ffe6ACBLAr3xQ2on7`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f270448f0ffer7no9BGp3zLlbH`
- title: Audit jobs routers robustness (@explore subagent)
- started: 2026-09-25T14:35:00Z
- messages: 22
- tokens in/out/reasoning: 139413/5117/19368

---

## Candidate: oversized numeric User-Agent causes subscription HTTP 500

- **Evidence:** `/home/me/Documents/projects/Marzban/app/routers/subscription.py:73-74` converts every regex-captured version component with `int()`. The unbounded numeric regexes reach it at lines `146-150`, `165-176`, and `207-211`.
- **Reachable path:** `GET /{XRAY_SUBSCRIPTION_PATH}/{token}` with `User-Agent: v2rayN/` + 5,000 `"9"` digits + `.0` → `user_subscription()` → `_cmp_ver()` → `int("9"*5000)`.
- **Failure:** Python 3.11+ defaults to a 4,300-digit integer-string limit, so this valid numeric input raises an uncaught `ValueError`, returning HTTP 500. The header is small enough for normal HTTP header limits. v2rayNG and Happ have the same path.
- **Not duplicate:** G19/G20 (`.brain/verbatim-goals.md:415-452`; report lines 24-25) covered ordinary thresholds and the `LooseVersion` replacement. G20 assumed regex-gated “garbage” unreachable, but `\d+` is not length-bounded. Searches for `4300`, integer-string limits, and long User-Agents found no card.
- **Minimal fix:** change only `_cmp_ver()` to compare normalized decimal components by significant-digit length and lexicographic order, avoiding `int()` on attacker-controlled strings.

```python
# Repo-root tests_subscription_ua_digit_limit.py
from types import SimpleNamespace
import app.routers.subscription as sub

class FakeUserResponse:
    @classmethod
    def model_validate(cls, value):
        return value

def main():
    ua = "v2rayN/" + ("9" * 5000) + ".0"
    user = SimpleNamespace(
        username="u", used_traffic=0, data_limit=0, expire=0
    )
    request = SimpleNamespace(
        headers={"Accept": "", "User-Agent": ua},
        url="https://local/sub/token",
    )

    sub.UserResponse = FakeUserResponse
    sub.crud.update_user_sub = lambda *args, **kwargs: None
    sub.generate_subscription = lambda **kwargs: "ok"
    sub.USE_CUSTOM_JSON_DEFAULT = True
    sub.SUB_UPDATE_INTERVAL = "1"

    try:
        response = sub.user_subscription(
            request=request, db=None, dbuser=user, user_agent=ua
        )
    except ValueError as exc:
        assert False, f"numeric-only UA escaped version gate: {exc}"

    assert response.media_type == "application/json"
    assert response.body == b"ok"

if __name__ == "__main__":
    main()
```

No files modified or commands run.

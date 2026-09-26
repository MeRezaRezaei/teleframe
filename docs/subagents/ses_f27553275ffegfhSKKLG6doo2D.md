# Subagent report `ses_f27553275ffegfhSKKLG6doo2D`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27575395ffelsFhhNfLSZo2eP`
- title: Scan route enum drift (@explore subagent)
- started: 2026-09-25T13:04:27Z
- messages: 36
- tokens in/out/reasoning: 220448/23113/0

---

Investigation complete. I have a high-confidence finding with full evidence and a provable lab scenario.

---

## FINDING: `on_hold` status has no representation in the subscription page's status-CSS whitelist

**Template contract vs enum contract divergence.** The subscription page template renders a status pill from a 4-value whitelist, while the `UserStatus` enum — and the system's entire status lifecycle — defines 5 values. Users whose status is `on_hold` get an unstyled, broken-looking status label on the page, in the one place where every other enum member renders a colored badge.

### Evidence (absolute paths)

| Contract | Location | Content |
|---|---|---|
| Enum whitelist | `/home/me/Documents/projects/Marzban/app/models/user.py:24-30` | `UserStatus(str, Enum)`: `active`, `disabled`, `limited`, `expired`, `on_hold` |
| Template CSS whitelist | `/home/me/Documents/projects/Marzban/app/templates/subscription/index.html:33-51` | Only `.active`, `.limited`, `.expired`, `.disabled` CSS classes defined; no `.on_hold` |
| Template pill logic | `/home/me/Documents/projects/Marzban/app/templates/subscription/index.html:78-80` | `class="status {% if ...'active' %}active{% elif ...'limited' %}limited{% elif ...'expired' %}expired{% elif ...'disabled' %}disabled{% endif %}"` — an elif-chain covering exactly 4 of the 5 enum members |

### Control / data flow (why it is reachable)

1. **on_hold is a real, persisted, served status** — creatable via API (`UserStatusCreate` at `app/models/user.py:38-40`; validation at `app/models/user.py:215-226` requires `on_hold_expire_duration`), included in the core hub (`/home/me/Documents/projects/Marzban/app/xray/config.py:405` — `UserStatus.in_([active, on_hold])`), counted in system stats (`/home/me/Documents/projects/Marzban/app/routers/system.py:35-36`), and managed by the review job (`/home/me/Documents/projects/Marzban/app/jobs/review_users.py:125-149`).
2. **No status gate on the page route** — `get_validated_sub` (`/home/me/Documents/projects/Marzban/app/dependencies.py:67-86`) checks only token validity, user existence, and `sub_revoked_at` — never status. Any on_hold user with a valid subscription token passes.
3. **The page renders for any status** — `user_subscription` (`/home/me/Documents/projects/Marzban/app/routers/subscription.py:88-101`): when the request `Accept` header contains `text/html`, it returns `HTMLResponse(render_template(SUBSCRIPTION_PAGE_TEMPLATE, {"user": user}))` (lines 100-101). No status filter.
4. **Render result** — for `on_hold`, the elif-chain at `index.html:78-80` matches nothing, so the span gets `class="status "` and the pill renders as plain unstyled text `on_hold` (with underscore), while `active`/`limited`/`expired`/`disabled` each render a colored badge per `index.html:33-51`.

Note: `UserStatus` is a `str` Enum, so the Jinja comparisons (`== 'active'`, `== 'no_reset'`) work — that is *not* a bug.

### Why observable
An on_hold user opening their subscription link in a browser sees an uncolored status label — a visibly broken status pill — in the page whose contract (its own CSS + elif-chain) covers every other status value defined by `UserStatus`.

### Lab-only RED scenario (plain asserts, no DB, no server, no network)
`from app.templates import render_template` is safe to import (only jinja2 + config + filters). Importing `app.models.user` would cascade into `app.xray`/`share.py` (which calls `get_public_ip()` at import), so the lab mirrors `UserStatus`'s five values verbatim — the divergence is about the value set, which is exact.

```python
import re
from enum import Enum
from app.templates import render_template

# Verbatim mirror of app/models/user.py:24-30 (avoids importing app.xray cascade)
class StatusValue(str, Enum):
    active = "active"; disabled = "disabled"; limited = "limited"
    expired = "expired"; on_hold = "on_hold"

def make_user(status):
    return type("UserPage", (), {
        "username": "labuser", "status": status, "data_limit": None,
        "used_traffic": 0, "data_limit_reset_strategy": "no_reset",
        "expire": None, "links": [],
    })

def pill_class(status):
    html = render_template("subscription/index.html", {"user": make_user(status)})
    m = re.search(r'class="status\s+([a-z_]*)"', html)
    return m.group(1) if m else ""

# Positive controls: 4 enum members render a pill class
for want in (StatusValue.active, StatusValue.limited,
             StatusValue.expired, StatusValue.disabled):
    assert pill_class(want) == want.value, f"{want.value!r} should render a pill"

# RED: the 5th enum member renders NO pill class
assert pill_class(StatusValue.on_hold) == "on_hold", (
    f"on_hold is a member of UserStatus (app/models/user.py:29) but "
    f"subscription/index.html:78-80 emits no pill class for it "
    f"(rendered class={pill_class(StatusValue.on_hold)!r}); "
    f"CSS whitelist at index.html:33-51 covers only 4 of 5 statuses"
)
```
Failure: `pill_class(StatusValue.on_hold)` is `""`, so the final assert raises — RED.

### Candidates considered and rejected
- `/home/me/Documents/projects/Marzban/app/db/models.py` alpn/fingerprint columns defaulting to `ProxyHostSecurity.none` instead of `ProxyHostALPN.none`/`ProxyHostFingerprint.none` — functionally equivalent (all have a `"none"` member); latent, not reachable as divergence.
- `UserStatusModify` (`app/models/user.py:32-35`) lacking `limited`/`expired` vs. the docstring at `app/routers/user.py:125` claiming they are settable — docs-only; API correctly rejects; not user-facing behavior.
- `client_config` keys vs. the `Path` pattern at `app/routers/subscription.py:256-262` — verified aligned (`sing-box|clash-meta|clash|outline|v2ray|v2ray-json`), no KeyError path.

**Honest caveat:** severity is cosmetic (styling only — the text still displays). If the caller's bar is strictly user-facing *functional* divergence, this may fall short; if visual/user-facing contract drift counts, this is the concrete one — reachable, evidence-backed, and provable standalone.

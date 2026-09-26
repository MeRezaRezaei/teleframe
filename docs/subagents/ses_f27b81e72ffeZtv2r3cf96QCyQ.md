# Subagent report `ses_f27b81e72ffeZtv2r3cf96QCyQ`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27baa57bffeSKW2PrE8u65bCv`
- title: Audit helpers/responses callers (@explore subagent)
- started: 2026-09-25T11:16:24Z
- messages: 92
- tokens in/out/reasoning: 686678/26902/27578

---

## Read-only audit results

Three novel findings survived duplicate screening against G1–G72.

### 1. `use_sni_as_host` updates the host after path interpolation

**Severity:** Medium  
**Location:** `/home/me/Documents/projects/Marzban/app/subscription/share.py:384-412`

`{HOST}` is expanded while building `path` at lines 391–394. Only afterward does `use_sni_as_host` replace `HOST` with the SNI at lines 396–398. The already-rendered path is not recalculated.

**Production path:**

`generate_subscription()` → `generate_*_subscription()` → `process_inbounds_and_tags()` → host/path rendering.

**Minimal reproduction:**

```text
host list:       ["front.example"]
sni list:        ["sni.example"]
use_sni_as_host: true
path:            "/{HOST}/ws"
```

Current result:

```text
Host: sni.example
Path: /front.example/ws
```

**Impact:** The emitted configuration is internally inconsistent. A reverse proxy or application routing by both SNI and path can reject the connection, causing a generated subscription to be unusable.

**Expected behavior:** Apply `use_sni_as_host` before interpolating any templates that contain `{HOST}`.

**Duplicate justification:** No G1–G72 finding covers this ordering defect.

---

### 2. An empty custom user-agent list crashes subscription generation

**Severity:** Medium  
**Locations:**

- `/home/me/Documents/projects/Marzban/app/subscription/clash.py:30-35,95,116`
- `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:24-29,119,136,163`
- `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:594-608,705,725,755,806,865,894`

All three builders accept either a missing or empty `list` and store `[]`. When an inbound has `random_user_agent=True`, they call Python’s `choice([])`, which raises `IndexError`.

The affected template is configurable through `USER_AGENT_TEMPLATE` and `GRPC_USER_AGENT_TEMPLATE` at `/home/me/Documents/projects/Marzban/config.py:65-66`. Custom templates have priority at `/home/me/Documents/projects/Marzban/app/templates/__init__.py:10-15`.

**Minimal reproduction:**

```json
{"list": []}
```

Use that as a custom user-agent template, enable `random_user_agent` on any HTTP, WebSocket, gRPC, TCP, or corresponding transport inbound, then request Clash, Sing-box, or V2Ray JSON output.

**Impact:** The subscription request aborts with `IndexError` instead of returning a configuration. One host can make the entire subscription unavailable.

**Expected behavior:** Validate a non-empty list when randomization is enabled, reject it during configuration/startup, or safely fall back to a non-randomized/default value.

**Duplicate justification:** Distinct from G56/G57: those findings concern missing or incorrectly shaped header dictionaries and resulting `KeyError`s. This is an empty user-agent collection and resulting `IndexError`.

---

### 3. A simultaneous quota and future-expiry edit can reactivate an over-quota user

**Severity:** High  
**Location:** `/home/me/Documents/projects/Marzban/app/db/crud.py:520-562`

`update_user()` processes fields independently:

1. At lines 523–542, quota recalculation is skipped when the current status is `expired`.
2. At lines 544–562, changing the expiry to a future value changes that same `expired` status to `active`.
3. The resulting active status is not checked against `used_traffic >= data_limit`.

**Production paths:**

- REST: `/home/me/Documents/projects/Marzban/app/routers/user.py:146-153`
- Telegram: `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:2043-2070`

Both can submit `data_limit` and `expire` together. The REST path schedules `xray.operations.update_user()` whenever the resulting status is active; Telegram does the same synchronously.

**Minimal reproduction:**

```text
Initial state:
  status       = expired
  used_traffic = 95 GiB
  data_limit   = 100 GiB
  expire       = past

One UserModify request:
  data_limit = 100 GiB
  expire     = future timestamp

Result:
  status     = active
  used_traffic remains 95 GiB
```

Increasing `used_traffic` past the limit before expiry correction still leaves the status active.

**Impact:** An over-quota user can be reinstalled in Xray and consume traffic despite exceeding their quota.

The review job eventually detects the mismatch at `/home/me/Documents/projects/Marzban/app/jobs/review_users.py:79-114` and changes the user to `limited`. The default interval is 10 seconds at `/home/me/Documents/projects/Marzban/config.py:147`, so the incorrect activation window can include multiple routing intervals and background-update latency.

**Expected behavior:** Derive the final status from both quota and expiry after applying all modifications, giving exceeded quota precedence over a future expiry.

**Duplicate justification:** The previously recorded broad `update_user` consistency issue did not cover the combined `data_limit` plus future-`expire` path or the resulting Xray reactivation.

## Scope result

No additional confirmed findings were identified in:

- `/home/me/Documents/projects/Marzban/app/utils/helpers.py`
- `/home/me/Documents/projects/Marzban/app/utils/responses.py`

This was a static audit of the current working tree. No files were changed and no tests were executed.

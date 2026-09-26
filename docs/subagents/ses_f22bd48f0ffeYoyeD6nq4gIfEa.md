# Subagent report `ses_f22bd48f0ffeYoyeD6nq4gIfEa`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22bde7baffeStZZc0s6eEQCYQ`
- title: Accounting jobs utils sweep (@explore subagent)
- started: 2026-09-26T10:28:52Z
- messages: 23
- tokens in/out/reasoning: 33735/5170/9607

---

## STRONGEST DEFECT — `app/jobs/record_usages.py:141`

**One dying node permanently and silently destroys every other node's already-reset traffic, every tick.**

**`app/jobs/record_usages.py:141`** — `except xray_exc.XrayError:` is the *only* guard in `get_users_stats`, but the raiser itself is unguarded. `xray_api/exceptions.py:57-58`:

```python
def __new__(cls, error: grpc.RpcError):
    details = error.details()          # None when the RPC failed locally
    for e in (...): m = e.REGEXP.search(details)   # TypeError on None
```

A node whose xray process dies mid-RPC yields a locally-generated `_InactiveRpcError` with `details() is None` → `TypeError`, **not** an `XrayError`. It escapes `get_users_stats`, `future.result()` re-raises at **`record_usages.py:176`**, and `record_user_usages` dies **before** the DB write at **`:213`** — after the main core's counters were already zeroed by `reset=True` (`:136`). Gone from xray, never written. Users are silently under-billed forever; no user is ever limited.

**Command / exact output** (`.venv/bin/python /tmp/rec_probe/probe3.py`, hermetic temp sqlite, main API reports 1000 B then resets, node's RPC dies):
```
TICK 1      : raised=TypeError: expected string or bytes-like object, got 'NoneType'
            DB used_traffic=0   xray counters={}
TICK 2      : raised=TypeError: expected string or bytes-like object, got 'NoneType'
            DB used_traffic=0   xray counters={}
```

`/tmp/rec_probe/probe2.py` isolates it:
```
1) RelatedError(details=None) -> ESCAPES 'except xray_exc.XrayError' -> TypeError: ... got 'NoneType'
```

**Secondary, same job, same file:** `record_usages.py:165` `if node.connected and node.started:` is the *pre*-Goal-90 unguarded probe. Goal 90 added `operations.py:164-181 _node_api_if_ready` but missed this copy (its fix-shape names only `operations.py` + `review_users.py`; `record_usages.py` is not a non-goal). Probe 1: `NodeAPIError: (503, 'upstream boom')`, `used_traffic=0` vs control `1500`. Recoverable, but the whole tick is silently dropped for everyone.

**Fix shape (2 files, both mine):** `xray_api/exceptions.py:57` — return `UnknownError('')` when `details()` is falsy. `app/jobs/record_usages.py:141` — widen to `except Exception` + log; `:165` — reuse the guarded probe.

**Catching test:** extend `tests_usage_jobs.py` — a node whose `get_users_stats` raises a non-`XrayError`; assert `record_user_usages()` does not raise and `User.used_traffic` includes the main core. Existing tests only use bool `started`/`connected`, so this is uncovered.

Baseline unchanged: `847 passed, 35 subtests` (842→847 is another agent's in-flight work). No repo file touched.

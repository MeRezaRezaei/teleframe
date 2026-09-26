# Subagent report `ses_f2695efbdffeVVMcQD4T2hgY65`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f49914ffeAb4jjeu4mNcmCb`
- title: Extract next goal: subscription path (@general subagent)
- started: 2026-09-25T16:33:21Z
- messages: 33
- tokens in/out/reasoning: 59931/5035/4243

---

STATUS: goal

TITLE: A `ProxyHost.path` containing `?ed=` in any shape but `<path>?ed=<int>` raises `ValueError` inside the Clash/Clash-Meta/sing-box renderers → HTTP 500 on the whole subscription for every user

FILES: app/subscription/clash.py:194-198, app/subscription/singbox.py:257-261, app/models/proxy.py:199, app/routers/subscription.py:119-137, app/routers/subscription.py:288-293

DEFECT: `app/subscription/clash.py:194-198` (and its twin `app/subscription/singbox.py:257-261`) parse the `max_early_data` escape out of the operator-supplied `path` with two unguarded unpacks and a bare `int()`:
```python
if "?ed=" in path:
    path, max_early_data = path.split("?ed=")   # no maxsplit -> >2 parts raises
    max_early_data, = max_early_data.split("/") # no length check -> >1 part raises
    max_early_data = int(max_early_data)         # non-numeric raises
```
`path` originates from `ProxyHost.path` (`app/models/proxy.py:199`, an unbounded free-form `Optional[str]` settable through the host CRUD API) and flows through `share.py:429-432` into `conf.add(...)`. Any shape other than the one happy form — `/ws?ed=` , `/ws?ed=abc`, `/ws?ed=2048/v2`, or a path containing `?ed=` twice — raises `ValueError`, which escapes the route and becomes a 500. User-visible symptom: `GET /sub/{token}` returns **500** (not 200, not a degraded config) for **every subscriber** of every user bound to that inbound, and it takes the whole Clash, Clash-Meta and sing-box delivery surface down while the v2ray/v2ray-json formats keep working — a partial outage the operator sees as "some clients stopped updating" with nothing in the log but a traceback.

PROOF: read the code at the lines above, then ran it against the real classes in this lab's `.venv`:
- `ClashMetaConfiguration().make_node(..., path=…)`: `/ws?ed=2048` → OK; `/ws?ed=` → `ValueError: invalid literal for int()`; `/ws?ed=abc` → same; `/ws?ed=2048/extra` → `ValueError: too many values to unpack (expected 1)`; `/ws?ed=1?ed=2` → `too many values to unpack (expected 2)`.
- Real `generate_clash_subscription` / `generate_singbox_subscription` (`app/subscription/share.py:93-119`) with `xray.hosts[TAG][0]["path"]="/ws?ed=2048/v2"`: clash → `ValueError`, singbox → `ValueError`.
- Full HTTP proof through the real router with `TestClient(raise_server_exceptions=False)`: `User-Agent: clash-verge/2.0` → **500**, `SFI/1.0` → **500**, `Clash/1.0` → **500**, `karing/1.0` → **500**; `GET /sub/tok/clash-meta` → **500**, `/sub/tok/clash` → **500**, `/sub/tok/sing-box` → **500**; while `v2rayNG/1.8.29`, `v2rayN/7.0`, `/sub/tok/v2ray`, `/sub/tok/v2ray-json` → **200** (v2ray.py has no `?ed=` handling at all).
- Not covered by the 82 closed goals: `grep -n "max_early_data\|early_data\|?ed=" .brain/verbatim-goals.md` returns nothing, and no `tests_*.py` exercises this parser (the only existing coverage of `path` handling in these two modules is Goal 56's random-UA test and Goal 57's `http_config` shape test).

FIX-SHAPE: one shared, total helper in `app/subscription/funcs.py` (the file that already holds the Goal 72 `get_grpc_multi` hardening) — e.g. `split_max_early_data(path) -> (path, Optional[int])` that splits on `?ed=` with `maxsplit=1`, takes only the leading numeric token, returns `(original_path, None)` and leaves the `?ed=` text intact as a plain path whenever the value is not a plain non-negative integer. Then `app/subscription/clash.py:194-198` and `app/subscription/singbox.py:257-261` each become a four-line call to it. Three files, no signature changes, no behaviour change on the `/ws?ed=2048` happy path.

TEST: new `tests_early_data_path_parse.py`, hermetic, using the established seam from `tests_clash_random_user_agent.py` (real `ClashConfiguration` / `ClashMetaConfiguration` / `SingBoxConfiguration` builders plus the real `generate_clash_subscription` / `generate_singbox_subscription`, with only `app.xray.config.inbounds_by_tag` and `app.xray.hosts` stubbed). The RED assertions: `make_node(..., path="/ws?ed=2048/v2")`, `"/ws?ed="`, `"/ws?ed=abc"`, `"/ws?ed=1?ed=2"` each return a node (no raise) with **no** `max-early-data` key and with the path left verbatim, and the same four through `generate_clash_subscription` / `generate_singbox_subscription` return a 200-shaped render instead of raising; the GREEN anchors assert `"/ws?ed=2048"` still yields `ws-opts["max-early-data"] == 2048`, `"early-data-header-name" == "Sec-WebSocket-Protocol"`, `path == "/ws"`, and that a plain `"/ws"` path is byte-identical to today. An end-to-end `TestClient` case with `raise_server_exceptions=False` over `/sub/tok` (`User-Agent: clash-verge/2.0`) and `/sub/tok/clash-meta` asserts 200 before/after.

NON-GOALS: not touching `app/subscription/v2ray.py` (it has no `?ed=` parser and is already unaffected); not changing the `?ed=` feature semantics or the happy-path output; not adding validation/regex to `ProxyHost.path` in `app/models/proxy.py` (that would change the accepted-input contract and belong in a separate goal); not touching the `split("|")` hardening in `app/subscription/funcs.py` (Goal 72); no git/network/node operations.

# Subagent report `ses_f264c107effelBf8Ngh4ufnzDl`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f49914ffeAb4jjeu4mNcmCb`
- title: Extract goal: subscription path (@general subagent)
- started: 2026-09-25T17:54:03Z
- messages: 31
- tokens in/out/reasoning: 21178/3721/2872

---

STATUS: goal

TITLE: An explicit JSON `null` in an inbound's `streamSettings` becomes `None` in `inbounds_by_tag`, and the subscription renderer's unguarded `.format_map`/`.replace` on it → HTTP 500 for every subscriber of that inbound

FILES:
- `app/subscription/share.py:443` — `path = inbound.get("path", "").format_map(host_format_vars)`
- `app/subscription/share.py:440` — `if host["path"] is not None:` (the consistent sibling branch)
- `app/subscription/share.py:414` — `req_host = random.choice(req_host_list).replace("*", salt)` (same class)
- `app/xray/config.py:315` — `settings["path"] = net_settings.get("serviceName", "")` (the producer)
- `app/xray/config.py:317` — `settings["host"] = [host]` (the `[None]` producer)

DEFECT: `XRayConfig._validate` (config.py:112-126) only checks inbounds/outbounds/tags, and `PUT /api/core/config` (core.py:112-124) takes a bare `dict`, persists it and restarts — so `"serviceName": null` on a grpc/gun inbound (or `"path": null`, `"authority": null`) passes validation and lands in `inbounds_by_tag[tag]["path"] is None` / `["host"] == [None]`. share.py:443 uses an EXPLICIT `""` default, so a *present-but-null* key returns `None` and `None.format_map(...)` raises `AttributeError`; share.py:440's `host["path"] is not None` guard and share.py:414's `random.choice(...).replace` have no equivalent. `app/routers/subscription.py` has no try/except, so it escapes as HTTP 500 for every subscriber of that inbound. This is exactly the defect Goal 82 recorded as a deliberate non-goal at verbatim-goals.md:2904 ("the `inbound.get("path", "")` explicit-`null` `AttributeError` … a separate, lower-reachability bug").

PROOF: read the exact lines above; then ran (a) `XRayConfig` over a grpc inbound with `"serviceName": None` → `inbounds_by_tag["GRPC_IN"]["path"] = None`, and (b) the real `generate_clash_subscription` with the house seam (`xray_mod.hosts` / `xray_mod.config.inbounds_by_tag`, as in tests_host_format_vars_missing_key.py) → `AttributeError: 'NoneType' object has no attribute 'format_map'` at share.py:443; the `["host"]=[None]` variant raises at share.py:414.

FIX-SHAPE: one file — `app/subscription/share.py`. Coerce the inbound-sourced path/host/sni to `str`/`""` at the render boundary (e.g. `inbound.get("path") or ""`, matching the line-440 guard's intent), so a `None` degrades to an empty/omitted value instead of raising. Optionally also normalize in `config.py:313-318` — same class, not required.

TEST: `tests_inbound_null_path_render.py` — assert `generate_clash_subscription` returns parseable YAML when `inbounds_by_tag[TAG]["path"] is None` with a default (`path: None`) host row, that the sibling `["host"] == [None]` case renders, and that a known non-null path still substitutes (`ws-opts.path == "/p/u1"`). RED: the two `AttributeError` traces above; GREEN after the coercion.

NON-GOALS: not touching `app/subscription/funcs.py`, public-IP lazy resolution, `xray.hosts` deep-copy/atomic publish, the `<missing>` defaultdict tolerance, `PUT /api/hosts` semantics, or adding validation to `PUT /api/core/config` (that is the report-pool `modify_core_config` item).

# Subagent report `ses_f22be18e0ffeQE83GzpkuF79r2`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22bea708ffeWCA8CMA6C7v5UB`
- title: Verify render path unguarded (@explore subagent)
- started: 2026-09-26T10:27:58Z
- messages: 43
- tokens in/out/reasoning: 117062/16989/10415

---

I have all the evidence. Here is the exact current state.

---

# 1. `app/subscription/share.py` — the `format_map` seam

**Enclosing function:** `process_inbounds_and_tags` — declared at `/home/me/Documents/projects/Marzban/app/subscription/share.py:379`, body spans lines **379–534**.

`/home/me/Documents/projects/Marzban/app/subscription/share.py:457-470` (the exact block you asked about):

```
457:                 host_format_vars = defaultdict(
458:                     lambda: "<missing>",
459:                     {
460:                         **format_variables,
461:                         "HOST": req_host,
462:                         "SNI": sni,
463:                         "ADDRESS": address,
464:                     },
465:                 )
466: 
467:                 if host["path"] is not None:
468:                     path = host["path"].format_map(host_format_vars)
469:                 else:
470:                     path = (inbound.get("path") or "").format_map(host_format_vars)
```

`/home/me/Documents/projects/Marzban/app/subscription/share.py:481-497` (the address/host re-publish, where `path`/`host` become render-safe):

```
481:                 host_inbound.update(
482:                     {
483:                         "port": host["port"] or inbound["port"],
484:                         "sni": sni,
485:                         "host": req_host,
486:                         "tls": effective_security,
487:                         "alpn": host["alpn"] if host["alpn"] else None,
488:                         "path": path,
489:                         "fp": host["fingerprint"] or inbound.get("fp", ""),
490:                         "ais": host["allowinsecure"]
491:                         or inbound.get("allowinsecure", ""),
492:                         "mux_enable": host["mux_enable"],
493:                         "fragment_setting": host["fragment_setting"],
494:                         "noise_setting": host["noise_setting"],
495:                         "random_user_agent": host["random_user_agent"],
496:                     }
497:                 )
```

`/home/me/Documents/projects/Marzban/app/subscription/share.py:527-532` (the `host` address formatting + remark):

```
527:                 conf.add(
528:                     remark=host["remark"].format_map(host_format_vars),
529:                     address=address.format_map(host_format_vars),
530:                     inbound=host_inbound,
531:                     settings=settings.model_dump(),
532:                 )
```

**Is it wrapped in any try/except in its own body?** **No.** Verified mechanically:

```
$ awk 'NR>=379 && NR<=534' app/subscription/share.py | grep -n "try\|except\|finally"
55:                # "a,,b" (or a whitespace-only address) lands as a BLANK entry
65:                    # route has no try/except. Drop the host instead: no entry
```

Both hits are **comments**, not code. **It propagates.**

**What `format_map` can still raise** (empirically verified with `.venv/bin/python` against the real `host_format_vars` shape — a `defaultdict(lambda: "<missing>")`):

| input | outcome |
|---|---|
| `"/ws/{NOPE}"` | → `"/ws/<missing>"` (safe, `__missing__` absorbs it) |
| `"/ws/{BAD"` | `ValueError: expected '}' before end of string` |
| `"/ws/{}"` / `"/ws/{0}"` | `ValueError: Format string contains positional fields` |
| `"/ws/{a.b}"` | `AttributeError: 'str' object has no attribute 'b'` |
| `"/ws/{a[0]}"` | validator accepts; render raises `ValueError: Single '{' encountered in format string` |

The last row is a live hole, see §3.

---

# 2. Caller chain to the route — **no** frame catches `ValueError`/`KeyError`/`IndexError`

Chain (route → format_map):

| # | Frame | file:line | try/except in body? |
|---|---|---|---|
| 1 | `user_subscription` (route) | `app/routers/subscription.py:90` | **NO** |
| 1' | `user_subscription_with_client_type` (route) | `app/routers/subscription.py:257` | **NO** |
| 2 | `generate_subscription` | `app/subscription/share.py:150` | **NO** |
| 3 | `generate_v2ray_links` / `generate_clash_subscription` / `generate_singbox_subscription` / `generate_outline_subscription` / `generate_v2ray_json_subscription` | `share.py:83 / 93 / 111 / 122 / 136` | **NO** |
| 4 | `process_inbounds_and_tags` | `share.py:379` | **NO** |
| 5 | `compose_xhttp_host` | `share.py:300` | **NO** |
| 6 | `V2rayShareLink.add` | `app/subscription/v2ray.py:63` | **NO** |
| 6' | `V2rayJsonConfig.add` | `app/subscription/v2ray.py:1176` | **NO** |
| 6'' | `ClashConfiguration.add` | `app/subscription/clash.py:254` | **NO** |
| 6''' | `ClashMetaConfiguration.add` | `app/subscription/clash.py:347` | **NO** |
| 6'''' | `SingBoxConfiguration.add` | `app/subscription/singbox.py:302` | **NO** |
| 6''''' | `OutlineConfiguration.add` | `app/subscription/outline.py:30` | **NO** |

Mechanical proof (each `add` body scanned independently):
```
### v2ray.py V2rayShareLink.add (63-193)      -> NONE
### v2ray.py V2rayJsonConfig.add (1176-1280)  -> NONE
### clash.py ClashConfiguration.add (254-297)-> NONE
### clash.py ClashMetaConfiguration.add      -> NONE
### singbox.py add (302-360)                  -> NONE
### outline.py add (30-42)                    -> NONE
### share.py generate_* + generate_subscription (83-184) -> NONE
```

## The `grep -n "try:\|except" app/routers/subscription.py` claim: **CONFIRMED — zero matches.**

```
$ grep -n "try:\|except\|finally:" app/routers/subscription.py   -> exit 1 (no matches)
$ grep -c "except" app/routers/subscription.py                   -> 0
$ grep -n "try" app/routers/subscription.py
285:        # entry is added to client_config and the pattern forgets it. Degrade
```

That single hit is a **comment on line 285**. The file has **no `try:` and no `except` anywhere**.

## The only `try/except` blocks in `app/subscription/` — all irrelevant to this chain

```
app/subscription/singbox.py:30   try:            # __init__, except TemplateNotFound
app/subscription/singbox.py:32   except TemplateNotFound:
app/subscription/v2ray.py:41     try:            # cert_pcs_value, except Exception: -> continue
app/subscription/v2ray.py:44     except Exception:
app/subscription/v2ray.py:610    try:            # V2rayJsonConfig.__init__, except TemplateNotFound
app/subscription/v2ray.py:612    except TemplateNotFound:
app/subscription/v2ray.py:1046   try:            # make_noises, except ValueError: -> pass
app/subscription/v2ray.py:1052   except ValueError:
app/subscription/clash.py:37     try:            # __init__, except TemplateNotFound
app/subscription/clash.py:41     except TemplateNotFound:
app/subscription/funcs.py:52     try:            # split_max_early_data, except ValueError: -> return path, None
app/subscription/funcs.py:54     except ValueError:
```

`app/subscription/v2ray.py:1046-1052` (`make_noises`) is the only one *syntactically* inside the chain (reached from `V2rayJsonConfig.add` → `make_dialer_outbound` at `v2ray.py:1234`), but it wraps only `n.split(",")` / `tp.split(":")`. It cannot catch a `format_map` failure, which happens in a **different, already-completed frame** at `share.py:468`.

## No global handler either

`/home/me/Documents/projects/Marzban/app/__init__.py:73-81` — the **only** registered exception handler:

```
73: @app.exception_handler(RequestValidationError)
74: def validation_exception_handler(request: Request, exc: RequestValidationError):
```

No `Exception` handler, no catch-all middleware (`app/__init__.py:51-57` adds `CORSMiddleware` only). A `ValueError`/`KeyError`/`AttributeError` from `format_map` reaches Starlette's `ServerErrorMiddleware` → **HTTP 500**.

**Verdict: nothing between the `format_map` and the route handler catches `ValueError`/`KeyError`/`IndexError`. It propagates to a 500.**

---

# 3. `app/models/proxy.py` — validators and field inventory

## 3a. `validate_path` verbatim (Goal 93's fix)

`/home/me/Documents/projects/Marzban/app/models/proxy.py:260-275`:

```
260:     @field_validator("path", mode="after")
261:     def validate_path(cls, v):
262:         # `path` is .format_map'd at render time (app/subscription/share.py),
263:         # exactly like remark/address above, so it needs the same guard: a
264:         # malformed brace would otherwise be persisted and 500 every render of
265:         # this host. None is the "unset, fall back to the inbound path" case
266:         # and is passed through untouched.
267:         if v is None:
268:             return v
269: 
270:         try:
271:             v.format_map(FormatVariables())
272:         except ValueError as exc:
273:             raise ValueError("Invalid formatting variables")
274: 
275:         return v
```

Supporting class, `/home/me/Documents/projects/Marzban/app/models/proxy.py:137-139`:

```
137: class FormatVariables(dict):
138:     def __missing__(self, key):
139:         return key.join("{}")
```

## 3b. `ProxyHost` (pydantic) — every field

Declaration: `/home/me/Documents/projects/Marzban/app/models/proxy.py:193-214`. Base class is plain `pydantic.BaseModel` — **no inherited fields**.

| Field | Declared at | Validator? | Notes |
|---|---|---|---|
| `remark: str` | `proxy.py:194` | **YES** — `validate_remark` `proxy.py:242-249` | `.format_map`'d at `share.py:528` |
| `address: str` | `proxy.py:195` | **YES** — `validate_address` `proxy.py:251-258` | `.format_map`'d at `share.py:529` |
| `port: Optional[int]` | `proxy.py:196` | no | `or` default at `share.py:483` |
| `sni: Optional[str]` | `proxy.py:197` | **no** | `_present_strings` guard `share.py:417` |
| `host: Optional[str]` | `proxy.py:198` | **no** | `_present_strings` guard `share.py:426` |
| `path: Optional[str]` | `proxy.py:199` | **YES** — `validate_path` `proxy.py:260-275` | `.format_map`'d at `share.py:468` |
| `security: ProxyHostSecurity` | `proxy.py:200` | no (pydantic `Enum` coercion only) | `.value` at `xray/__init__.py:70` |
| `alpn: ProxyHostALPN` | `proxy.py:201` | **YES** — `validate_alpn` `proxy.py:216-227` | `if ... else None` `share.py:487` |
| `fingerprint: ProxyHostFingerprint` | `proxy.py:202` | **YES** — `validate_fingerprint` `proxy.py:229-240` | `or` default `share.py:489` |
| `allowinsecure: Union[bool,None]` | `proxy.py:203` | **no** | `or` default `share.py:490-491` |
| `is_disabled: Union[bool,None]` | `proxy.py:204` | **no** | filter at `xray/__init__.py:89` |
| `mux_enable: Union[bool,None]` | `proxy.py:205` | **no** | passed raw; consumers use `.get(..., False)` |
| `fragment_setting: Optional[str]` | `proxy.py:206` | **YES** — `validate_fragment` `proxy.py:277-284` | regex `FRAGMENT_PATTERN` `proxy.py:19` |
| `noise_setting: Optional[str]` | `proxy.py:207` | **YES** — `validate_noise` `proxy.py:286-298` | regex `NOISE_PATTERN` `proxy.py:21` |
| `random_user_agent: Union[bool,None]` | `proxy.py:208` | **no** | passed raw; consumers use `.get(..., False)` |
| `use_sni_as_host: Union[bool,None]` | `proxy.py:209` | **no** | `if ... and sni` `share.py:472` |
| `xhttp_mode: Optional[str]` | `proxy.py:210` | **no** | `resolve_xhttp_mode` `xhttp.py:39-42` has `or "auto"` |
| `xhttp_settings: Optional[XHTTPHostSettings]` | `proxy.py:211` | partial — see below | consumed `share.py:308` |
| `allow_certificate: Union[bool,None]` | `proxy.py:212` | **no** | `if` guard `share.py:502` |
| `certificate_pem: Optional[str]` | `proxy.py:213` | **no** | `or` default `share.py:503` |
| `model_config = ConfigDict(from_attributes=True)` | `proxy.py:214` | — | |

Nested XHTTP models:

| Model | Declared | Validator? |
|---|---|---|
| `XHTTPXMUX` (`proxy.py:145-152`) | `extra="allow"` at `:152` | **NO validator at all** |
| `XHTTPDownloadSettings` (`proxy.py:155-162`) | `extra="allow"` at `:162`; `tlsSettings`/`xhttpSettings`/`sockopt` are raw `Optional[dict]` (`:159-161`) | **NO validator at all** |
| `XHTTPHostSettings` (`proxy.py:165-176`) | `extra="allow"` at `:176` | **partial** — `validate_ranges` `proxy.py:178-190`, `check_fields=False`, covers only `xPaddingBytes`, `scMaxEachPostBytes`, `scMinPostsIntervalMs`, `scStreamUpServerSecs`, `scMaxBufferedPosts` |

## 3c. `ProxyHostRow` — the name does not exist in `app/`

```
$ grep -rn "class ProxyHostRow" app/     -> no matches
```

`ProxyHostRow` exists **only as a test-local import alias**:
- `/home/me/Documents/projects/Marzban/tests_hosts_seam.py:35` — `from app.db.models import ProxyHost as ProxyHostRow`
- `/home/me/Documents/projects/Marzban/tests_malformed_host_path.py:51` — same
- `/home/me/Documents/projects/Marzban/tests_node_create_bg_session.py:48` — same

The row class is `/home/me/Documents/projects/Marzban/app/db/models.py:236 class ProxyHost(Base):`.

## 3d. `app/db/models.py:236-286` — every column, with validators

`Base` = `/home/me/Documents/projects/Marzban/app/db/base.py:27-28`:
```
27: class Base(DeclarativeBase):
28:     pass
```
**No inherited columns, no `id`/`created_at` mixin.**

| Column | Line | Validator? |
|---|---|---|
| `id` | `db/models.py:242` | n/a (PK, **not** on pydantic model) |
| `remark` | `:243` | none in SQLA; validated by pydantic `validate_remark` on the way in |
| `address` | `:244` | none in SQLA; `validate_address` |
| `port` | `:245` | **none** |
| `path` | `:246` | none in SQLA; `validate_path` |
| `sni` | `:247` | **none** |
| `host` | `:248` | **none** |
| `security` | `:249-254` | none (`Enum(ProxyHostSecurity)`) |
| `alpn` | `:255-261` | none (`Enum(ProxyHostALPN)`) |
| `fingerprint` | `:262-268` | none (`Enum(ProxyHostFingerprint)`) |
| `inbound_tag` | `:270` | n/a (FK, **not** on pydantic model) |
| `inbound` (relationship) | `:271` | n/a (**not** on pydantic model) |
| `allowinsecure` | `:272` | **none** |
| `is_disabled` | `:273` | **none** |
| `mux_enable` | `:274` | **none** |
| `fragment_setting` | `:275` | none in SQLA; `validate_fragment` |
| `noise_setting` | `:276` | none in SQLA; `validate_noise` |
| `random_user_agent` | `:277-279` | **none** |
| `use_sni_as_host` | `:280` | **none** |
| `xhttp_mode` | `:281` | **none** |
| `xhttp_settings` (JSON) | `:282` | **none** |
| `allow_certificate` | `:283-285` | **none** |
| `certificate_pem` | `:286` | **none** |

Write paths: `/home/me/Documents/projects/Marzban/app/routers/system.py:84-100` (`PUT /api/hosts`, body typed `Dict[str, List[ProxyHost]]` → pydantic validators DO run) → `/home/me/Documents/projects/Marzban/app/db/crud.py:145-194 update_hosts` (copies `path=host.path` at `crud.py:166`). The `add_host` path is `/home/me/Documents/projects/Marzban/app/db/crud.py:105-142` (`path=host.path` at `crud.py:123`), called from `/home/me/Documents/projects/Marzban/app/routers/node.py:46` with a **hand-built** `ProxyHost(remark=..., address=...)` (`node.py:40-43`) — validators run, but only `remark`/`address` are set.

## 3e. Grep of consumption sites

`app/templates/` — **no `ProxyHost` field name appears at all.** Verified per-field; the only `path`/`host`-adjacent hits are unrelated template keys (`app/templates/clash/default.yml:2,4`, `app/templates/v2ray/default.json:10,29`, `app/templates/singbox/default.json:9,14,32`).

`app/routers/subscription.py` — **no `ProxyHost` field name appears at all.** The router never touches a host; it only reads `user_agent` and `user`.

`app/subscription/` — every consumption of the `xray.hosts` snapshot dict is in `share.py`:

| field | `share.py` line | form |
|---|---|---|
| `xhttp_mode` | `306` | `host.get(...)` |
| `xhttp_settings` | `308` | `host.get(...)` |
| `sni` | `417` | `host["sni"] or inbound["sni"]` |
| `host` | `426` | `host["host"] or inbound["host"]` |
| `address` | `437` | `host["address"]` |
| `path` | `467`, `468` | `host["path"]` |
| `use_sni_as_host` | `472` | `host.get(..., False)` |
| `tls` (from `security`) | `478` | `host["tls"]` |
| `port` | `483` | `host["port"] or inbound["port"]` |
| `alpn` | `487` | `host["alpn"] if ... else None` |
| `fingerprint` | `489` | `host["fingerprint"] or ...` |
| `allowinsecure` | `490-491` | `host["allowinsecure"] or ...` |
| `mux_enable` | `492` | `host["mux_enable"]` |
| `fragment_setting` | `493` | `host["fragment_setting"]` |
| `noise_setting` | `494` | `host["noise_setting"]` |
| `random_user_agent` | `495` | `host["random_user_agent"]` |
| `allow_certificate` | `502` | `host.get(...)` |
| `certificate_pem` | `503` | `host.get(...)` |
| `remark` | `528` | `host["remark"].format_map(...)` |
| `is_disabled` | — | `xray/__init__.py:89` |

Downstream (`inbound["..."]` reads of `host_inbound`, all via `.get` or after an `if`): `clash.py:274-277`, `singbox.py:332-339`, `v2ray.py:87-108`, `v2ray.py:1239`, `v2ray.py:1255-1260`.

## 3f. Fields consumed at render time with **NO** validator

**(i) `ProxyHost.path` / `remark` / `address` accept a value that passes `validate_*` but still raises at render.** Empirically confirmed with `.venv/bin/python`:

```
path= '/ws/{a[0]}'  -> ACCEPTED
  FormatVariables.__missing__("a[0]") -> "a[0]{}"
  "/ws/{a[0]}".format_map(FormatVariables())  == "/ws/{"
  "/ws/{".format_map(host_format_vars)      -> ValueError: Single '{' encountered in format string
remark  = '{a[0]}' -> ACCEPTED
address = '{a[0]}' -> ACCEPTED
```

The validator and the renderer use **different mappings**: the validator uses `FormatVariables` (`proxy.py:137-139`, `__missing__` → `key.join("{}")`), the renderer uses `host_format_vars` (`share.py:457-465`, `__missing__` → `"<missing>"`). The transform in between is lossy.

**(ii) `XHTTPDownloadSettings.xhttpSettings` / `tlsSettings` / `sockopt` and `XHTTPXMUX` — raw `dict`, zero validation, consumed by `format_map` at render.** `/home/me/Documents/projects/Marzban/app/subscription/share.py:308`, `:358`, and the walker at `:209-216`:

```
209: def format_structure(data, variables):
210:     if isinstance(data, str):
211:         return data.format_map(variables)
212:     elif isinstance(data, dict):
213:         return {k: format_structure(v, variables) for k, v in data.items()}
214:     elif isinstance(data, list):
215:         return [format_structure(item, variables) for item in data]
216:     return data
```

`compose_xhttp_host` is invoked from `share.py:517-521`, i.e. **after** the `path` format at `:468` and still with **no try/except anywhere in the chain** (see §2). The `path` inside `downloadSettings.xhttpSettings` is read at `share.py:346-347`.

**(iii) `xhttp_settings` also has no validator on the `SERVER_ENFORCED_KEYS` conflict check** — `validate_extra_against_inbound` (`app/subscription/xhttp.py:11-36`) is **dead code in production**: the only callers are `tests_xhttp_merge.py:21,115,120,125`.

---

# 4. `app/xray/config.py` — who manufactures `None` / `[None]`, and every consumer

## 4a. The pre-seed (this is why the keys always exist)

`/home/me/Documents/projects/Marzban/app/xray/config.py:141-152`:

```
141:             settings = {
142:                 "tag": inbound["tag"],
143:                 "protocol": inbound["protocol"],
144:                 "port": None,
145:                 "network": "tcp",
146:                 "tls": "none",
147:                 "sni": [],
148:                 "host": [],
149:                 "path": "",
150:                 "header_type": "",
151:                 "is_fallback": False,
152:             }
```

`"host": []` and `"path": ""` are seeded. So `inbound["host"]` / `inbound["path"]` **never raise `KeyError`** — they can only carry `None` or `[None]`.

## 4b. The requested 300-330 window, verbatim

`/home/me/Documents/projects/Marzban/app/xray/config.py:300-330`:

```
300:                     if isinstance(path, list) or isinstance(host, list):
301:                         raise ValueError(
302:                             f"Settings of {inbound['tag']} for path and host must be str, not list\n"
303:                             "https://xtls.github.io/config/transports/websocket.html#websocketobject"
304:                         )
305: 
306:                     if isinstance(path, str):
307:                         settings["path"] = path
308: 
309:                     if isinstance(host, str):
310:                         settings["host"] = [host]
311: 
312:                     settings["heartbeatPeriod"] = net_settings.get("heartbeatPeriod", 0)
313:                 elif net == "grpc" or net == "gun":
314:                     settings["header_type"] = ""
315:                     settings["path"] = net_settings.get("serviceName", "")
316:                     host = net_settings.get("authority", "")
317:                     settings["host"] = [host]
318:                     settings["multiMode"] = net_settings.get("multiMode", False)
319: 
320:                 elif net == "quic":
321:                     settings["header_type"] = net_settings.get("header", {}).get(
322:                         "type", ""
323:                     )
324:                     settings["path"] = net_settings.get("key", "")
325:                     settings["host"] = [net_settings.get("security", "")]
326: 
327:                 elif net == "httpupgrade":
328:                     settings["path"] = net_settings.get("path", "")
329:                     host = net_settings.get("host", "")
330:                     settings["host"] = [host]
```

`/home/me/Documents/projects/Marzban/app/xray/config.py:332-335` (xhttp, the live network in this deployment):
```
332:                 elif net in ("splithttp", "xhttp"):
333:                     settings["path"] = net_settings.get("path", "")
334:                     host = net_settings.get("host", "")
335:                     settings["host"] = [host]
```

## 4c. Full producer table — which branches can emit `None` / `[None]`

Empirically verified by running `XRayConfig` on synthetic configs (no file was modified):

| network | `path` producer | `path` can be `None`? | `host` producer | `host` can be `None`/`[None]`? |
|---|---|---|---|---|
| `tcp`/`raw` | `config.py:286-287` `if path and isinstance(path, list)` | **NO** (seed `""` kept) | `config.py:289-290` `if host and isinstance(host, list)` | **NO** (seed `[]` kept) |
| `ws` | `config.py:306-307` `if isinstance(path, str)` | **NO** (seed `""` kept) | `config.py:309-310` `if isinstance(host, str)` | **NO** (seed `[]` kept) |
| `grpc`/`gun` | `config.py:315` `.get("serviceName", "")` | **YES** | `config.py:317` `[.get("authority","")]` | **YES → `[None]`** |
| `quic` | `config.py:324` `.get("key", "")` | **YES** | `config.py:325` `[.get("security","")]` | **YES → `[None]`** |
| `httpupgrade` | `config.py:328` `.get("path", "")` | **YES** | `config.py:330` `[.get("host","")]` | **YES → `[None]`** |
| `splithttp`/`xhttp` | `config.py:333` `.get("path", "")` | **YES** | `config.py:335` `[.get("host","")]` | **YES → `[None]`** |
| `kcp` | `config.py:366` `.get("seed", "")` | **YES** | `config.py:365` `header.get("domain", "")` | **YES → scalar `None`** |
| `http`/`h2`/`h3` | `config.py:374` `.get("path", "")` | **YES** | `config.py:371-373` `.get("host") or .get("Host","")` | **YES, but only if BOTH are explicit `null`** (`or` supplies `""` otherwise) |
| `else` | `config.py:377` `.get("path", "")` | **YES** | `config.py:379-382` `if host and isinstance(...)` | **NO** (scalar `str`) |

Measured output:
```
GRPC_IN  -> path= None  host= [None]   key_present_path= True  key_present_host= True
XHTTP_IN -> path= None  host= [None]   key_present_path= True  key_present_host= True
TCP_IN   -> path= ''    host= []
KCP_IN   -> path= None  host= 'example.com'     <-- SCALAR str, not a list
WS_IN    -> path= ''    host= []
H2_IN    -> path= None  host= ''                (host:null alone; 'Host' missing)
H2_IN    -> path= None  host= None              (host:null AND Host:null)
QUIC_IN  -> path= None  host= [None]
RAW_IN   -> path= ''    host= []
OTHER_IN -> path= None  host= []                (else-branch, host:null AND Host:null -> [] kept)
```

**Nothing rejects it upstream.** `_validate` is `app/xray/config.py:112-126` — it checks only `inbounds`, `outbounds`, `tag` presence and `"," in tag`. `PUT /api/core/config` (`app/routers/core.py:112-134`) only wraps `XRayConfig(payload, ...)` in `except ValueError` (`core.py:117-120`) — and `XRayConfig` raises no `ValueError` for a null `path`/`host`.

## 4d. EVERY consumer of an inbound's resolved `path` / `host` in the repo, and its None-safety

**Complete inventory.** `app/node/` **does not exist** (`ls: cannot access 'app/node/'`); node code lives in `app/xray/node.py` and `app/routers/node.py`, and neither reads `path`/`host`. `app/routers/node.py:45` iterates `xray.config.inbounds_by_tag` only to call `crud.add_host`. `app/xray/operations.py:190,235` read `inbound.get("network"/"tls"/"header_type")` only. `app/xray/config.py:408-490 include_db_users` reads `inbound["tag"]`, `inbound.get("network")`, `inbound.get("tls")`, `inbound.get("header_type")` only. `app/models/user.py:209,289` and `app/telegram/handlers/admin.py:2459` read `inbounds_by_tag` membership / `["protocol"]` only. `app/jobs/`, `app/db/`, `app/dashboard/` (non-`node_modules`): **no consumer found.**

| # | Consumer | file:line | Reads | None-safe? |
|---|---|---|---|---|
| 1 | `process_inbounds_and_tags` — `sni` | `share.py:417` | `inbound["sni"]` | **YES** — `_present_strings` (`share.py:376`) `values or []` |
| 2 | `process_inbounds_and_tags` — `host` | **`share.py:426`** | `inbound["host"]` | **YES (for `None`)** — `_present_strings` absorbs `[None]` → `[]` → `req_host = ""`. **NO for a scalar str**: `_present_strings("example.com")` returns `['e','x','a','m','p','l','e','.','c','o','m']` (verified) — a `kcp` inbound's `config.py:365` scalar `host` makes `share.py:429` `random.choice(...)` pick **one character** as the Host header. HTTP 200, valid output, wrong value. |
| 3 | `process_inbounds_and_tags` — `path` | **`share.py:470`** | `inbound.get("path")` | **YES** — `.get(...) or ""` |
| 4 | `compose_xhttp_host` — inbound `extra` | `share.py:308, 358` | `inbound.get("extra")` | **YES** — `merge_xhttp_extra` `xhttp.py:55-56` `if ... else {}` |
| 5 | `ClashConfiguration.add` | `clash.py:270-271` | `inbound["host"]`, `inbound["path"]` | Receives `host_inbound` (`share.py:530`), whose `path`/`host` were overwritten at `share.py:485,488` with `req_host` (always `str`) and `path` (always `str`). **SAFE.** |
| 6 | `ClashMetaConfiguration.add` | `clash.py:365-366` | same | **SAFE** — same reason |
| 7 | `SingBoxConfiguration.add` | `singbox.py:305, 330` | `inbound["path"]`, `inbound["host"]` | **SAFE** — same reason |
| 8 | `V2rayShareLink.add` | `v2ray.py:66, 93, 127, 161` | `inbound["path"]`, `inbound["host"]` ×3 | **SAFE** — same reason. Note `v2ray.py:73 old_path.startswith("/")` is a hard `AttributeError` on `None`, but `old_path` is always `str` post-`share.py:488` |
| 9 | `V2rayJsonConfig.add` | `v2ray.py:1189, 1244` | `inbound["path"]`, `inbound["host"]` | **SAFE** — same reason |
| 10 | `get_grpc_gun` / `get_grpc_multi` | `funcs.py:1`, `:14` | `path.startswith("/")` | **NOT None-safe in isolation** (AttributeError on `None`), but **unreachable with `None`** — every caller (`clash.py:173,233`, `singbox.py:314`, `v2ray.py:70,72,1194,1196`) receives the post-`share.py:488` `str` |
| 11 | `split_max_early_data` | `funcs.py:29-60` | `path` | **YES** — `if not path or "?ed=" not in path` at `:43`; callers `clash.py:195`, `singbox.py:275` |
| 12 | `resolve_xhttp_mode` | `xhttp.py:39-42` | inbound mode, host mode | **YES** — `inbound_mode or "auto"` |
| 13 | `validate_extra_against_inbound` | `xhttp.py:11-36` | `resolved_path` | **YES** — `if resolved_path and ...` at `:25`. **Dead code** — tests only. |
| 14 | `inbound["path"]` inside `dl_xh` (xhttp download) | `share.py:346-347` | `dl_xh.get("path")` | **YES** — `.get` + `if not ...` |

## 4e. Direct answer to your specific question

> *Is any consumer OTHER than the subscription render path UNGUARDED?*

**No — I found none.** Every consumer of a resolved inbound's `path`/`host` lives inside `app/subscription/` (plus `app/subscription/xhttp.py` + `app/subscription/funcs.py`), all reached from `process_inbounds_and_tags`. There is **zero** consumption of these two keys in `app/node*`, `app/routers/node.py`, `app/routers/core.py`, `app/routers/system.py`, `app/xray/operations.py`, `app/xray/core.py`, `app/jobs/`, `app/db/`, or `app/templates/`. I am stating this explicitly because I could not find such a consumer — I did not infer its absence from a single grep; the inventory in 4d is from `grep -rn "inbound\[.path.\]\|inbound\.get(.path.)\|inbound\[.host.\]\|inbound\.get(.host.)\|inbounds_by_tag" --include=*.py .` over the whole repo excluding `.venv`, cross-read against `app/xray/`, `app/routers/`, `app/jobs/`, `app/db/`, `app/telegram/`, `app/models/`.

Two residual hazards **inside** the render path, both unguarded:

- **`share.py:426` + `config.py:365` (kcp).** `settings["host"]` is a **scalar `str`** for kcp, not a list. `_present_strings` (`share.py:376`) iterates it character-wise. Verified: `_present_strings('example.com')` → `['e','x','a','m','p','l','e','.','c','o','m']`. `share.py:429` then `random.choice(...).replace("*", salt)` picks one character. **Emits a wrong value with HTTP 200 — no exception, no log line.**
- **`share.py:468` and `share.py:470`.** Both are downstream of the `validate_path` gap in §3f(i): a stored `path` of `/ws/{a[0]}` passes `validate_path` (`proxy.py:260-275`) and raises `ValueError` at `share.py:468`. With no try/except in any frame (§2), that is a 500 for every subscriber bound to that inbound.

## 4f. The live deployment state (read-only inspection, nothing modified)

`xray_config.json` — 4 inbounds, all `xhttp`:

```
PG_TS        | vless | xhttp | path= '/pg/ts'          | host= <key absent>
PG_TS_DIRECT | vless | xhttp | path= '/pg/ts/direct'  | host= <key absent>
DE_TS        | vless | xhttp | path= '/de/ts'          | host= <key absent>
DE_TS_DIRECT | vless | xhttp | path= '/de/ts/direct'  | host= <key absent>
```

Resolved through `XRayConfig(XRAY_JSON)`:

```
PG_TS        -> path= '/pg/ts'          host= ['']
PG_TS_DIRECT -> path= '/pg/ts/direct'  host= ['']
DE_TS        -> path= '/de/ts'          host= ['']
DE_TS_DIRECT -> path= '/de/ts/direct'  host= ['']
```

`host` is `['']` (empty string in a list), **not** `[None]`, because `.get("host", "")` (`config.py:334`) defaults a *missing* key. `_present_strings([''])` → `[]` (`share.py:376` `if v`). **The `None`/`[None]` hole is not currently active in this deployment** — it requires an operator to write an explicit `"host": null` / `"path": null` in the streamSettings block.

Stored hosts (read-only sqlite query against `db.sqlite3`):

```
(101, 'PG_TS',        '/pg/ts',        host='up.docdns.ir', sni='up.docdns.ir', address='up.docdns.ir')
(102, 'PG_TS_DIRECT', None,            host=None,           sni=None,           address='{SERVER_IP}')
(103, 'DE_TS',        None,            host=None,           sni=None,           address='{SERVER_IP}')
(104, 'DE_TS_DIRECT', None,            host=None,           sni=None,           address='{SERVER_IP}')
```

No stored `path`/`remark`/`address` in the live DB carries a malformed brace.

# Subagent report `ses_f279f25b1ffeGxk77T5yvNoWFf`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27a6a2dfffeD9MM9baOEriQPU`
- title: Audit subscription source branches (@explore subagent)
- started: 2026-09-25T11:43:41Z
- messages: 29
- tokens in/out/reasoning: 137982/23825/12355

---

I have a complete picture. Here is the audit.

---

# Subscription Source Audit — `/home/me/Documents/projects/Marzban`

Read-only. No files edited, no tests run, no git/network. Method: `glob`/`grep`/`read` only.

## 0. Files in scope (all absolute)

| Path | Lines | Role |
|---|---|---|
| `/home/me/Documents/projects/Marzban/app/routers/subscription.py` | 291 | HTTP surface, UA dispatch |
| `/home/me/Documents/projects/Marzban/app/subscription/share.py` | 462 | orchestration, format vars, xhttp composition |
| `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py` | 1276 | share links + v2ray-json config |
| `/home/me/Documents/projects/Marzban/app/subscription/clash.py` | 398 | clash / clash-meta |
| `/home/me/Documents/projects/Marzban/app/subscription/singbox.py` | 336 | sing-box |
| `/home/me/Documents/projects/Marzban/app/subscription/outline.py` | 41 | outline (shadowsocks-only) |
| `/home/me/Documents/projects/Marzban/app/subscription/xhttp.py` | 70 | xhttp merge engine |
| `/home/me/Documents/projects/Marzban/app/subscription/funcs.py` | 26 | gRPC path transforms |
| `/home/me/Documents/projects/Marzban/app/templates/subscription/index.html` | 152 | HTML page template |
| `/home/me/Documents/projects/Marzban/app/templates/mux/default.json` | 18 | mux template (drives 3 formats) |
| `/home/me/Documents/projects/Marzban/app/templates/v2ray/settings.json` | 80 | v2ray-json settings |
| `/home/me/Documents/projects/Marzban/app/templates/singbox/settings.json` | 19 | singbox settings |
| `/home/me/Documents/projects/Marzban/app/templates/clash/settings.yml` | 19 | clash settings |

Supporting contracts read: `/home/me/Documents/projects/Marzban/app/xray/__init__.py` (93), `/home/me/Documents/projects/Marzban/app/xray/config.py:143-371`, `/home/me/Documents/projects/Marzban/app/models/proxy.py:98-214`, `/home/me/Documents/projects/Marzban/app/models/user.py:24-30,307-366`, `/home/me/Documents/projects/Marzban/app/dependencies.py:39-86`, `/home/me/Documents/projects/Marzban/app/db/crud.py:336-375,690-707`, `/home/me/Documents/projects/Marzban/app/templates/__init__.py`, `/home/me/Documents/projects/Marzban/app/templates/filters.py`, `/home/me/Documents/projects/Marzban/app/utils/system.py:111-175`.

---

## 1. `app/routers/subscription.py` — every branch

### Module-level
- `client_config` dict — `subscription.py:24-61`. Six keys, all `reverse: False` (lines 29, 35, 41, 47, 53, 59). `as_base64: True` only for `v2ray` (line 46).
- `router = APIRouter(..., prefix=f"/{XRAY_SUBSCRIPTION_PATH}")` — `subscription.py:63`.

### `_cmp_ver(a, b)` — `subscription.py:66-75`
- `subscription.py:73-74` — `tuple(int(p) for p in a.split("."))`, same for `b`.
- `subscription.py:75` — `(ta > tb) - (ta < tb)`.
- Docstring claim (`subscription.py:70-71`): non-numeric components "raise ValueError (unreachable at the gates)". Verified unreachable *only* because every capture group is digits — but see §9.1 for the regex-anchoring caveat.
- Edge: tuple-length comparison is lexicographic, so `("1","8","29") < ("1","8","29","1")`. Not reachable with the current 2-/3-component regexes.

### `get_subscription_user_info(user)` — `subscription.py:78-85`
- `subscription.py:81` — `"upload": 0` hardcoded (upstream behavior; clients show 0 upload).
- `subscription.py:83` — `user.data_limit if ... is not None else 0` → `0` means unlimited per client convention.
- `subscription.py:84` — `user.expire if ... is not None else 0`.

### `user_subscription` — `subscription.py:88-230`
- `subscription.py:88-89` — dual route: `/{token}/` (in schema) and `/{token}` (`include_in_schema=False`).
- `subscription.py:97` — `user: UserResponse = UserResponse.model_validate(dbuser)` → **triggers the `validate_links` model validator** (`app/models/user.py:321-330`), i.e. a full v2ray link render on *every* request including HTML and `/{client_type}`.
- `subscription.py:99-101` — `if "text/html" in accept_header:` → `HTMLResponse(render_template(...))`. **Returns before `crud.update_user_sub`**, so a browser page view does not record `sub_updated_at` / `sub_last_user_agent`. `client_config`/UA dispatch is entirely bypassed.
- `subscription.py:104-113` — response headers built:
  - `subscription.py:105` — `f'attachment; filename="{user.username}"'`. **No escaping of `"` or CR/LF** in an operator-controlled username.
  - `subscription.py:108` — `encode_title(SUB_PROFILE_TITLE)`.
  - `subscription.py:110-112` — `subscription-userinfo` joined from `get_subscription_user_info`.
- UA dispatch chain, in evaluation order:
  | Lines | Regex | Result |
  |---|---|---|
  | `115-122` | `^([Cc]lash-verge\|[Cc]lash[-\.]?[Mm]eta\|[Ff][Ll][Cc]lash\|[Mm]ihomo)` | `clash-meta`, yaml |
  | `124-128` | `^([Cc]lash\|[Ss]tash)` | `clash`, yaml |
  | `130-136` | `^(SFA\|SFI\|SFM\|SFT\|[Kk]aring\|[Hh]iddify[Nn]ext)` | `sing-box`, json |
  | `138-144` | `^(SS\|SSR\|SSD\|SSS\|Outline\|Shadowsocks\|SSconf)` | `outline`, json |
  | `146-163` | `USE_CUSTOM_JSON_DEFAULT or USE_CUSTOM_JSON_FOR_V2RAYN` **and** `^v2rayN/(\d+\.\d+)` | `150: _cmp_ver(ver,"6.40") >= 0` → `v2ray-json`; `157: else` → `v2ray` base64 |
  | `165-189` | `USE_CUSTOM_JSON_DEFAULT or USE_CUSTOM_JSON_FOR_V2RAYNG` **and** `^v2rayNG/(\d+\.\d+\.\d+)` | `169: >= 1.8.29` → json forward; `176: >= 1.8.18` → json `reverse=True`; `183: else` → v2ray base64 |
  | `191-205` | `^[Ss]treisand` | `192: USE_CUSTOM_JSON_DEFAULT or USE_CUSTOM_JSON_FOR_STREISAND` → json; `199: else` → v2ray base64 |
  | `207-224` | `(USE_CUSTOM_JSON_DEFAULT or USE_CUSTOM_JSON_FOR_HAPP)` **and** `^Happ/(\d+\.\d+\.\d+)` | `211: >= 1.63.1` → json; `218: else` → v2ray base64 |
  | `226-230` | `else` | `v2ray`, base64, `text/plain` |
- `subscription.py:149, 168, 210` — the version regex is re-`re.match`ed a second time to `.group(1)` after already being used as a gate (triple work; safe because `^`-anchored).
- `subscription.py:178` — **the only place `reverse=True` is ever produced** (`v2ray-json` for v2rayNG in `[1.8.18, 1.8.29)`). See §9.2: `V2rayShareLink.render(reverse=True)` is therefore unreachable over HTTP.

### `user_subscription_info` — `subscription.py:233-238`
- `subscription.py:238` — returns the **ORM object** `dbuser`; FastAPI validates against `SubscriptionUserResponse`.
- `app/models/user.py:360-366` — excludes `admin`, `excluded_inbounds`, `note`, `inbounds`, `auto_delete_in_days`. `links` is **not** excluded, so this route pays for and returns full link generation.

### `user_get_usage` — `subscription.py:241-253`
- `subscription.py:244-245` — `start: str = ""`, `end: str = ""`.
- `subscription.py:249` — `validate_dates(start, end)` (`app/dependencies.py:39-56`): `42-44` start given; `46` default `now-30d`; `47-50` end given with `49: end < start` → 400; `52` default `now`; `55-56` `ValueError` → 400.
- `subscription.py:251` — `crud.get_user_usages` (`app/db/crud.py:336-375`): `352-356` seeds node 0 "Master"; `358-361` seeds every node; `369-373` accumulates, `372-373: except KeyError: pass` silently drops usage rows whose `node_id` is not a known node.

### `user_subscription_with_client_type` — `subscription.py:256-291`
- `subscription.py:260-262` — `Path(..., pattern="sing-box|clash-meta|clash|outline|v2ray|v2ray-json")` → 422 on anything else.
- `subscription.py:269` — `crud.update_user_sub` runs *before* dispatch here (contrast with the HTML branch at `101`).
- `subscription.py:281` — `config = client_config.get(client_type)`. Unconditional subscript at `284-286` is safe **only** because the Path pattern and the dict keys are the same six strings; the two lists are duplicated with no cross-check.
- `subscription.py:282-287` — `generate_subscription` with the client's `reverse` (always `False`).
- No `Accept: text/html` branch here — this route cannot render HTML.

---

## 2. `app/subscription/share.py` — every function and branch

### Module import side effects
- `share.py:27-28` — `SERVER_IP = get_public_ip()`, `SERVER_IPV6 = get_public_ipv6()` execute at **import time**. `app/utils/system.py:111-147` makes up to 4 HTTP calls (5s timeout each) and `150-165` up to 2 more. This module is imported by `app/models/user.py:12` and `app/routers/subscription.py:9`, so **app startup blocks on up to ~30s of outbound HTTP**. Fallbacks are `'127.0.0.1'` (`system.py:147`) and `'[::1]'` (`system.py:165`).
- `share.py:30-36` — `STATUS_EMOJIS` (5 keys).
- `share.py:38-44` — `STATUS_TEXTS` (5 keys), sourced from `config.py:20-25`.
- `share.py:14` — `from . import *` pulls the six config classes from `app/subscription/__init__.py:1-13`.

### Generator wrappers — `share.py:47-147`
- `share.py:47-54` `generate_v2ray_links` → `V2rayShareLink()`.
- `share.py:57-72` `generate_clash_subscription`; **`share.py:64-67` `if is_meta is True:` → `ClashMetaConfiguration` else `ClashConfiguration`**. Note `is True` identity comparison (falsy-but-not-False values fall through to clash).
- `share.py:75-83` `generate_singbox_subscription` → `SingBoxConfiguration()`.
- `share.py:86-97` `generate_outline_subscription` → `OutlineConfiguration()`.
- `share.py:100-111` `generate_v2ray_json_subscription` → `V2rayJsonConfig()`.
- `share.py:114-147` `generate_subscription`:
  - `share.py:122-127` — `kwargs` built with `extra_data: user.__dict__` (**live reference to the model dict**, not a copy; only read downstream).
  - `share.py:129-142` — six-way `config_format` dispatch; `share.py:141-142` `else: raise ValueError(f'Unsupported format "{config_format}"')`. Unreachable from the router (both call sites constrain the value).
  - `share.py:144-145` — `if as_base64: config = base64.b64encode(config.encode()).decode()`.
  - `share.py:130` — `"\n".join(generate_v2ray_links(...))`; an empty link list produces `""`, and base64 of `""` is `""`.

### `format_time_left(seconds_left)` — `share.py:150-170`
- `share.py:151-152` — `if not seconds_left or seconds_left <= 0: return "∞"`.
- `share.py:154-157` — cascading `divmod` into minutes/hours/days/**months (30-day)**.
- `share.py:160-161` — `if months:` append `"{months}m"`.
- `share.py:162-163` — `if days:` append `"{days}d"`.
- `share.py:164-165` — `if hours and (days < 7):` append `"{hours}h"` — hours suppressed once ≥ 7 days.
- `share.py:166-167` — `if minutes and not (months or days):` append `"{minutes}m"`.
- `share.py:168-169` — `if seconds and not (months or days):` append `"{seconds}s"`.
- `share.py:170` — `return " ".join(result)`. **Reachable empty string**: `seconds_left` in `(3600, 3600+59)` with `days==0, hours==1, minutes==0, seconds==0` → hours appended, so non-empty. But `seconds_left` in `(0,59]` all-false is impossible. The real empty case is `seconds_left` where months/days are 0, hours is 0, minutes 0, seconds 0 — impossible after the `151` guard. So `""` is unreachable, but `format_time_left` has **zero direct test references** (verified: 0 hits across `tests_*.py`).

### `format_structure(data, variables)` — `share.py:173-180`
- `share.py:174-175` — `isinstance(data, str)` → `data.format_map(variables)`.
- `share.py:176-177` — dict → recursive comprehension.
- `share.py:178-179` — list → recursive comprehension.
- `share.py:180` — `return data` (int/bool/None passthrough).
- Edge: any literal `{` in a string value raises `ValueError` from `format_map`; an unknown key raises `KeyError` unless `variables` has `__missing__`. See §9.3.

### `setup_format_variables(extra_data)` — `share.py:183-259`
- `share.py:184` — local import of `UserStatus` (circular-import avoidance).
- `share.py:186` — `user_status = extra_data.get("status")`.
- `share.py:189-190` — `now = dt.now(timezone.utc).replace(tzinfo=None)`; `now_ts = now.timestamp()` (naive-UTC `.timestamp()` re-interprets as **local** time — see §9.4).
- `share.py:192` — `if user_status != UserStatus.on_hold:`
  - `share.py:193` — `if expire_timestamp is not None and expire_timestamp >= 0:`
    - `share.py:194-196` — `seconds_left = expire_timestamp - int(dt.now(timezone.utc).replace(tzinfo=None).timestamp())` (second clock read, not `now_ts`).
    - `share.py:197` — `expire_datetime = dt.fromtimestamp(expire_timestamp, tz=timezone.utc).replace(tzinfo=None)`.
    - `share.py:198-201` — `expire_date` + `jalali_expire_date` via `jd.fromgregorian(...).strftime("%Y-%m-%d")`.
    - `share.py:202` — `if now_ts < expire_timestamp:` → `share.py:203-205 days_left = (expire_datetime - dt.now(...)).days + 1`; `share.py:206 time_left = format_time_left(seconds_left)`.
    - `share.py:207-209` — `else:` → `days_left = "0"`, `time_left = "0"` (expired).
  - `share.py:211-215` — `else:` (no expiry) → all four vars `"∞"`.
- `share.py:216` — `else:` (on_hold)
  - `share.py:217` — `if on_hold_expire_duration is not None and on_hold_expire_duration >= 0:` → `share.py:218 days_left = timedelta(seconds=...).days` (**note: not `+1`, unlike the active branch at 205**), `219 time_left`, `220-221` `expire_date`/`jalali_expire_date = "-"`.
  - `share.py:222-226` — `else:` → all four `"∞"`.
- `share.py:228` — `if extra_data.get("data_limit"):` (truthy — so `data_limit == 0` falls to unlimited, which matches Marzban semantics)
  - `share.py:229` — `readable_size(data_limit)`.
  - `share.py:230` — `data_left = data_limit - used_traffic` (`KeyError` if `used_traffic` absent from `extra_data`).
  - `share.py:231-232` — `if data_left < 0: data_left = 0`.
- `share.py:234-236` — `else:` → `data_limit`/`data_left = "∞"`.
- `share.py:238-239` — `STATUS_EMOJIS.get(extra_data.get("status")) or ""` / `STATUS_TEXTS.get(...) or ""`. Works only because `UserStatus(str, Enum)` (`app/models/user.py:24`) hashes as its string value; an unknown status yields `""`.
- `share.py:241-257` — `defaultdict(lambda: "<missing>", {...})` with 12 keys: `SERVER_IP`, `SERVER_IPV6`, `USERNAME`, `DATA_USAGE` (`share.py:247` — `readable_size(used_traffic)`, `TypeError` if `None`), `DATA_LIMIT`, `DATA_LEFT`, `DAYS_LEFT`, `EXPIRE_DATE`, `JALALI_EXPIRE_DATE`, `TIME_LEFT`, `STATUS_EMOJI`, `STATUS_TEXT`.
  - `share.py:246` — `extra_data.get("username", "{USERNAME}")` — a literal placeholder, not the `defaultdict` sentinel.
  - `PROTOCOL` (`share.py:354`) and `TRANSPORT` (`share.py:360`) are added later by `process_inbounds_and_tags`.

### `compose_xhttp_host(inbound, host, path, format_vars, cert_pem=None)` — `share.py:262-323`
- `share.py:266` — function-local import of `merge_xhttp_extra, resolve_xhttp_mode`.
- `share.py:268` — `out = {"mode": resolve_xhttp_mode(inbound.get("mode"), host.get("xhttp_mode"))}`.
- `share.py:270` — `extra = merge_xhttp_extra(inbound.get("extra"), host.get("xhttp_settings"))`.
- `share.py:271` — `if extra is not None:` (i.e. non-empty merge; `xhttp.py:52` returns `None` for `{} or None`).
  - `share.py:272` — `dl = extra.get("downloadSettings")`.
  - `share.py:273` — `if isinstance(dl, dict):`
    - `share.py:274` — `if dl.get("security") == "tls":` (reality download settings skip this whole block)
      - `share.py:275` — `dl_tls = dl.setdefault("tlsSettings", {})`; `share.py:276` — `if isinstance(dl_tls, dict):`
        - `share.py:277` — `dl_alpn = dl_tls.get("alpn")`; `share.py:278` — `if dl_alpn:`
          - `share.py:279-282` — `isinstance(dl_alpn, str)` → split on `,`, strip, drop empties.
          - `share.py:283-296` — `isinstance(dl_alpn, list)` → flatten each `str` item on `,`; `share.py:294-295` non-`str` items appended verbatim.
          - (no `else` — a numeric/other ALPN type falls through both branches and is left as-is)
        - `share.py:297` — `if cert_pem:` → `share.py:298-300` ensure trailing `\n`; `share.py:301-303` `certificates = [{"usage":"verify","certificate":[cert_str]}]`; `share.py:304` `disableSystemRoot = True`.
    - `share.py:306` — `dl_xh = dl.setdefault("xhttpSettings", {})` — **outside** the `security == "tls"` guard, so reality downloads also get path/mode/extra back-filled.
    - `share.py:307` — `if isinstance(dl_xh, dict):`
      - `share.py:308-309` — `if not dl_xh.get("path") or dl_xh["path"] == "/":` → back-fill resolved `path`.
      - `share.py:310-311` — `if not dl_xh.get("mode"):` → back-fill `out["mode"]`.
      - `share.py:313` — `if "extra" not in dl_xh:` → `share.py:315-317` `dl_extra = {k: v for k, v in extra.items() if k != "downloadSettings"}`; `share.py:318-319` `if dl_extra: dl_xh["extra"] = dl_extra`.
  - `share.py:320` — `extra = format_structure(extra, format_vars)`.
  - `share.py:321` — `out["extra"] = extra`.
- `share.py:323` — `return out` (may be `{"mode": ...}` with no `extra`).

### `process_inbounds_and_tags(inbounds, proxies, format_variables, conf, reverse=False)` — `share.py:326-458`
- `share.py:341-343` — flattens `{protocol: [tags]}` into `(protocol, [tag])` pairs.
- `share.py:344-346` — `index_dict = {tag: index for index, tag in enumerate(xray.config.inbounds_by_tag.keys())}`.
- `share.py:347` — `sorted(_inbounds, key=lambda x: index_dict.get(x[1][0], float("inf")))` — unknown tags sort last. Mixes `int` and `float("inf")` only, so no `TypeError`. **`reverse` is not applied to this sort.**
- `share.py:350-352` — `settings = proxies.get(protocol)`; `if not settings: continue` (protocol not enabled for this user).
- `share.py:354` — `format_variables.update({"PROTOCOL": protocol.name})` (mutates the caller's dict).
- `share.py:356-358` — `inbound = xray.config.inbounds_by_tag.get(tag)`; `if not inbound: continue` (tag vanished after the sort snapshot).
- `share.py:360` — `format_variables.update({"TRANSPORT": inbound["network"]})`.
- `share.py:361` — `for host in xray.hosts.get(tag, [])` — **a tag with zero enabled hosts contributes no links at all** (see §9.5).
- `share.py:362` — `host_inbound = inbound.copy()` (**shallow**).
- `share.py:363-367` — `sni_list = host["sni"] or inbound["sni"]`; `if sni_list:` → `salt = secrets.token_hex(8)`; `sni = random.choice(sni_list).replace("*", salt)`. `inbound["sni"]` is always a list (`app/xray/config.py:162,208,226,239`).
- `share.py:369-370` — `if sids := inbound.get("sids"): host_inbound["sid"] = random.choice(sids)` — writes to the **copy**, so the previous stale-by-one leak is fixed.
- `share.py:372-376` — `req_host_list = host["host"] or inbound["host"]`; `if req_host_list:` → salt + `random.choice(...)`. **See §9.6 — `inbound["host"]` can be a `str`.**
- `share.py:378-382` — `address_list = host["address"]`; `if host["address"]:` → salt + `random.choice(...).replace("*", salt)`. `address_list` is assigned then the source is re-tested (redundant but harmless). Empty list → `address = ""`.
- `share.py:384-389` — `host_format_vars = {**format_variables, "HOST": req_host, "SNI": sni, "ADDRESS": address}` — **converts the `defaultdict` to a plain `dict`** (see §9.3).
- `share.py:391-392` — `if host["path"] is not None: path = host["path"].format_map(host_format_vars)`.
- `share.py:393-394` — `else: path = inbound.get("path", "").format_map(host_format_vars)`. A path containing `{` raises; a path with an unknown key raises `KeyError`.
- `share.py:396-398` — `if host.get("use_sni_as_host", False) and sni: req_host = sni; host_format_vars["HOST"] = req_host` — **runs after `path` was already formatted at 391-394**, so a `{HOST}` placeholder inside the path is *not* affected (see §9.7).
- `share.py:401-403` — `effective_security = host["tls"] if host["tls"] is not None else inbound["tls"]`. `host["tls"]` is `None` for `inbound_default`, else `host.security.value` (`app/xray/__init__.py:57-59`) ∈ `{"none","tls","reality"}` (`app/models/proxy.py:98-102`).
- `share.py:405-421` — `host_inbound.update({...})`, 13 keys: `port` (`407`, `host["port"] or inbound["port"]`), `sni` (`408`), `host` (`409`), `tls` (`410`), `alpn` (`411`, host-only else `None` — **inbound alpn is dropped**), `path` (`412`), `fp` (`413`), `ais` (`414-415`, `host or inbound.get(..., "")`), `mux_enable` (`416`), `fragment_setting` (`417`), `noise_setting` (`418`), `random_user_agent` (`419`).
- `share.py:425-431` — cert pinning: `if host.get("allow_certificate") and effective_security == "tls":` → `host.get("certificate_pem") or (inbound.get("certificates",[None])[0] if inbound.get("certificates") else None)`. The truthiness guard precedes the `[0]`, so the empty-list `IndexError` is unreachable; `app/xray/config.py:233-234` only ever sets a non-empty list anyway.
- `share.py:433-434` — `if cert_to_pin: host_inbound["certificate"] = cert_to_pin`.
- `share.py:435-436` — `else: host_inbound.pop("certificate", None)`.
- `share.py:438` — `if inbound.get("network") == "xhttp":`
  - `share.py:440` — `host_inbound["mux_enable"] = False` (native XMUX suppresses SMUX).
  - `share.py:441-445` — `host_inbound.update(compose_xhttp_host(inbound, host, path, host_format_vars, cert_pem=cert_to_pin))`.
- `share.py:446-449` — `elif "extra" in inbound:` → `host_inbound["extra"] = format_structure(inbound["extra"], host_format_vars)` (rebind, no mutation of the shared inbound extra).
- `share.py:451-456` — `conf.add(remark=host["remark"].format_map(host_format_vars), address=address.format_map(host_format_vars), inbound=host_inbound, settings=settings.model_dump())`. **`host["remark"]` and `address` are also `format_map`'d** — a remark containing `{` raises.
- `share.py:458` — `return conf.render(reverse=reverse)`.

### `encode_title` — `share.py:461-462`
- `share.py:462` — `f"base64:{base64.b64encode(text.encode()).decode()}"`.

---

## 3. `app/subscription/v2ray.py`

### `cert_pcs_value(chain_pem)` — `v2ray.py:29-46`
- `v2ray.py:31-35` — `re.findall(r"-----BEGIN CERTIFICATE-----(.*?)-----END CERTIFICATE-----", chain_pem, re.DOTALL)`.
- `v2ray.py:38` — `re.sub(r"\s+", "", block)`.
- `v2ray.py:39-40` — `if not clean_b64: continue`.
- `v2ray.py:42-43` — `base64.b64decode(clean_b64)` → `hashlib.sha256(der).hexdigest().upper()`.
- `v2ray.py:44-45` — `except Exception: continue` (**broad catch; a malformed cert silently disappears**).
- `v2ray.py:46` — `return ",".join(hashes)`. Empty `blocks` → `""`, which the callers treat as "no pinning" (`v2ray.py:299, 431, 561`).

### `V2rayShareLink(str)` — `v2ray.py:49-579`
- `v2ray.py:50-51` — `__init__` never calls `super().__init__()`; the `str` payload stays `""`. Cosmetic (`render()` output is used, not the object).
- `render(reverse=False)` — `v2ray.py:56-61`
  - `v2ray.py:57-58` — `if EXTERNAL_CONFIG: self.links.append(EXTERNAL_CONFIG)` (appended **before** the reverse, so it lands first when `reverse=True`).
  - `v2ray.py:59-60` — `if reverse: self.links.reverse()`.
- `add(remark, address, inbound, settings)` — `v2ray.py:63-191`
  - `v2ray.py:64-66` — `net = inbound["network"]`; `multi_mode = inbound.get("multiMode", False)`; `old_path: str = inbound["path"]`.
  - `v2ray.py:68-74` — `if net in ["grpc","gun"]:` → `70: get_grpc_multi(old_path)` / `72: get_grpc_gun(old_path)`; `73-74` `if old_path.startswith("/"): path = quote(path, safe="-_.!~*'()")`.
  - `v2ray.py:76-77` — `else: path = old_path`.
  - `v2ray.py:79-110` — vmess (30 kwargs); `v2ray.py:79` `inbound["protocol"] == "vmess"`.
  - `v2ray.py:112-144` — vless.
  - `v2ray.py:146-178` — trojan.
  - `v2ray.py:180-187` — shadowsocks (`settings["password"]`, `settings["method"]` only).
  - `v2ray.py:188-189` — `else: return` — **silent drop for any other protocol; no log.**
  - **No comma-list port handling here** (contrast `v2ray.py:1181-1183`) — see §9.8.

### `vmess(...)` — `v2ray.py:193-307`
- `v2ray.py:226-239` — base payload (14 fixed keys incl. `"scy": "auto"`, `"aid": "0"`, `"v": "2"`).
- `v2ray.py:241-242` — `if fragment: payload["fragment"] = fragment` (set unconditionally of TLS).
- `v2ray.py:244-252` — `if tls == "tls":` → `sni`, `fp`; `247-248 if alpn`; `249-250 if fragment` (**duplicate** of 241); `251-252 if ais and not certificate: allowInsecure = 1` (pinning suppresses insecure).
- `v2ray.py:254-260` — `elif tls == "reality":` → `sni`, `fp`, `pbk`, `sid`, `259-260 if spx`. **No `alpn` for reality** (see §9.9).
- `v2ray.py:262-266` — `if net == "grpc":` → `263-264 multi` / `265-266 gun`.
- `v2ray.py:268-291` — `elif net in ("splithttp","xhttp"):`
  - `v2ray.py:269-277` — `if net == "xhttp":` → `270-271 copy.deepcopy(inbound_extra)` if truthy, else `272-277` synthesize `xPaddingBytes` + `xmux`.
  - `v2ray.py:278-287` — `else` (splithttp) → build `scMax*`/`scMin*`/`xPaddingBytes`/`noGRPCHeader` dict; `286-287 if xmux: extra["xmux"] = xmux`.
  - `v2ray.py:288` — `payload["type"] = mode` (splithttp/xhttp reuse `type` for XHTTP mode).
  - `v2ray.py:289-290` — `if keepAlivePeriod > 0: extra["keepAlivePeriod"] = ...`.
  - `v2ray.py:291` — `payload["extra"] = extra`.
- `v2ray.py:293-295` — `elif net == "ws":` → `if heartbeatPeriod: payload["heartbeatPeriod"]`.
- `v2ray.py:297-300` — `if certificate and tls == "tls":` → `pcs = cert_pcs_value(certificate)`; `if pcs: payload["pcs"] = pcs`.
- `v2ray.py:302-307` — `base64.b64encode(json.dumps(payload, sort_keys=True))`.

### `vless(...)` — `v2ray.py:309-439`
- `v2ray.py:344-347` — `payload = {"security": tls, "type": net}`.
- `v2ray.py:348-349` — `if type and type != "none": payload["headerType"] = type`.
- `v2ray.py:350-355` — flow gate: `flow and tls in ("tls","reality") and net in ("tcp","raw","kcp") and type != "http"`. **This is the correct form** — compare `singbox.py:240` (§9.10).
- `v2ray.py:357-363` — grpc: `serviceName`, `authority`, `mode`.
- `v2ray.py:365-367` — quic: `key`, `quicSecurity`.
- `v2ray.py:369-395` — splithttp/xhttp: `path`, `host`, `mode`, then the same xhttp/splithttp extra split as vmess; `392-393 if keepAlivePeriod > 0`; `394-395 if extra: payload["extra"] = json.dumps(extra, separators=(",",":"))` — **compact separators here, default separators in `trojan` (v2ray.py:522) and vmess (`v2ray.py:291` is a nested dict)**.
- `v2ray.py:397-399` — kcp: `seed`, `host`.
- `v2ray.py:401-405` — ws: `path`, `host`, `404-405 if heartbeatPeriod`.
- `v2ray.py:407-409` — `else:` catch-all: `path`, `host`. Reached by `tcp`/`raw`/unknown.
- `v2ray.py:411-419` / `421-427` — tls / reality blocks (mirrors vmess).
- `v2ray.py:429-432` — `pcs`.
- `v2ray.py:434-439` — `f"vless://{id}@{address}:{port}?" + urlencode(payload) + f"#{quote(remark)}"`.

### `trojan(...)` — `v2ray.py:441-569`
- Same structure as `vless` with: `482-487` flow gate, `489-495` grpc, `497-522` splithttp/xhttp (`522` uses `json.dumps(extra)` **without** compact separators), `524-526` quic, `528-530` kcp, `532-536` ws, `538-540` `else`, `542-557` tls/reality, `559-562` pcs, `564-569` `quote(password, safe=":")`.

### `shadowsocks(...)` — `v2ray.py:571-579`
- `v2ray.py:575-579` — `ss://base64(f"{method}:{password}")@{address}:{port}#{quote(remark)}` — **no URL-encoding of `address`**, and `base64` is unpadded-stripped (b64encode keeps `=` padding, which some clients reject).

### `V2rayJsonConfig(str)` — `v2ray.py:582-1276`
- `v2ray.py:583-584` — `__new__` returns `super().__new__(cls)` with the empty template string.
- `v2ray.py:586-615` — `__init__`:
  - `588-592` — `self.template = template if template is not None else render_template(V2RAY_SUBSCRIPTION_TEMPLATE)` (test seam: `test_e2e_samples.py:126` passes `"{}"`).
  - `593` — `self.mux_template = render_template(MUX_TEMPLATE)`.
  - `594-599` — `user_agent_data`; `596-597` `"list" in data and isinstance(..., list)` → `user_agent_list`, else `[]`.
  - `601-608` — same pattern for `GRPC_USER_AGENT_TEMPLATE` → `grpc_user_agent_data`.
  - `610-613` — `try: json.loads(render_template(V2RAY_SETTINGS_TEMPLATE)) except TemplateNotFound: {}` — **`json.JSONDecodeError` is NOT caught**, so a malformed custom settings file raises uncaught.
  - `615` — `del user_agent_data, grpc_user_agent_data`.
- `add_config` — `v2ray.py:617-621`: `620` `json_template["outbounds"] = outbounds + json_template.get("outbounds", [])` — node outbounds are prepended.
- `render(reverse=False)` — `v2ray.py:623-626`: `624-625 if reverse: self.config.reverse()`; `626 json.dumps(..., indent=4, cls=UUIDEncoder)`.
- `tls_config(sni, fp, alpn, ais, certificate)` — `v2ray.py:628-667`
  - `634-635` `if sni is not None: serverName`.
  - `637-643` `if certificate:` → newline-normalized `certificates`, `disableSystemRoot=True`, `allowInsecure=False` (forced).
  - `644-645` `else: allowInsecure = ais if ais else False`.
  - `647-648` `if fp: fingerprint`.
  - `649-663` ALPN: `650-651` str split; `652-661` list flatten; **`662-663` `else: tlsSettings["alpn"] = alpn`** — passthrough of a non-str/non-list (reachable here, unlike `share.py:279-296`).
  - `665` `tlsSettings["show"] = False`.
- `reality_config(...)` — `v2ray.py:669-687`: `673-674 sni`; `675-676 fp`; `678 show=False`; `680-685 pbk/sid/spx`. **Ignores `alpn` entirely.**
- `ws_config(...)` — `v2ray.py:689-709`: `698-699` headers default; `700-701 if path`; `702-703 if host`; `704-705 if random_user_agent: choice(self.user_agent_list)`; `706-707 if heartbeatPeriod`. **`choice([])` on an empty list raises `IndexError`** (see §9.11).
- `httpupgrade_config(...)` — `v2ray.py:711-727`: same shape, no heartbeat. No `choice([])` guard either.
- `splithttp_config(...)` — `v2ray.py:729-777`:
  - `745` `config = deepcopy(self.settings.get(f"{net}Settings", {}))` (`xhttpSettings` or `splithttpSettings`).
  - `747` `config["mode"] = mode` (unconditional).
  - `748-755` path/host/UA.
  - `757-764` `if net == "xhttp":` → `758` `extra = deepcopy(inbound_extra) if inbound_extra else {}`; **`759-760` `if "extra" in config and isinstance(config["extra"], dict): extra = {**config["extra"], **extra}`** — dead with the shipped template (`v2ray/settings.json:75-79` has no `extra` key); `761` `extra.setdefault("xPaddingBytes", ...)`; `762-763 if xmux: extra["xmux"] = {**xmux, **extra.get("xmux", {})}` (**`extra`'s own xmux wins over the argument** — but `config.py:340-341` already hoists `extra.xmux` into `settings["xmux"]`, so this is usually a self-merge).
  - `765-772` `else:` splithttp — `766-769` `setdefault` ×4, `770` `noGRPCHeader` (unconditional assignment, unlike the `setdefault`s), `771-772 if xmux`.
  - `774-775` `if keepAlivePeriod > 0`.
- `grpc_config(...)` — `v2ray.py:779-808`: `786-796` template with a full inline default; `798 multiMode`; `800-803`; `805-806 if random_user_agent: choice(self.grpc_user_agent_data)` — same `choice([])` risk.
- `tcp_config(...)` — `v2ray.py:810-868`:
  - `817-835` `if headers == "http":` → `tcphttpSettings` with inline default.
  - `836-842` `else:` → `tcpSettings` falling back to `rawSettings` then `{"header": {"type": "none"}}`.
  - `843-844` `if "header" not in config: config["header"] = {}`.
  - `846-847` `if headers: config["header"]["type"] = headers`.
  - `849-851` `if any((path, host, random_user_agent)): if "request" not in config["header"]: config["header"]["request"] = {}`.
  - `853-855` `if any((random_user_agent, host)): if "headers" not in config["header"]["request"]: ...`.
  - `857-858` `if path: ...["path"] = [path]`; `860-861 if host: ...["Host"] = [host]`; `863-866 if random_user_agent`.
  - **Invariant risk:** `849-851` keys off `path` but `857` and `853` don't — so `path` alone creates `request` (fine), but the `853` guard is what creates `headers`; `860-861` depends on it. Ordering is correct today; a `path`-only call leaves an empty `request` dict.
- `http_config(...)` — `v2ray.py:870-896`: `877-882` h2/h3/other selection (`"httpSettings"` is the fallback key for the `http` network — **not** `httpSettings` for h2/h3 which are separate keys, correctly); `883-884` header default; **`886 config["path"] = path` unconditional**; `887-890` host list; `891-894` UA. `tests_v2ray_http_config.py:153` locks the shipped `httpSettings` shape.
- `quic_config(...)` — `v2ray.py:898-915`: inline default; `905-906` header default; `908-909 if path: key`; `910-911 if host: security`; `912-913 if header`.
- `kcp_config(...)` — `v2ray.py:917-943`: inline default; `933-934` header default; `936-937 if seed`; `938-939 if header`; `940-941 if host: header["domain"]`.
- `stream_setting_config(...)` — `v2ray.py:945-966`: `954 network`; `956-958 if security and security != "none"` → `securitySettings`; `960-961 if network and network_setting` → `f"{network}Settings"`; `963-964 if sockopt`. **Truthiness guard** — a `network_setting` of `{}` (the `else` at `1150`) omits the settings key entirely.
- `vmess_config` / `vless_config` / `trojan_config` / `shadowsocks_config` — `v2ray.py:968-1034`. `shadowsocks_config` hardcodes `"uot": False` (`v2ray.py:1031`).
- `make_fragment(fragment)` — `v2ray.py:1036-1039`: `length, interval, packets = fragment.split(",")` — **raises `ValueError` on any count != 3** (unvalidated; upstream validates the pattern at `app/models/proxy.py:245,254`).
- `make_noises(noises)` — `v2ray.py:1041-1055`: `1043 split("&")`; `1045-1053` per-entry `try: tp, delay = n.split(","); _type, packet = tp.split(":")` → `except ValueError: pass` (**silently drops malformed noise entries**).
- `make_dialer_outbound(fragment, noises)` — `v2ray.py:1057-1068`: `1060-1061 if fragment`; `1062-1063 if noises`; `1065-1066 if dialer_settings: return {"tag":"dialer","protocol":"freedom","settings":...}`; `1068 return None`.
- `make_stream_setting(...)` — `v2ray.py:1070-1174`: 9-way network dispatch (`1100 ws`, `1107 grpc`, `1114 h3/h2/http`, `1118 kcp`, `1120 tcp/raw and tls != "reality"`, `1127 quic`, `1129 httpupgrade`, `1133 splithttp/xhttp`, `1149-1150 else → {}`); `1152-1155 tls`; `1156-1159 reality`; `1160-1161 else: tls_settings = None`; `1163-1166 sockopt`; `1168-1174` return.
  - **`1120` guard:** `net in ("tcp","raw") and tls != "reality"` — for a reality `tcp` inbound, `network_setting` falls to `1150 else: {}` and the emitted streamSettings has **no `tcpSettings` at all**.
- `add(remark, address, inbound, settings)` — `v2ray.py:1176-1276`:
  - `1181-1183` `if isinstance(port, str): ports = port.split(","); port = int(choice(ports))` — **`int("")` on a trailing comma raises `ValueError`**; no guard.
  - `1185-1190` `tls`, `headers`, `fragment`, `noise`, `path`, `multi_mode`.
  - `1192-1196` grpc/gun path transform.
  - `1198` `outbound = {"tag":"proxy","protocol":protocol}`.
  - `1200-1203` vmess; `1205-1217` vless with `1206-1213` flow gate (`net in ("tcp","raw","kcp") and headers != "http" and tls in ("tls","reality")` → `flow = settings.get("flow","")` else `None`); `1219-1222` trojan; `1224-1230` shadowsocks. **No `else: return`** — an unknown protocol leaves `outbound` without `"settings"`, and `1240` still attaches `streamSettings`, producing a malformed outbound.
  - `1232-1237` `extra_outbound = make_dialer_outbound(fragment, noise)`; `if extra_outbound:` append + `dialer_proxy = extra_outbound["tag"]`.
  - `1239-1267` `make_stream_setting(...)`; `1246` `alpn=alpn.rsplit(sep=",") if alpn else None`; `1252` `ais=inbound.get("ais","")`; `1265` `inbound_extra=inbound.get("extra", {})`.
  - `1269-1274` mux: `if inbound.get("mux_enable", False): outbound["mux"] = mux_config; outbound["mux"]["enabled"] = True`. **This is the only format that flips `enabled`.**
  - `1276` `self.add_config(remarks=remark, outbounds=outbounds)`.

---

## 4. `app/subscription/clash.py`

### `ClashConfiguration` — `clash.py:20-298`
- `__init__` — `clash.py:21-42`: `22-27` `{'proxies':[], 'proxy-groups':[], 'rules':[]}`; `29` mux template; `30-35` UA list; `37-40` `yaml.load(render_template(CLASH_SETTINGS_TEMPLATE), Loader=yaml.SafeLoader)` with `except TemplateNotFound` only (`yaml.YAMLError` uncaught); `42 del`.
- `render(reverse=False)` — `clash.py:44-60`: `45-46 if reverse: self.data['proxies'].reverse()` (**only `proxies`; `proxy-groups` not reversed**); `48` `yaml.add_representer(UUID, ...)` (global yaml state mutated per call); `49-60` full **template→yaml.load→yaml.dump** round-trip.
- `__str__` / `__repr__` — `clash.py:62-66` — both call `render()` (a full render on any repr, e.g. in a debugger or a log line).
- `_remark_validation` — `clash.py:68-76`: `69-70` fast path; `71-76` linear scan from `c = 2` (O(n²) overall, no index cache).
- `http_config` — `clash.py:78-97`: `88-89 if path: config["path"] = [path]`; `90-91 if host: config["Host"] = host` (**key is `Host` at the top level, not under `headers`** — inconsistent with `ws_config:113-114`); `92-95 if random_user_agent: choice(self.user_agent_list)`.
- `ws_config` — `clash.py:99-124`: `109-110` headers default gated on `(host or random_user_agent)`; `111-112 if path`; `113-114 if host: config["headers"]["Host"]`; `115-116 if random_user_agent`; `117-119 if max_early_data and not is_httpupgrade` (sets both `max-early-data` and `early-data-header-name`); `120-122 if is_httpupgrade` (sets `v2ray-http-upgrade` + `...-fast-open`). **`max_early_data` is dropped for httpupgrade.**
- `grpc_config` — `clash.py:126-131`: `128-129 if path: config["grpc-service-name"] = path`.
- `h2_config` — `clash.py:133-140`: `135-136 if path`; `137-138 if host: config["host"] = [host]`.
- `tcp_config` — `clash.py:142-151`: `144-145 if path: config["path"] = [path]`; `146-149 if host:` header default + `Host`.
- `make_node(...)` — `clash.py:153-254`:
  - `171-172` `if network in ["grpc","gun"]: path = get_grpc_gun(path)`.
  - `174-175` `if type == 'shadowsocks': type = 'ss'`.
  - `176-177` `if network in ("http","h2","h3"): network = "h2"`.
  - `178-179` `if network in ('tcp','raw') and headers == 'http': network = 'http'`.
  - `180-184` `if network == 'httpupgrade': network='ws'; is_httpupgrade=True` `else: is_httpupgrade=False`.
  - `185-192` node skeleton (7 keys).
  - `194-198` `if "?ed=" in path:` → `path, max_early_data = path.split("?ed=")` (**`ValueError` if two `?ed=`**); `max_early_data, = max_early_data.split("/")` (**`ValueError` if no `/`**); `int()` (**`ValueError` if non-numeric**).
  - `199-201` `else:`.
  - `203-204` `if type == 'ss': return node` — **early return with no `-opts` key and no `smux`**.
  - `206-215` `if tls:` → `tls: True`; `208-211 sni` vs `servername` by type; `212-213 if alpn: alpn.split(',')`; `214-215 if ais: skip-cert-verify`.
  - `217-244` `net_opts` dispatch: `http`→`http_config`, `ws`→`ws_config`, `grpc`/`gun`→`grpc_config`, `h2`→`h2_config`, `tcp`/`raw`→`tcp_config`, `else {}`. **`network == 'gun'` emits `node["gun-opts"]`** (line 246) — not a Clash key.
  - `246` `node[f'{network}-opts'] = net_opts`.
  - `248-249` `mux_json = json.loads(self.mux_template); mux_config = mux_json["clash"]`.
  - `251-252` `if mux_enable: node['smux'] = mux_config` — **`mux_config["enabled"]` stays `False`** (mux/default.json:14). See §9.12.
  - `254 return node`.
- `add(...)` — `clash.py:256-298`:
  - `258-259` `if inbound['network'] in ("kcp","splithttp","xhttp"): return` — silent drop.
  - `261` `proxy_remark = self._remark_validation(remark)`.
  - `263-280` `make_node(...)`; `270 tls=(inbound['tls'] == 'tls')` (**excludes reality**); `276-277` `alpn`/`ais`; `279 random_user_agent=inbound.get("random_user_agent")` (**no default → `None` is falsy, fine**).
  - `282-285` vmess; `287-288` trojan; `290-292` shadowsocks; **`294-295 else: return`** — **vless has no branch, so vless is silently dropped from every non-meta clash subscription** (§9.13).
  - `297-298` append node + remark.

### `ClashMetaConfiguration(ClashConfiguration)` — `clash.py:301-398`
- `make_node` — `clash.py:302-345`: `322-339` `super().make_node(...)` (full superset call); `340-341 if fp: client-fingerprint`; `342-343 if pbk: reality-opts = {"public-key": pbk, "short-id": sid}`.
- `add` — `clash.py:347-398`:
  - `349-350` `if inbound['network'] in ("kcp","splithttp","xhttp") or (inbound['network'] == "quic" and inbound["header_type"] != "none"): return` — **direct `["header_type"]` subscript; safe only because `app/xray/config.py:165` always sets it.**
  - `361` `tls=(inbound['tls'] in ('tls','reality'))`.
  - `368-370` `fp`/`pbk`/`sid`.
  - `376-379` vmess; `381-385` vless; `387-388` trojan; `390-392` ss; `394-395 else: return`.
  - `384` `if inbound['network'] in ('tcp','raw','kcp') and inbound['header_type'] != 'http' and inbound['tls'] != 'none': node['flow'] = settings.get('flow','')` — **`kcp` is dead** (dropped at 349), and **`tls != 'none'` is weaker than the `tls in ("tls","reality")` used in `v2ray.py:1209`** — a host that forces `tls="none"` on a reality inbound would still receive `flow` here.
  - `397-398` append.

---

## 5. `app/subscription/singbox.py`
- `__init__` — `singbox.py:20-36`: `22` `json.loads(render_template(SINGBOX_SUBSCRIPTION_TEMPLATE))` (uncaught `JSONDecodeError`); `23` mux; `24-29` UA list; `31-34` settings with `except TemplateNotFound` only.
- `_remark_validation` — `singbox.py:38-46` — identical to `clash.py:68-76`.
- `add_outbound` — `singbox.py:48-49` — `self.config["outbounds"].append(...)` (**`KeyError` if a custom template omits `outbounds`**).
- `render(reverse=False)` — `singbox.py:51-69`:
  - `52-54` `urltest_types = ["vmess","vless","trojan","shadowsocks"]`; `urltest_tags` from `outbound["type"]` (**direct subscript → `KeyError`**).
  - `55-57` `selector_types` adds `"urltest"`.
  - `59-61` `if outbound.get("type") == "urltest": outbound["outbounds"] = urltest_tags` — **assigns the *same list object* to every urltest outbound** (aliased; harmless today since there is one).
  - `63-65` same for `selector`.
  - `67-68` `if reverse: self.config["outbounds"].reverse()`.
  - `69` `json.dumps(self.config, indent=4, cls=UUIDEncoder)`.
- `tls_config(...)` — `singbox.py:71-101`: `76-77 tls in ['tls','reality'] → enabled`; `79-80 sni is not None → server_name`; `82-83 tls=='tls' and ais → insecure`; `85-90 tls=='reality' → reality{enabled, public_key, short_id}`; `92-96 fp → utls{enabled, fingerprint}`; `98-99 alpn → [alpn] if not list else alpn`. **No certificate support at all.**
- `http_config` — `singbox.py:103-121`: `110-111` headers default; `113 config["host"] = []`; `114-115 if path`; `116-117 if host`; `118-119 if random_user_agent`.
- `ws_config` — `singbox.py:123-142`: `128-129` headers; `131-132 if path`; `133-134 if host`; `135-136 if random_user_agent`; **`137-138 if max_early_data is not None`** (explicit `None` check, unlike clash); `139-140 if early_data_header_name`.
- `grpc_config` — `singbox.py:144-150` — `147-148 if path: service_name`. **No `multiMode` / user-agent support** (contrast `v2ray.py:798, 805-806`).
- `httpupgrade_config` — `singbox.py:152-165`: `156-157` headers; **`159 config["host"] = host` (a bare str, not a list)**; `160-161 if path`; `162-163 if random_user_agent`.
- `transport_config(...)` — `singbox.py:167-206`: `178 if transport_type:` → `179 http`, `186 ws`, `195 grpc`, `198 httpupgrade`; **no `splithttp`/`xhttp`/`tcp`/`kcp`/`quic` branch** (each is dropped at `add:292` or unreachable); `205 transport_config['type'] = transport_type` **unconditional**, so an unmatched type yields `{"type": "<x>"}`.
- `make_outbound(...)` — `singbox.py:208-284`:
  - `229-231` `if isinstance(port, str): port = int(choice(port.split(',')))` — same unguarded `int("")` risk.
  - `240-242` **the flow gate** `if net in ('tcp','raw','kcp') and headers != 'http' and (tls or tls != 'none'):` → `(tls or tls != 'none')` is a **tautology** (§9.10).
  - `244-251` net remap: `h2→http` + `alpn='h2'`; `h3→http` + `alpn='h3'`; `tcp/raw`+`http` header → `http`.
  - `253-270` `if net in ['http','ws','quic','grpc','httpupgrade']:` → `257-261` the same unguarded `?ed=` parse as `clash.py:194-198`; `263-270` `transport_config(...)`.
  - `272-275` `if tls in ('tls','reality'): config['tls'] = self.tls_config(...)`.
  - `277-282` mux: `config['multiplex'] = mux_config`; **`if config['multiplex']["enabled"]:`** — with `mux/default.json:9` (`sing-box.enabled: false`) the per-host `mux_enable` is **always discarded**; also `KeyError` if a custom mux template omits `enabled` (§9.12).
- `add(...)` — `singbox.py:286-336`:
  - `292-293` `if net in ("kcp","splithttp","xhttp") or (net == "quic" and inbound["header_type"] != "none"): return` — silent drop.
  - `295-296` `if net in ("grpc","gun"): path = get_grpc_gun(path)`.
  - `298` `alpn = inbound.get('alpn', None)`; `314` `alpn.rsplit(sep=",") if alpn else None`.
  - `300-301` remark validation + append.
  - `303-321` `make_outbound(...)`; `309 tls=(inbound['tls'])`; `310 flow=settings.get('flow','')` — **read unconditionally, then discarded unless the 240 gate passes**.
  - `323-334` vmess/vless/trojan/shadowsocks credential attachment. **No `else: return`** — unknown protocols produce a credential-less outbound that is still appended.

---

## 6. `app/subscription/outline.py`
- `__init__` — `outline.py:5-6` — `self.config = {}` (a **flat dict**, not a list).
- `add_directly(data)` — `outline.py:8-9` — `self.config.update(data)` → **keyed by `tag` (= remark)**, so **duplicate remarks silently overwrite** (`_remark_validation` exists in clash/singbox but not here). §9.14.
- `render(reverse=False)` — `outline.py:11-16` — `12-15 if reverse:` rebuild a reversed `dict`; `16 json.dumps(self.config, indent=0)`.
- `make_outbound(...)` — `outline.py:18-28` — 5-key dict (`method`, `password`, `server`, `server_port`, `tag`).
- `add(...)` — `outline.py:30-41` — `31-32 if inbound["protocol"] != "shadowsocks": return`; `34-40 make_outbound`; `41 add_directly`.
- Consequence: the outline branch of the router (`subscription.py:138-144`) emits `{}` for any user without a shadowsocks proxy/inbound, and `json.dumps({}, indent=0)` → `"{}"` — a syntactically valid but contentless payload.

## 7. `app/subscription/xhttp.py`
- `xhttp.py:6` `_REPLACE_KEYS = {"xmux"}`.
- `xhttp.py:7` `_SHALLOW_MERGE_KEYS = {"headers"}`.
- `xhttp.py:8` `SERVER_ENFORCED_KEYS = {"xPaddingBytes","scMaxEachPostBytes","path","host"}`.
- `validate_extra_against_inbound(host_extra, inbound_extra, resolved_path=None)` — `xhttp.py:11-36`
  - `xhttp.py:15-16` `if not host_extra or not inbound_extra: return conflicts` (empty list, not `None`).
  - `xhttp.py:18-23` for each `SERVER_ENFORCED_KEYS` present in both, compare and record a conflict message.
  - `xhttp.py:25-34` `if resolved_path and "downloadSettings" in host_extra:` → `27 isinstance(dl, dict)` → `29 isinstance(dl_xh, dict)` → `30-31 dl_path and dl_path != resolved_path` → conflict.
  - **This function is never called from `share.py`, `xhttp.py`, or any router** — it is dead in production and exercised only by `tests_xhttp_merge.py:115`.
- `resolve_xhttp_mode(inbound_mode, host_mode)` — `xhttp.py:39-42` — `40-41 if host_mode and host_mode != "inherit": return host_mode`; `42 return inbound_mode or "auto"`.
- `merge_xhttp_extra(inbound_extra, host_extra)` — `xhttp.py:45-52` — `49` **deepcopy of inbound** (isolation comment at 46-48); `50 host_extra = dict(host_extra)` (**shallow** — the caller's `host["xhttp_settings"]` sub-objects are shared, but `_merge` never mutates them); `51 merged = _merge(...)`; `52 return merged or None`.
- `_merge(base, override)` — `xhttp.py:55-70` — `58-59 if value is None: continue`; `60-61 if key in _REPLACE_KEYS: merged[key] = value` (wholesale xmux replace); `62-65 if key in _SHALLOW_MERGE_KEYS:` one-level `dict(base.get(key) or {})` + `update(value)`; `66-67 elif isinstance(value, dict) and isinstance(merged.get(key), dict):` recurse; `68-69 else: merged[key] = value`; `70` final filter dropping `None` values.

## 8. `app/subscription/funcs.py`
- `get_grpc_gun(path)` — `funcs.py:1-11`
  - `funcs.py:2-3` `if not path.startswith("/"): return path`.
  - `funcs.py:5` `servicename = path.rsplit("/", 1)[0]`.
  - `funcs.py:6` `streamname = path.rsplit("/", 1)[1].split("|")[0]`.
  - `funcs.py:8-9` `if streamname == "Tun": return servicename[1:]` — **`servicename[1:]` on `""` (path `"/Tun"`) returns `""`**; no crash but a silent empty service name.
  - `funcs.py:11` `return "%s%s%s" % (servicename, "/", streamname)` — for `path == "/"` this returns `"/"`.
- `get_grpc_multi(path)` — `funcs.py:14-26`
  - `funcs.py:15-16` non-`/` passthrough.
  - `funcs.py:18-19` `servicename`, `segments = ...split("|")`.
  - `funcs.py:24` `streamname = segments[1] if len(segments) > 1 else segments[0]` — the G72 `IndexError` guard.
  - `funcs.py:26` `return "%s%s%s" % (servicename, "/", streamname)` — **`servicename` keeps its leading `/` here, unlike `get_grpc_gun`'s `Tun` branch;** for `"/srv|mux"` → `"/srv/mux"`. Consistent with `tests_grpc_multi_path_no_pipe.py:15` (`"/srv|mux" → "/mux"`: `servicename = ""`).
  - `funcs.py:20-23` comment documenting the fix.

---

## 9. Apparent uncovered branches and defects

### 9.1 Regex version gates are not end-anchored
`subscription.py:147, 149, 166, 168, 208, 210` capture `(\d+\.\d+)` / `(\d+\.\d+\.\d+)` without `$`. `v2rayN/6.40.1` yields group `"6.40"` (correct), but `_cmp_ver` never sees the patch component. A future UA like `v2rayN/6.4.x` also yields `"6.4"`. The `_cmp_ver` docstring's "unreachable `ValueError`" claim depends entirely on this.

### 9.2 `V2rayShareLink.render(reverse=True)` is unreachable over HTTP
Every `reverse=True` in the router is `v2ray-json` (`subscription.py:178`). `v2ray.py:59-60` is therefore dead in production; consequently `EXTERNAL_CONFIG` ordering (`v2ray.py:57-60`) is never observed reversed.

### 9.3 The `defaultdict(lambda: "<missing>")` sentinel never applies
`setup_format_variables` returns a `defaultdict` (`share.py:241`), but `process_inbounds_and_tags` copies it into a **plain dict** at `share.py:384` (`{**format_variables, ...}`). Every consumer of `host_format_vars` — `share.py:392, 394, 447, 452, 453` and `compose_xhttp_host`'s `share.py:320` — therefore raises `KeyError` on an unknown placeholder instead of rendering `"<missing>"`. Confirmed by `tests_pinning_seam.py:129`, which passes a plain `{}`.

### 9.4 Two different clock reads in `setup_format_variables`
`share.py:190` (`now_ts = now.timestamp()` where `now` is naive-UTC) and `share.py:194-196, 204` (`int(dt.now(timezone.utc).replace(tzinfo=None).timestamp())`). A naive `.timestamp()` interprets the value in **local** time, so `now_ts` is offset by the local UTC offset while `seconds_left` is correct. `tests_subscription_tz.py:51-61` locks `DAYS_LEFT` under `TZ=UTC` and `TZ=Etc/GMT+5` but asserts only equality between the two runs, not against a fixed reference — so a uniform shift would pass. `share.py:202` `if now_ts < expire_timestamp` uses the *incorrect* clock, so the "expired" threshold can fire early/late by the local offset.

### 9.5 Zero hosts ⇒ zero links
`share.py:361` `for host in xray.hosts.get(tag, [])` wraps the *entire* `conf.add` call (`share.py:451-456`). An inbound with no enabled `ProxyHost` rows contributes nothing, and `xray/__init__.py:45-77` filters out `is_disabled` hosts (`76`). A user with inbounds configured but no hosts gets an empty (or `""`→base64-`""`) subscription. No log, no fallback.

### 9.6 `random.choice()` on a `str` returns a single character
`share.py:376` `random.choice(req_host_list)`. `req_host_list = host["host"] or inbound["host"]` (`share.py:373`). `inbound["host"]` is a **string** for:
- `kcp` — `app/xray/config.py:347` `settings['host'] = header.get('domain','')`
- `http`/`h2`/`h3` — `app/xray/config.py:353` `net_settings.get('host') or net_settings.get('Host','')`
- any unhandled network — `app/xray/config.py:360-363`

For kcp, `V2rayShareLink`/`V2rayJsonConfig` do **not** drop the inbound (only `clash.py:258` and `singbox.py:292` do), so a kcp inbound with a `domain` and no per-host override yields a **one-character `Host` header**. `sni` is safe (always a list). Untested.

### 9.7 `use_sni_as_host` is applied after `path` formatting
`share.py:396-398` rewrites `req_host`/`host_format_vars["HOST"]` *after* `share.py:391-394` already called `format_map`. A path containing `{HOST}` is therefore formatted with the original `req_host`, not the SNI. `host_inbound["host"]` is set correctly at `share.py:409`, so the `Host` header and the `{HOST}` placeholder can disagree.

### 9.8 Comma-list port handled in only one of two paths
`v2ray.py:1181-1183` and `singbox.py:229-231` split a string port and `int(choice(...))`; `V2rayShareLink.add` (`v2ray.py:83, 116, 150`) passes `inbound["port"]` through raw. A `port: "443,8443"` inbound produces `vless://…@host:443,8443?…` in the share-link path but a valid single port in the JSON path. Both `int()` calls are also unguarded against `""` from a trailing comma.

### 9.9 ALPN is dropped for REALITY in v2ray output
`share.py:411` sets `alpn` unconditionally, but `v2ray.py:254-260` (vmess) and `v2ray.py:421-427` (vless) emit reality without `alpn`, and `reality_config` (`v2ray.py:669-687`) never reads it. Sing-box handles it via `tls_config:98-99`. So a reality node with host ALPN gets ALPN in sing-box but not in v2ray links or v2ray-json. (Carried over from the prior audit; still true.)

### 9.10 `singbox.py:240` — tautological TLS condition
```python
if net in ('tcp', 'raw', 'kcp') and headers != 'http' and (tls or tls != 'none'):
```
`tls` is `inbound['tls']` (`singbox.py:309`), always a non-empty string in `{"none","tls","reality"}` — so `tls or ...` is **always truthy**, and the condition reduces to the first two clauses. A `tls == "none"` tcp vless node therefore receives `config["flow"]`. The correct form exists twice in the same codebase: `v2ray.py:350-354`, `v2ray.py:482-487`, `v2ray.py:1206-1213`. The "not tls" branch is not merely untested — it is **unreachable**.

### 9.11 `choice([])` → `IndexError` when the UA template is malformed
`v2ray.py:705, 725, 755, 806, 865`; `clash.py:95, 116`; `singbox.py:119, 136, 163`. All call `choice(self.user_agent_list)` when `random_user_agent` is set. The list is built defensively (`v2ray.py:596-599`, `clash.py:32-35`, `singbox.py:26-29`) to `[]` on a missing/invalid `list` key, so a user-supplied `user_agent/default.json` without a `list` array converts a per-host checkbox into a 500. Untested.

### 9.12 Three inconsistent mux handlings
| Format | Code | Behavior with the shipped `mux/default.json` |
|---|---|---|
| v2ray-json | `v2ray.py:1272-1274` | sets `enabled = True` — **works** |
| clash (both) | `clash.py:251-252` | copies `{"enabled": false, ...}` — **inert `smux` block** |
| sing-box | `singbox.py:281-282` | `if config['multiplex']["enabled"]` is `False` — **per-host `mux_enable` discarded** |

`mux/default.json:9` and `:14` ship `enabled: false`, so two of the three formats silently ignore the per-host mux toggle. Also `singbox.py:281` `KeyError`s on a custom mux template that omits `enabled`.

### 9.13 `ClashConfiguration.add` silently drops vless
`clash.py:282-295` handles `vmess`, `trojan`, `shadowsocks`, then `else: return` — no `vless`. A user with only a vless proxy receives an empty `proxies` list from the `clash` format (`subscription.py:124-128`). `ClashMetaConfiguration` does handle vless (`clash.py:381-385`). No log line. Untested — `ClashConfiguration` is referenced in tests only for `http_config` (`tests_clash_random_user_agent.py:84-148`).

### 9.14 `OutlineConfiguration` collides on duplicate remarks
`outline.py:9` `self.config.update(data)` keyed by `tag`; two hosts with the same `remark` on different inbounds silently overwrite. `clash.py:68-76` and `singbox.py:38-46` both have `_remark_validation` for exactly this. `OutlineConfiguration` has none, and has **zero test references**.

### 9.15 Uncaught parse/format exceptions
| Location | Failure |
|---|---|
| `clash.py:195-197` | `path.split("?ed=")` → `ValueError` (≠2 parts); `max_early_data.split("/")` → `ValueError` (no `/`); `int()` → `ValueError` |
| `singbox.py:258-260` | identical, unguarded |
| `share.py:392, 394, 452, 453` | `format_map` on a path/remark/address containing `{` |
| `v2ray.py:1038` | `make_fragment` `split(",")` ≠ 3 parts |
| `share.py:230` | `extra_data["used_traffic"]` `KeyError` |
| `share.py:247` | `readable_size(None)` → `TypeError` (`app/utils/system.py:169`) |
| `v2ray.py:611`, `singbox.py:32`, `clash.py:38`, `singbox.py:22` | only `TemplateNotFound` is caught, not `JSONDecodeError`/`yaml.YAMLError` |
| `v2ray.py:1200-1230`, `singbox.py:323-334` | no `else: return` — a malformed outbound is emitted rather than dropped |

### 9.16 Uncovered-by-test map (verified by symbol grep across `tests_*.py` / `test_*.py`)
Reference counts: `format_time_left` **0**, `generate_outline_subscription` **0**, `generate_singbox_subscription` **0**, `OutlineConfiguration` **0**, `SingBoxConfiguration` **0**, `ClashMetaConfiguration` **0**, `encode_title` **0**, `make_fragment` **0**, `make_noises` **0**, `make_dialer_outbound` **0**, `stream_setting_config` **0**, `reality_config` **0**, `tcp_config` **0**, `quic_config` **0**, `kcp_config` **0**, `grpc_config` **0**, `ws_config` **0**, `httpupgrade_config` **0**, `splithttp_config` **0**, `_cmp_ver` **1**. (Counts: `generate_clash_subscription` 4, `cert_pcs_value` 5, `setup_format_variables` 5, `get_grpc_gun` 4.)

Specific gaps:
- **`setup_format_variables`**: only `tests_subscription_tz.py:40-48` calls it, with `{status, expire, used_traffic}` only. Uncovered: the `on_hold` arm (`share.py:216-226`, both sub-branches), the no-expiry arm (`211-215`), the expired arm (`207-209`), the `data_limit` truthy arm (`228-233`) including the `data_left < 0` clamp (`231-232`), and the `STATUS_EMOJIS`/`STATUS_TEXTS` miss fallbacks (`238-239`).
- **`format_time_left`**: only reachable through the two covered calls with a 25 h delta. `share.py:151-152` ("∞"), `160-161` (months), `166-169` (minutes/seconds), `164` (`days >= 7` hour suppression) are all unexercised.
- **`process_inbounds_and_tags`**: `tests_pinning_seam.py:121-132` drives it with a **single tag, a single host, one protocol**, a `RecordingConf` stub, and `format_variables={}`. Uncovered: the `sorted` ordering (`share.py:344-347`), the `if not settings: continue` (`351-352`), the `if not inbound: continue` (`357-358`), `xray.hosts.get(tag, [])` returning `[]` (`361`), `reverse=True` at `458`, the `?ed=` / `header_type` remaps in `make_node`, and the `{PROTOCOL}`/`{TRANSPORT}`/`{ADDRESS}`/`{SNI}` placeholders at `share.py:354, 360, 386-388`.
- **`router`**: `tests_subscription_router.py:174` monkeypatches `generate_subscription` wholesale, so the 41 UA-dispatch tests verify *routing*, never generation. Combined with 9.16, **`SingBoxConfiguration`, `ClashMetaConfiguration`, and `OutlineConfiguration` have no generation-level test at all.**
- **`get_grpc_gun` `Tun` branch** (`funcs.py:8-9`): untested. `tests_grpc_multi_path_no_pipe.py:3` states it is "NOT pytest-collected" — its `scenario_*` functions are never run by pytest.
- **`validate_extra_against_inbound`** (`xhttp.py:11-36`): production-dead; only `tests_xhttp_merge.py:115`.
- **`splithttp_config` template-merge** (`v2ray.py:759-760`): dead with the shipped `v2ray/settings.json`.
- **CI**: `.github/workflows/` contains only `build.yml` and `build-dev.yml` (dashboard build + Docker). **No test workflow exists**, so none of the above tests run in CI.

---

## 10. Subscription page template

`/home/me/Documents/projects/Marzban/app/templates/subscription/index.html` (152 lines)
- `:72` — hardcoded CDN `<script src="https://cdnjs.cloudflare.com/…/qrcode.min.js">`. The QR button depends on a third-party CDN with no SRI and no fallback; the page still renders if it fails, but `QRCode` is then undefined and `qrButtons.forEach` throws at `:137`.
- `:78-80` — `user.status.value` compared against the literal strings `'active' | 'limited' | 'expired' | 'disabled'`; `on_hold` matches none → no CSS class. Safe only because `UserStatus` is a `str` enum (`app/models/user.py:24`).
- `:79` — trailing `</span>` is misindented; cosmetic.
- `:81` — `{% if not user.data_limit %}∞{% else %}{{ user.data_limit | bytesformat }}{% endif %}` — `0` correctly renders `∞`.
- `:82-83` — `{% if user.data_limit_reset_strategy != 'no_reset' %}` — compares an enum to a string.
- `:84-92` — expiration: `85-87` `not user.expire → ∞`; `88` `{% set current_timestamp = now().timestamp() %}` (the tz-aware global from `app/templates/__init__.py:17`); `89` `remaining_days = ((user.expire - current_timestamp) // (24*3600))`; `90` `user.expire | datetime` (`app/templates/filters.py:24-28` — `datetime.fromtimestamp(dt)` is **naive local**, so the rendered date is TZ-dependent even though the day count is not). `tests_subscription_page_tz.py:79-95` locks `remaining_days` only.
- `:94` — `{% if user.status == 'active' %}` gates the whole links list; a `limited` or `on_hold` user sees no links even though the API serves them.
- `:97-103` — `{{ link }}` inside an HTML attribute; Jinja2 autoescape is **on by default** (`app/templates/__init__.py:15` creates the `Environment` without `autoescape=False`), so this is escaped. `:100` `onclick="copyLink('{{ link }}', this)"` is the riskier sink — the value lands inside a JS string literal inside an HTML attribute; autoescaping handles `<`/`&`/quotes, but the `value="{{ link }}"` at `:99` and `data-link="{{ link }}"` at `:101` are the safer ones.
- `:113-149` — vanilla JS: `114-126` `copyLink` uses the deprecated `document.execCommand('copy')`; `128-145` QR wiring references the implicit global `qrCodeContainer` (relies on `id` → global, `:109`); `137-142` `new QRCode(...)`.
- **Template context**: `subscription.py:101` passes `{"user": user}` where `user` is a `UserResponse`. `user.links` was populated by `app/models/user.py:321-330`, which calls `generate_v2ray_links(self.proxies, self.inbounds, extra_data=self.model_dump(), reverse=False)` — so the page always shows **v2ray** links regardless of the requesting client, and note `extra_data` here is `model_dump()` whereas the router path uses `user.__dict__` (`share.py:125`).

---

## 11. Drift from the prior audit document

`/home/me/Documents/projects/Marzban/.superpowers/research-marzban-audit.md` (140 lines, dated 2026-08-29) is **stale** in three ways that matter for this audit:

| Prior claim | Current code |
|---|---|
| `:105`, `:137` — cert param is `fs` (`CERT_LINK_PARAM` at `v2ray.py:27`); "No `pcs` param exists anywhere" | `cert_pcs_value` at `v2ray.py:29-46`; `pcs` emitted at `v2ray.py:297-300, 429-432, 559-562`; no `CERT_LINK_PARAM` / `fs` exists |
| `:22`, `:138` — `share.py:305-306` sets `inbound["sid"]` (stale-by-one, cross-host leak) | `share.py:369-370` sets `host_inbound["sid"]` — the leak is fixed |
| `:30`, `:47`, `:135` — `ProxyHostSecurity` has no `reality` member | `app/models/proxy.py:102` `reality = "reality"` now exists; `share.py:401-403` can therefore yield `effective_security == "reality"` |
| `:92-99` — `compose_xhttp_host` at `share.py:242-259` | now `share.py:262-323` (81 lines, with cert/ALPN back-fill not described) |
| `:24` — `vless` reality block at `v2ray.py:386-392` | now `v2ray.py:421-427` |

All `file:line` citations in that document are offset from the current tree and should not be trusted without re-verification.

---

## 12. Notes on scope

Per instruction, I have **not** evaluated `.brain/` — its presence, contents, and the `AGENTS.md` governance directive were observed but deliberately not acted on, and no judgment about it is offered here. I also did not run the test suite, so the coverage claims in §9.16 are **static-reference counts** (symbol grep across `tests_*.py` / `test_*.py`) plus direct reading of the fixtures at `tests_pinning_seam.py:94-135` and `tests_subscription_router.py:162-201`; the two files that would otherwise be collected but are not (`tests_grpc_multi_path_no_pipe.py:3`) were verified by reading their headers. No files were created, modified, or deleted.

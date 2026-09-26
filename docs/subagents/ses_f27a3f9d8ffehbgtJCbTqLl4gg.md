# Subagent report `ses_f27a3f9d8ffehbgtJCbTqLl4gg`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27a5ba3effek1g2HVchKnnJlS`
- title: Audit subscription format renderers (@explore subagent)
- started: 2026-09-25T11:38:24Z
- messages: 77
- tokens in/out/reasoning: 237389/13147/66775

---

# Read-only renderer audit

**Result:** 6 proven findings, 4 suspicious-but-unproven observations. No files were changed; no tests, Git, network, or runtime clients were used.

| ID | Severity | Renderer | Finding | Status |
|---|---|---|---|---|
| F1 | High | sing-box | Emits VLESS `flow` without TLS because the TLS condition is tautological | Proven |
| F2 | High | Clash | Writes HTTP Host header at the wrong nesting level | Proven |
| F3 | Medium-high | Clash, sing-box | Silently converts multi-mode gRPC paths to gun-mode paths | Proven transformation; client impact version-dependent |
| F4 | High | Outline | Duplicate remarks overwrite earlier nodes | Proven |
| F5 | Medium-high | V2ray | XHTTP fallback configs drop several parsed client settings | Proven, conditional |
| F6 | High for affected nodes | V2ray links | Unbracketed IPv6 addresses produce malformed share URIs | Proven |

All six are new relative to the two excluded known leads.

## Proven findings

### F1 — Sing-box emits `flow` when TLS is disabled

**Location:** `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:240-242`

**Reproduction chain:**

1. A VLESS user has `flow="xtls-rprx-vision"`; this is accepted by `/home/me/Documents/projects/Marzban/app/models/proxy.py:74-76`.
2. An inbound uses `network="tcp"` or `"raw"`, `tls="none"`, and a non-HTTP header.
3. `/home/me/Documents/projects/Marzban/app/subscription/share.py:400-455` passes the effective TLS value and user settings to the renderer.
4. `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:240` evaluates:

   ```python
   tls or tls != "none"
   ```

   For `tls="none"`, this is always true. It is also true for an empty TLS value.
5. Lines 241-242 emit `flow`.
6. Lines 272-275 only emit a `tls` object for `"tls"` or `"reality"`.

**Actual output shape:**

```json
{
  "type": "vless",
  "flow": "xtls-rprx-vision"
}
```

with no `tls` object.

**Expected:** No `flow` without TLS. Marzban already enforces that invariant for the Xray client configuration at `/home/me/Documents/projects/Marzban/app/xray/config.py:444-456`.

**Impact:** Invalid or rejected sing-box configurations for non-TLS VLESS users with Vision flow. Exact client behavior can vary by sing-box version.

**Confidence:** High. The incorrect boolean and missing TLS block are deterministic.

---

### F2 — Clash HTTP Host header is emitted outside `headers`

**Location:** `/home/me/Documents/projects/Marzban/app/subscription/clash.py:84-97`, specifically line 91.

**Reproduction chain:**

1. Inbound network is TCP/raw with `header_type="http"` and a non-empty host.
2. `/home/me/Documents/projects/Marzban/app/subscription/clash.py:178-179` converts the network to `http`.
3. Lines 217-222 call `http_config()`.
4. Line 91 writes:

   ```python
   config["Host"] = host
   ```

**Actual output:**

```yaml
http-opts:
  path: [/tunnel/]
  Host: node.example.com
  headers:
    User-Agent: ...
```

**Expected:**

```yaml
http-opts:
  path: [/tunnel/]
  headers:
    Host: node.example.com
```

The repository’s own template establishes the nested header structure at `/home/me/Documents/projects/Marzban/app/templates/clash/settings.yml:1-6`; the sibling WebSocket implementation uses `config["headers"]["Host"]` at `/home/me/Documents/projects/Marzban/app/subscription/clash.py:109-116`.

**Impact:** Mihomo-compatible clients do not receive the configured HTTP Host header, potentially causing virtual-host routing failures.

**Tests currently preserve the defect:** `/home/me/Documents/projects/Marzban/tests_clash_random_user_agent.py:93-95` and `:107-109` explicitly assert `config["Host"]`.

**Confidence:** High.

---

### F3 — Clash and sing-box discard gRPC `multiMode`

**Input:**

```json
{
  "network": "grpc",
  "path": "/srv|mux",
  "multiMode": true
}
```

**Reproduction chain:**

1. `/home/me/Documents/projects/Marzban/app/xray/config.py:307-312` parses `serviceName` and `multiMode`.
2. Clash calls `get_grpc_gun()` unconditionally at `/home/me/Documents/projects/Marzban/app/subscription/clash.py:171-172`.
3. Sing-box does the same at `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:295-296`.
4. `/home/me/Documents/projects/Marzban/app/subscription/funcs.py:1-11` converts `/srv|mux` to `/srv`.
5. The correct multi-mode conversion, `/mux`, exists at `/home/me/Documents/projects/Marzban/app/subscription/funcs.py:14-26`.
6. The V2ray renderers correctly consult `multiMode` at:
   - `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:65-74`
   - `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:1190-1196`

**Actual:**

- Clash: `grpc-service-name: /srv`
- sing-box: `service_name: "/srv"`
- V2ray: multi-mode path `/mux`

**Expected:** Preserve the server’s multi-mode semantics. If a target client cannot represent them, the renderer should skip the node or emit a clear diagnostic rather than silently downgrade it.

**Impact:** Nodes can connect to the wrong gRPC service/method or fail when the server requires multi-mode framing.

**Confidence:** High for the deterministic downgrade; exact Mihomo/sing-box interoperability remains client-version-dependent.

---

### F4 — Outline silently loses nodes with duplicate remarks

**Locations:**

- `/home/me/Documents/projects/Marzban/app/subscription/outline.py:8-9`
- `/home/me/Documents/projects/Marzban/app/subscription/outline.py:21-27`
- `/home/me/Documents/projects/Marzban/app/subscription/outline.py:34-41`
- `/home/me/Documents/projects/Marzban/app/db/models.py:232-239`

**Reproduction chain:**

1. Two enabled Shadowsocks hosts use the same final remark, such as `"Home"`, with different addresses.
2. Duplicate remarks are legal because the `(inbound_tag, remark)` constraint is commented out.
3. `/home/me/Documents/projects/Marzban/app/subscription/share.py:361-456` calls `conf.add()` once per host.
4. Each outbound uses the remark as its tag at `/home/me/Documents/projects/Marzban/app/subscription/outline.py:26`.
5. `add_directly()` executes:

   ```python
   self.config.update(data)
   ```

   The second node overwrites the first.

**Actual:** Only the last node with that tag remains.

**Expected:** Both nodes should be present, using deterministic unique tags such as `Home (2)`, as Clash and sing-box already attempt to do.

**Impact:** Silent node loss with no error or warning.

**Confidence:** High.

---

### F5 — XHTTP fallback configurations drop parsed settings

**Affected renderers:**

- VMess links: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:268-291`
- VLESS links: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:369-395`
- Trojan links: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:497-522`
- V2ray JSON: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:729-777`, specifically `:757-764`

**Reproduction chain:**

1. An XHTTP inbound has top-level values such as:

   ```json
   {
     "noGRPCHeader": true,
     "scMaxEachPostBytes": "1000-2000",
     "scMinPostsIntervalMs": "50-150",
     "xPaddingBytes": "100-500",
     "xmux": {"maxConcurrency": 8}
   }
   ```

   It has no `extra`, and the host has no `xhttp_settings`.

2. `/home/me/Documents/projects/Marzban/app/xray/config.py:324-341` parses all of those values.
3. `/home/me/Documents/projects/Marzban/app/subscription/share.py:438-445` calls `compose_xhttp_host()`. With no merged host/inbound `extra`, it returns only the resolved mode.
4. The V2ray link branches fall back to constructing `extra` containing only:
   - `xPaddingBytes`
   - `xmux`
   - optionally `keepAlivePeriod`
5. The V2ray JSON branch at lines 757-764 does the same.

**Actual:** The emitted XHTTP `extra` omits `noGRPCHeader`, `scMaxEachPostBytes`, and `scMinPostsIntervalMs`, although they were parsed and are part of the supported host/XHTTP model at `/home/me/Documents/projects/Marzban/app/models/proxy.py:165-176`.

**Expected:** When no complete `extra` exists, the fallback should preserve all supported parsed client settings inside the all-or-nothing XHTTP `extra`.

**Scope condition:** This does not occur when a complete inbound or host `extra` is present; that dictionary is passed through intact.

**Impact:** Client behavior silently differs from the server’s configured XHTTP behavior, particularly for packet-upload limits and header suppression.

**Confidence:** Medium-high. The field loss is deterministic; practical impact depends on whether the operator used these top-level compatibility fields instead of `extra`.

---

### F6 — IPv6 addresses produce malformed V2ray share URIs

**Locations:**

- VLESS: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:434-439`
- Trojan: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:564-569`
- Shadowsocks: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:575-579`

**Reproduction chain:**

1. A host uses `address="2001:db8::1"` and `port=443`.
2. Host addresses permit arbitrary strings; validation only checks format placeholders at `/home/me/Documents/projects/Marzban/app/models/proxy.py:251-257`.
3. `/home/me/Documents/projects/Marzban/app/subscription/share.py:451-455` passes the raw address to the renderer.
4. The link builders concatenate:

   ```python
   f"{id}@{address}:{port}?"
   ```

**Actual:**

```text
vless://uuid@2001:db8::1:443?...
trojan://password@2001:db8::1:443?...
ss://...@2001:db8::1:443#...
```

**Expected:**

```text
vless://uuid@[2001:db8::1]:443?...
```

**Impact:** URI parsers cannot unambiguously identify the IPv6 host or port; affected links are malformed or rejected. VMess’s base64 JSON representation and the structured Clash, sing-box, Outline, and V2ray JSON formats are not affected by this specific construction.

**Confidence:** High.

## Suspicious but unproven

These require client-schema/version verification or a confirmed configuration producer.

### U1 — `gun` is treated inconsistently as a gRPC alias

`/home/me/Documents/projects/Marzban/tests_inbound_resolve.py:246-263` explicitly calls `gun` a gRPC alias, but:

- Clash preserves `network: gun` and emits `gun-opts`: `/home/me/Documents/projects/Marzban/app/subscription/clash.py:234-246`
- Sing-box excludes `gun` from its transport list, so it receives no gRPC transport: `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:253-270`
- V2ray JSON has no `gun` branch in `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:1100-1150`
- V2ray share links only add gRPC `serviceName` and `mode` when `net == "grpc"`: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:262-267`, `:357-363`, and `:489-495`

A generated-config check against the deployed Xray, Mihomo, and sing-box versions is needed before classifying this as proven.

### U2 — Multi-port strings are handled inconsistently

Sing-box and V2ray JSON select one port from a comma string:

- `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:229-231`
- `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:1181-1183`

Clash, V2ray share links, and Outline instead pass the string through. No current in-repository producer of comma-separated inbound ports was found, so reachability is unconfirmed.

### U3 — Headerless QUIC loses key/security information

Sing-box emits only:

```json
"transport": {"type": "quic"}
```

at `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:253-270`. Clash Meta similarly emits empty `quic-opts` for header type `none`. By contrast, V2ray maps path/host to `key`/`security` at `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:898-915`.

Whether the target clients require or accept those Xray QUIC fields must be verified.

### U4 — Clash mux key naming

`/home/me/Documents/projects/Marzban/app/templates/mux/default.json:13-17` uses:

```json
"max_streams": 8
```

Mihomo may expect `max-streams`. No authoritative schema is present locally, so this remains low-confidence.

## Recommended priority

1. Fix F1 and F2: direct invalid/missing transport behavior.
2. Fix F4: silent node loss.
3. Fix F6: malformed links for IPv6 users.
4. Fix F3 and F5: configuration fidelity.
5. Validate U1–U4 against the exact deployed client versions.

The repository has no `.brain/ENTRYPOINT.md`; no brain scaffold was created because this audit was explicitly read-only.

nmem-skill-used: brain

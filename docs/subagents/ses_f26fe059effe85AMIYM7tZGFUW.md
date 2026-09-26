# Subagent report `ses_f26fe059effe85AMIYM7tZGFUW`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f26fe94a1ffemJ2BpWrQXxTHI2`
- title: Trace subscription UA flow (@explore subagent)
- started: 2026-09-25T14:39:40Z
- messages: 49
- tokens in/out/reasoning: 221461/15500/21986

---

## Read-only audit completed

No clarification was needed. I traced the production callers and configuration paths without editing files or running project code/tests.

### Root cause

The configured User-Agent pools are not validated for non-emptiness:

- `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:594-608`
- `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:24-29`
- `/home/me/Documents/projects/Marzban/app/subscription/clash.py:30-35`

Each module parses the template JSON and accepts any value where `"list"` is a `list`, including `[]`. Missing or non-list values are also converted to `[]`.

There is no subsequent check before `choice(self.user_agent_list)` or `choice(self.grpc_user_agent_data)`. Therefore:

1. A host has `random_user_agent=True`.
2. A supported transport invokes a User-Agent selection branch.
3. The corresponding pool is `[]`.
4. `random.choice([])` is called without a guard.

The default files are non-empty:

- `/home/me/Documents/projects/Marzban/app/templates/user_agent/default.json:2-3`
- `/home/me/Documents/projects/Marzban/app/templates/user_agent/grpc.json:2-3`

The empty-list state is therefore reachable through a custom or modified template, or through a missing/non-list `"list"` value. Custom templates take precedence at `/home/me/Documents/projects/Marzban/app/templates/__init__.py:10-21`.

The V2Ray gRPC pool is independent from the general pool:

- General pool: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:594-599`
- gRPC pool: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:601-608`

An empty general list does not affect V2Ray gRPC, and an empty gRPC list does not affect the other V2Ray transports.

## Complete User-Agent call-site inventory

### V2Ray JSON

File: `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py`

| Line | Transport/function | Pool | Condition |
|---:|---|---|---|
| 705 | `ws_config` | General list | `random_user_agent` truthy |
| 725 | `httpupgrade_config` | General list | `random_user_agent` truthy |
| 755 | `splithttp_config` | General list | `random_user_agent` truthy |
| 806 | `grpc_config` | gRPC list | `random_user_agent` truthy |
| 865 | `tcp_config` | General list | `random_user_agent` truthy |
| 894 | `http_config` | General list | `random_user_agent` truthy |

Transport dispatch is at `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:1100-1148`.

Important V2Ray reachability details:

- `http`, `h2`, and `h3` all reach `http_config` through lines 1114-1117.
- `tcp` and `raw` reach `tcp_config` only when TLS is not `reality`, through lines 1120-1126.
- `quic`, `kcp`, and `gun` do not reach a User-Agent selection branch.
- `gun` has path handling in `add`, but no `make_stream_setting` branch, so it falls through to an empty network setting.

Non-UA random selection:

- `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:1181-1183` chooses among ports when `inbound["port"]` is a comma-separated string.

### SingBox

File: `/home/me/Documents/projects/Marzban/app/subscription/singbox.py`

| Line | Transport/function | Pool | Condition |
|---:|---|---|---|
| 119 | `http_config` | General list | `random_user_agent` truthy |
| 136 | `ws_config` | General list | `random_user_agent` truthy |
| 163 | `httpupgrade_config` | General list | `random_user_agent` truthy |

Transport dispatch is at `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:178-203`.

Important reachability details:

- `h2` and `h3` are normalized to `http` at lines 244-249.
- `tcp`/`raw` with `headers == "http"` are normalized to `http` at lines 250-251.
- `kcp`, `splithttp`, and `xhttp` are rejected at lines 291-293.
- `quic` passes through `transport_config`, but no `quic` branch exists there, so no User-Agent choice occurs.
- `grpc` uses `grpc_config` and performs no User-Agent selection.
- `gun` is not included in the supported transport list at line 253 and does not select a User-Agent.

Non-UA random selection:

- `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:229-231` chooses among ports when the port is a comma-separated string.

### Clash and Clash Meta

File: `/home/me/Documents/projects/Marzban/app/subscription/clash.py`

| Line | Transport/function | Pool | Condition |
|---:|---|---|---|
| 95 | `http_config` | General list | `random_user_agent` truthy |
| 116 | `ws_config` | General list | `random_user_agent` truthy |

Network normalization and dispatch are at `/home/me/Documents/projects/Marzban/app/subscription/clash.py:176-184` and `:217-244`.

Important reachability details:

- `http` reaches `http_config`.
- `httpupgrade` is normalized to `ws` at lines 180-184, so it reaches `ws_config`.
- `h2`/`h3` are normalized to `h2`, but `h2_config` at lines 133-140 does not select a User-Agent.
- `grpc` and `gun` use `grpc_config` and do not select a User-Agent.
- `tcp` and `raw` use `tcp_config` and do not select a User-Agent.
- Shadowsocks returns early at lines 203-204, so it cannot reach either choice.
- Base Clash rejects `kcp`, `splithttp`, and `xhttp` at lines 256-259.
- Clash Meta additionally rejects QUIC with a non-`none` header at lines 347-350.
- Clash Meta inherits the same User-Agent methods and passes the flag through at lines 322-338.

There are no other User-Agent `choice` calls in the three requested modules.

## Per-host input and propagation

The controlling host key is:

```text
random_user_agent
```

### API/model definition

`/home/me/Documents/projects/Marzban/app/models/proxy.py:193-214`

- Field declaration: line 208
- Declared type/default: `Union[bool, None] = None`
- No field-specific validator is defined for `random_user_agent`.
- Other host fields have validators, but this field does not.

### Database definition and defaults

`/home/me/Documents/projects/Marzban/app/db/models.py:232-275`

- Column: line 273
- Type/constraints: `Boolean, nullable=False`
- Application default: `False`
- Server default: `"0"`

The migration adds the same non-null Boolean with server default at:

- `/home/me/Documents/projects/Marzban/app/db/migrations/versions/31f92220c0d0_add_support_random_user_agent.py:19-22`

### Persistence paths

`/home/me/Documents/projects/Marzban/app/db/crud.py`

- `add_host`: lines 105-142
  - Creates a new host without copying `random_user_agent`; the database default therefore supplies `False`.
- `update_hosts`: lines 145-194
  - Explicitly copies `host.random_user_agent` at line 177.
- `add_default_host`: lines 52-66
  - Also omits the field, so it receives the database default.

The admin host API:

- GET `/api/hosts`: `/home/me/Documents/projects/Marzban/app/routers/system.py:73-81`
- PUT `/api/hosts`: `/home/me/Documents/projects/Marzban/app/routers/system.py:84-104`
- PUT persistence: line 100
- Runtime host-cache refresh: line 102

The node-created-host path:

- `NodeCreate.add_as_new_host` defaults to `True` at `/home/me/Documents/projects/Marzban/app/models/node.py:27-28`.
- `add_host_if_needed` creates a minimal host and calls `crud.add_host` at `/home/me/Documents/projects/Marzban/app/routers/node.py:30-39`.
- Because `crud.add_host` omits `random_user_agent`, this path also defaults to `False`.

The core-config reload path only refreshes the runtime host cache:

- `/home/me/Documents/projects/Marzban/app/routers/core.py:122-132`

### Runtime host normalization

`/home/me/Documents/projects/Marzban/app/xray/__init__.py:36-76`

- Runtime host dictionaries are built from the database at lines 41-45.
- Comma-separated address, SNI, and host values are trimmed into lists at lines 48-52.
- `random_user_agent` is copied unchanged at line 64.
- Disabled hosts are filtered at line 76.
- The lazy cache behavior is in `/home/me/Documents/projects/Marzban/app/utils/store.py:45-87`.

## Subscription processing path

`/home/me/Documents/projects/Marzban/app/subscription/share.py`

Configuration object creation:

- V2Ray share links: lines 47-54
- Clash/Clash Meta: lines 57-72
- SingBox: lines 75-83
- V2Ray JSON: lines 100-110

Format dispatch:

- `generate_subscription`: lines 114-147
- `v2ray`: lines 129-130
- `clash-meta`: lines 131-132
- `clash`: lines 133-134
- `sing-box`: lines 135-136
- `outline`: lines 137-138
- `v2ray-json`: lines 139-140

The host-to-builder path is:

- Runtime host lookup: `/home/me/Documents/projects/Marzban/app/subscription/share.py:361`
- Host-specific inbound copy: line 362
- `random_user_agent` propagation: lines 405-420, specifically line 419
- Builder invocation: lines 451-456

`process_inbounds_and_tags` therefore reaches the target modules only for hosts that survive the earlier settings/inbound checks and have a generated address/configuration.

The random choices in `share.py` at lines 367, 370, 376, and 382 are separate SNI, SID, host, and address selections. They are not User-Agent pool selections.

## Subscription API callers

`/home/me/Documents/projects/Marzban/app/routers/subscription.py`

The incoming `user_agent` header is used only to select the output format:

- Header declaration: line 94
- Header persisted as subscription metadata: line 103
- Clash Meta call: line 119
- Clash call: line 125
- SingBox call: line 131
- Outline call: line 139
- V2Ray JSON calls: lines 151, 170, 177, 193, and 212
- V2Ray calls: lines 158, 184, 200, 219, and 227
- Default fallback V2Ray call: line 227

The explicit-client route:

- Route: lines 256-266
- Client-type pattern: lines 260-262
- Format map: lines 24-61
- Dispatch: lines 281-287

The router prefix is configured at line 63; the default subscription path is `sub` at `/home/me/Documents/projects/Marzban/config.py:43-46`.

The incoming HTTP `User-Agent` header is therefore not the configured pool value and does not populate `user_agent_list`.

Additional caller:

- `/home/me/Documents/projects/Marzban/cli/subscription.py:57-59` calls `generate_subscription`.
- That CLI call omits the currently required `reverse` argument, so it is a separate caller defect and may fail before reaching a target builder.

`/home/me/Documents/projects/Marzban/app/models/user.py:321-330` also calls `generate_v2ray_links` during `UserResponse` validation, but that uses `V2rayShareLink`, not `V2rayJsonConfig`, so it does not consume the User-Agent pool.

## Dashboard input

`/home/me/Documents/projects/Marzban/app/dashboard/src/components/HostsDialog.tsx`

- Zod field/default: lines 128-180, specifically line 175
- New-host default: line 392
- Checkbox: lines 1666-1692
- Resolver: lines 1728-1730
- Normalization uses `...host`: lines 1732-1785
- Submit builds the body by spreading the host: lines 1793-1915
- PUT occurs at line 1921

`/home/me/Documents/projects/Marzban/app/dashboard/src/contexts/HostsContext.tsx:23-37` performs the `/hosts` GET/PUT requests. Its TypeScript type omits `random_user_agent`, but the dialog schema and object spread preserve the runtime field.

## Final conclusion

The root cause is a missing non-empty validation/consistency check at User-Agent pool construction in the three subscription builders. The empty list is accepted, preserved through the host configuration path, and can be consumed whenever a host enables `random_user_agent` and the selected format/transport reaches a User-Agent branch.

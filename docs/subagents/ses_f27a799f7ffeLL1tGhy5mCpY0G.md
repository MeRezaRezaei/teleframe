# Subagent report `ses_f27a799f7ffeLL1tGhy5mCpY0G`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27ac451dffeAEPnXDCiPpwPdS`
- title: Audit Clash transport contracts (@explore subagent)
- started: 2026-09-25T11:34:27Z
- messages: 62
- tokens in/out/reasoning: 405493/19735/34489

---

## Audit result

Three novel, source-proven defects remain. This was a static read-only audit; no tests or runtime probes were executed.

### 1. H3 inbounds are silently emitted as H2

**Locations**

- H3 is accepted and preserved by the Xray parser: `/home/me/Documents/projects/Marzban/app/xray/config.py:350-354`
- Clash converts `http`, `h2`, and `h3` to the same `h2` network: `/home/me/Documents/projects/Marzban/app/subscription/clash.py:176-177`
- It then builds ordinary H2 options: `/home/me/Documents/projects/Marzban/app/subscription/clash.py:237-246`
- The local Clash support table lists H2 but not H3: `/home/me/Documents/projects/Marzban/app/templates/clash/README.md:21-31`
- Both UA-based and explicit Clash routes invoke this renderer: `/home/me/Documents/projects/Marzban/app/routers/subscription.py:115-128,256-290`

**Expected vs actual**

A production H3 inbound should either produce H3-capable output or be skipped while H3 remains unsupported. Instead, both Clash renderers return a node with `network: h2` and `h2-opts`, silently changing the transport.

**Minimal assert outline**

```text
Generate a Clash-Meta subscription for a protocol="h3" inbound.
Parse the YAML.
Assert proxies == [] until H3 is implemented.
Current result: one proxy with network == "h2" and "h2-opts" present.
```

### 2. The `gun` gRPC alias is emitted as an unsupported transport

**Locations**

- The parser explicitly treats `gun` as a gRPC alias: `/home/me/Documents/projects/Marzban/app/xray/config.py:307-312`
- Root tests encode the same contract: `/home/me/Documents/projects/Marzban/tests_inbound_resolve.py:246-263`
- Clash processes the path but never normalizes `network` from `gun` to `grpc`: `/home/me/Documents/projects/Marzban/app/subscription/clash.py:171-177`
- It creates `gun-opts` from the gRPC options helper: `/home/me/Documents/projects/Marzban/app/subscription/clash.py:234-246`
- The local template defines `grpc-opts`, not `gun-opts`: `/home/me/Documents/projects/Marzban/app/templates/clash/settings.yml:8-9`
- The documented supported transport is gRPC: `/home/me/Documents/projects/Marzban/app/templates/clash/README.md:24-27`

**Expected vs actual**

A `gun` inbound is a gRPC alias and should render as `network: grpc` with `grpc-opts`. Actual output is `network: gun` with `gun-opts`, which does not match Clash’s local transport contract.

**Minimal assert outline**

```text
Generate a Clash-Meta subscription for a network="gun" inbound.
Parse the first proxy.
Assert network == "grpc".
Assert "grpc-opts" in node.
Assert "gun-opts" not in node.
```

### 3. WebSocket early-data parsing corrupts non-WebSocket paths

**Locations**

- Host paths accept any nullable string: `/home/me/Documents/projects/Marzban/app/models/proxy.py:193-214`
- Dashboard validation likewise imposes no path-format constraint: `/home/me/Documents/projects/Marzban/app/dashboard/src/components/HostsDialog.tsx:128-180`
- Hosts can be persisted through the production API: `/home/me/Documents/projects/Marzban/app/routers/system.py:84-102`
- The selected path reaches the renderer unchanged: `/home/me/Documents/projects/Marzban/app/subscription/share.py:391-394,451-455`
- Every path is scanned for `?ed=`: `/home/me/Documents/projects/Marzban/app/subscription/clash.py:194-201`
- Parsed early data is consumed only by the WebSocket builder: `/home/me/Documents/projects/Marzban/app/subscription/clash.py:224-232`
- H2 receives only the rewritten path: `/home/me/Documents/projects/Marzban/app/subscription/clash.py:237-238`

**Expected vs actual**

For an H2 path such as `/search?ed=2048`, the complete path should be preserved. Current code strips it to `/search`; a nonnumeric value such as `/search?ed=offer` instead raises `ValueError` during `int()` and aborts subscription generation.

**Minimal assert outline**

```text
Call make_node with network="h2", path="/search?ed=2048".
Assert node["h2-opts"]["path"] == "/search?ed=2048".
Current result: "/search".
```

No existing goal/report entry matched these three defects. HTTP Host placement, QUIC field loss, and string-host iteration were not promoted because the permitted local evidence did not fully establish the corresponding production client contract.

No files were modified.

nmem-skill-used: brain

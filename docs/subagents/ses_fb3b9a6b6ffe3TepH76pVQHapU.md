# Subagent report `ses_fb3b9a6b6ffe3TepH76pVQHapU`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb69cf1e6ffe11sDI0srMP340r`
- title: Research Xray XHTTP ground truth (@general subagent)
- started: 2026-08-29T06:47:53Z
- messages: 10
- tokens in/out/reasoning: 101669/14208/0

---

Findings: `/home/me/Documents/projects/Marzban/.superpowers/research-xray-xhttp.md`

1. `extra` = raw JSON of every xhttpSettings key except host/path/mode; when present, outer host/path/mode win and ALL other outer keys are discarded (downloadSettings must live inside extra).
2. `downloadSettings` is a complete StreamConfig (+address/port): own network="xhttp", security tls/reality/none, own tlsSettings/realitySettings/sockopt, own xhttpSettings.path — which MUST equal the upload path (one server handler prefix-matches both legs).
3. Path carries the per-connection random session UUID by default: packet-up `POST /p/UUID/seq`, stream-up `POST /p/UUID`, stream-one `POST /p/` (no UUID); server reaps un-correlated sessions after 30s.
4. Inbound-owned (client extra must agree): path, host (if server sets it), mode family, xPadding* (server extracts+validates per its own config; length must be within server range else 400), scMaxEachPostBytes (server caps at its `.To` else 413), session/seq placements+keys, uplinkDataPlacement.
5. Client-only (safe to diverge per client): xmux (all fields), scMinPostsIntervalMs, noGRPCHeader, headers, uplinkHTTPMethod, uplinkChunkSize, downloadSettings. Server-only: noSSEHeader, scMaxBufferedPosts, scStreamUpServerSecs, serverMaxHeaderBytes.
6. Modes: auto → packet-up; REALITY → stream-one (stream-up if downloadSettings); downloadSettings is rejected in stream-one. NOTE: discussion #4113's "TLS H2 → stream-up" is outdated vs current main.
7. XMUX trap confirmed: defaults (maxConnections 3-3, hMaxRequestTimes 600-900, hMaxReusableSecs 1800-3000) apply ONLY when the whole xmux object is zero; setting any field zeroes defaults for the rest; maxConnections+maxConcurrency mutually exclusive. Defaults differ from the 2024 article (was maxConcurrency 16-32).
8. xPaddingBytes: bidirectional (client pads requests, server pads responses) but server-enforced — client range must fit within server's [from,to] (±2 tolerance for tokenish).
9. REALITY+XHTTP and TLS+XHTTP both supported (REALITY: RAW/XHTTP/gRPC only, forces H2); security none is legal — server serves plaintext H1 + h2c.
